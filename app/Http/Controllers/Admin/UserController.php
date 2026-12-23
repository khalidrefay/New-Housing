<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Building;
use App\Models\User;
use App\Notifications\AccountCreatedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with(['roles', 'branch'])->latest();

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(fn($q2) => $q2->where('name','like',"%{$q}%")->orWhere('email','like',"%{$q}%"));
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', fn($q) => $q->where('name', $request->role));
        }

        $users = $query->paginate(20)->withQueryString();

        $branches = Branch::orderBy('id')->get();

        return view('admin.users.index', compact('users', 'branches'));
    }

    public function create()
    {
        $branches = Branch::where('is_active', true)->orderBy('id')->get();
        $buildings = $this->buildings();
        return view('admin.users.create', compact('branches', 'buildings'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'                  => 'required|string|max:150',
            'email'                 => 'required|email|unique:users,email',
            'phone'                 => 'nullable|string|regex:/^01[0-9]{9}$/',
            'gender'                => 'required|in:male,female',
            'role'                  => 'required|in:super_admin,housing_admin,supervisor,finance',
            'branch_id'             => 'required_unless:role,super_admin|nullable|exists:branches,id',
            'password'              => 'required|min:8|confirmed',
            'building_ids'          => 'nullable|array',
            'building_ids.*'        => 'integer|exists:buildings,id',
        ]);

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?? null,
            'gender'    => $data['gender'],
            'branch_id' => $data['role'] === 'super_admin' ? null : $data['branch_id'],
            'password'  => Hash::make($data['password']),
            'is_active' => true,
        ]);

        $user->assignRole($data['role']);
        $this->syncBuildings($user, $data['role'], $data['building_ids'] ?? []);
        $user->notify(new AccountCreatedNotification($data['password'], $user->role_name_arabic));

        return redirect()->route('admin.users.index')
            ->with('success', "تم إنشاء حساب {$user->name} وإرسال بيانات الدخول إلى بريده");
    }

    public function edit(User $user)
    {
        $branches = Branch::where('is_active', true)->orderBy('id')->get();
        $buildings = $this->buildings();
        return view('admin.users.edit', compact('user', 'branches', 'buildings'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:150',
            'email'     => "required|email|unique:users,email,{$user->id}",
            'phone'     => 'nullable|string|regex:/^01[0-9]{9}$/',
            // حساب الطالب يبقى طالباً، ولا يُحوَّل موظف إلى طالب
            'role'      => $user->isStudent() ? 'required|in:student' : 'required|in:super_admin,housing_admin,supervisor,finance',
            'branch_id' => 'required_unless:role,super_admin|nullable|exists:branches,id',
            'is_active' => 'nullable|boolean',
            'password'  => 'nullable|min:8|confirmed',
            'building_ids'   => 'nullable|array',
            'building_ids.*' => 'integer|exists:buildings,id',
        ]);

        $user->update([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?? null,
            'branch_id' => $data['role'] === 'super_admin' ? null : $data['branch_id'],
            'is_active' => $request->boolean('is_active'),
            'password'  => !empty($data['password']) ? Hash::make($data['password']) : $user->password,
        ]);

        $user->syncRoles([$data['role']]);
        $this->syncBuildings($user, $data['role'], $data['building_ids'] ?? []);

        return redirect()->route('admin.users.index')
            ->with('success', 'تم تحديث بيانات المستخدم');
    }

    public function toggleActive(User $user)
    {
        // لا يمكن تعطيل نفسك
        if ($user->id === auth()->id()) {
            return back()->with('error', 'لا يمكنك تعطيل حسابك الخاص');
        }

        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'تفعيل' : 'تعطيل';

        return back()->with('success', "تم {$status} حساب {$user->name}");
    }

    /** كل العمارات بغض النظر عن الفرع المختار في القائمة الجانبية، لأن المستخدم قد يكون من فرع آخر */
    private function buildings()
    {
        return Building::withoutGlobalScopes()->with('branch', 'supervisor')->orderBy('branch_id')->orderBy('name')->get();
    }

    /** إسناد العمارات للمشرف (من نفس فرعه فقط) وسحب ما أُلغي تحديده */
    private function syncBuildings(User $user, string $role, array $ids): void
    {
        $ids = $role === 'supervisor' ? $ids : [];
        Building::withoutGlobalScopes()->where('supervisor_id', $user->id)
            ->where(fn ($q) => $q->whereNotIn('id', $ids)->orWhere('branch_id', '!=', $user->branch_id ?? 0))
            ->get()->each->update(['supervisor_id' => null]);
        Building::withoutGlobalScopes()->whereIn('id', $ids)->where('branch_id', $user->branch_id)
            ->get()->each->update(['supervisor_id' => $user->id]);
    }
}
