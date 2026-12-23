<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HousingSeason;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** مواسم التسكين: الرسوم وفترة التقديم. موسم واحد فقط فعّال، ومشترك بين كل الفروع */
class SeasonController extends Controller
{
    public function index()
    {
        $seasons = HousingSeason::withCount(['applications' => fn ($q) => $q->where('status', '!=', 'draft')])->latest('year')->latest('id')->get();
        return view('admin.seasons.index', compact('seasons'));
    }

    public function create()
    {
        return view('admin.seasons.form', ['season' => new HousingSeason(['year' => now()->year, 'is_active' => !HousingSeason::active()])]);
    }

    public function store(Request $request)
    {
        $this->save($request, new HousingSeason());
        return redirect()->route('admin.seasons.index')->with('success', 'تمت إضافة الموسم');
    }

    public function edit(HousingSeason $season)
    {
        return view('admin.seasons.form', compact('season'));
    }

    public function update(Request $request, HousingSeason $season)
    {
        $this->save($request, $season);
        return redirect()->route('admin.seasons.index')->with('success', 'تم تحديث الموسم');
    }

    public function destroy(HousingSeason $season)
    {
        if ($season->applications()->withoutGlobalScopes()->exists()) {
            return back()->with('error', 'لا يمكن حذف موسم به طلبات. يمكنك تعطيله بدلاً من ذلك');
        }
        $season->delete();
        return back()->with('success', 'تم حذف الموسم');
    }

    private function save(Request $request, HousingSeason $season): void
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'year'        => 'required|integer|between:2000,2100',
            'fee_amount'  => 'required|numeric|min:1|max:1000000',
            'apply_start' => 'nullable|date',
            'apply_end'   => 'nullable|date|after_or_equal:apply_start',
        ]);
        $data['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use ($season, $data) {
            if ($data['is_active']) {
                HousingSeason::where('is_active', true)->whereKeyNot($season->id ?? 0)->get()->each->update(['is_active' => false]);
            }
            $season->fill($data)->save();
        });
    }
}
