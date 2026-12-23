<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\HousingSeason;
use App\Services\ReportExporter;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** تقارير الإدارة، مفلترة تلقائياً بفرع المستخدم */
class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        [$key, $filters] = $this->filters($request);

        return view('admin.reports.index', [
            'key'       => $key,
            'filters'   => $filters,
            'available' => $this->available(),
            'report'    => $this->reports->admin($key, $filters),
            'buildings' => Building::with('branch')->orderBy('gender')->orderBy('name')->get(),
            'seasons'   => HousingSeason::latest('year')->get(),
        ]);
    }

    public function export(Request $request, ReportExporter $exporter)
    {
        $format = $request->validate(['format' => 'required|in:xlsx,pdf'])['format'];
        [$key, $filters] = $this->filters($request);

        return $exporter->download($this->reports->admin($key, $filters), $format, "{$key}-" . now()->format('Y-m-d'));
    }

    /** تقارير الحضور تتطلب صلاحية attendance.view-all */
    private function available(): array
    {
        return auth()->user()->can('attendance.view-all')
            ? ReportService::REPORTS
            : array_diff_key(ReportService::REPORTS, ['absences' => 1, 'attendance' => 1]);
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'report'      => ['nullable', Rule::in(array_keys($this->available()))],
            'month'       => 'nullable|date_format:Y-m',
            'building_id' => 'nullable|integer',
            'season_id'   => 'nullable|integer|exists:housing_seasons,id',
        ]);

        return [$data['report'] ?? 'occupancy', [
            'month'       => $data['month'] ?? now()->format('Y-m'),
            // العمارة تُتحقق عبر Building (المفلتر بالفرع) فلا يمكن طلب عمارة فرع آخر
            'building_id' => isset($data['building_id']) ? Building::findOrFail($data['building_id'])->id : null,
            'season_id'   => isset($data['season_id']) ? (int) $data['season_id'] : null,
        ]];
    }
}
