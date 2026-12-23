<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Apartment;
use App\Models\Bed;
use App\Models\Branch;
use App\Support\BranchContext;
use Illuminate\Validation\ValidationException;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BuildingController extends Controller
{
    public function index()
    {
        $buildings = Building::with('supervisor')
            ->withCount('floors')
            ->orderBy('gender')
            ->orderBy('name')
            ->get();

        return view('admin.buildings.index', compact('buildings'));
    }

    public function create()
    {
        $supervisors = User::role('supervisor')->forBranch(BranchContext::id())->get();
        $branches    = BranchContext::id() === null ? Branch::where('is_active', true)->get() : collect();
        return view('admin.buildings.create', compact('supervisors', 'branches'));
    }

    /**
     * إنشاء العمارة وتوليد الأدوار والشقق والغرف والأسرة تلقائياً
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'              => 'required|string|max:100',
            'gender'            => 'required|in:male,female',
            'branch_id'         => BranchContext::id() === null ? 'required|exists:branches,id' : 'nullable',
            'supervisor_id'     => 'nullable|exists:users,id',
            'notes'             => 'nullable|string',
            // floors[رقم الدور][رقم الشقة] = عدد غرف الشقة
            'floors'            => 'required|array|min:1|max:30',
            'floors.*'          => 'required|array|min:1|max:20',
            'floors.*.*'        => 'required|integer|min:1|max:10',
            'room_type'         => 'required|in:single,double,mixed,count',
            'single_count'      => 'required_if:room_type,count|nullable|integer|min:0', // عدد الغرف الفردية، والباقي مزدوج
            'double_ratio'      => 'nullable|integer|min:0|max:100', // % مزدوج لو mixed
        ]);

        $layout   = array_values(array_map('array_values', $data['floors']));   // [دور][شقة] => عدد الغرف
        $data['floors_count'] = count($layout);
        $singlesLeft = (int) ($data['single_count'] ?? 0);
        if ($data['room_type'] === 'count' && $singlesLeft > array_sum(array_map('array_sum', $layout))) {
            throw ValidationException::withMessages(['single_count' => 'عدد الغرف الفردية أكبر من إجمالي غرف العمارة']);
        }
        $branchId = BranchContext::id() ?? (int) $data['branch_id'];
        $this->assertSupervisorInBranch($data['supervisor_id'] ?? null, $branchId);

        DB::transaction(function () use ($data, $branchId, $layout, $singlesLeft) {
            $building = Building::create([
                'branch_id'     => $branchId,
                'name'          => $data['name'],
                'gender'        => $data['gender'],
                'supervisor_id' => $data['supervisor_id'] ?? null,
                'floors_count'  => $data['floors_count'],
                'notes'         => $data['notes'] ?? null,
            ]);

            foreach ($layout as $fi => $apartmentRooms) {
                $f = $fi + 1;
                $floor = Floor::create([
                    'building_id'  => $building->id,
                    'floor_number' => $f,
                ]);

                foreach ($apartmentRooms as $ai => $roomsCount) {
                    $a = $ai + 1;
                    $aptNumber = sprintf('%d%02d', $f, $a); // 101, 102 ...
                    $apartment = Apartment::create([
                        'floor_id'         => $floor->id,
                        'apartment_number' => $aptNumber,
                    ]);

                    for ($r = 1; $r <= $roomsCount; $r++) {
                        // تحديد نوع الغرفة
                        $type = match($data['room_type']) {
                            'single' => 'single',
                            'double' => 'double',
                            'mixed'  => ($r <= ceil($roomsCount * ($data['double_ratio'] ?? 50) / 100))
                                        ? 'double' : 'single',
                            'count'  => $singlesLeft-- > 0 ? 'single' : 'double',
                        };

                        $room = Room::create([
                            'apartment_id' => $apartment->id,
                            'room_number'  => chr(64 + $r), // A, B, C ...
                            'type'         => $type,
                            'status'       => 'available',
                        ]);

                        $bedsCount = $type === 'single' ? 1 : 2;
                        for ($b = 1; $b <= $bedsCount; $b++) {
                            Bed::create([
                                'room_id'    => $room->id,
                                'bed_number' => $b,
                                'user_id'    => null,
                            ]);
                        }
                    }
                }
            }
        });

        return redirect()->route('admin.buildings.index')
            ->with('success', 'تم إنشاء العمارة وكل مستوياتها بنجاح');
    }

    public function show(Building $building)
    {
        $building->load('supervisor','floors.apartments.rooms.beds.student');

        $stats = [
            'total_beds'    => $building->totalBeds(),
            'occupied_beds' => $building->occupiedBeds(),
            'rate'          => $building->occupancyRate(),
        ];

        return view('admin.buildings.show', compact('building','stats'));
    }

    public function edit(Building $building)
    {
        $supervisors = User::role('supervisor')->forBranch($building->branch_id)->get();
        return view('admin.buildings.edit', compact('building','supervisors'));
    }

    public function update(Request $request, Building $building)
    {
        $data = $request->validate([
            'name'          => 'required|string|max:100',
            'supervisor_id' => 'nullable|exists:users,id',
            'notes'         => 'nullable|string',
            'is_active'     => 'boolean',
        ]);

        $this->assertSupervisorInBranch($data['supervisor_id'] ?? null, (int) $building->branch_id);

        $building->update($data);

        return redirect()->route('admin.buildings.show', $building)
            ->with('success', 'تم تحديث بيانات العمارة');
    }

    public function destroy(Building $building)
    {
        // لا نحذف لو فيها طلاب
        if ($building->occupiedBeds() > 0) {
            return back()->withErrors(['error' => 'لا يمكن حذف عمارة بها طلاب مُسكَنون']);
        }

        $building->delete();

        return redirect()->route('admin.buildings.index')
            ->with('success', 'تم حذف العمارة');
    }

    /** المشرف المُسند لا بد أن يكون من نفس فرع العمارة */
    private function assertSupervisorInBranch(?int $supervisorId, int $branchId): void
    {
        if ($supervisorId && !User::whereKey($supervisorId)->where('branch_id', $branchId)->exists()) {
            throw ValidationException::withMessages(['supervisor_id' => 'المشرف المختار ليس من نفس فرع العمارة']);
        }
    }
}
