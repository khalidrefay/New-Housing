<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use OwenIt\Auditing\Models\Audit;

/** سجل التدقيق: من غيّر ماذا ومتى */
class AuditController extends Controller
{
    public const MODELS = [
        'Application' => 'طلب سكن', 'Payment' => 'دفعة', 'User' => 'مستخدم', 'Building' => 'عمارة', 'Room' => 'غرفة', 'Bed' => 'سرير',
        'Attendance' => 'حضور', 'Complaint' => 'شكوى', 'AcceptanceCriterion' => 'معيار قبول', 'FormField' => 'حقل نموذج', 'HousingSeason' => 'موسم',
    ];
    public const EVENTS = ['created' => 'إنشاء', 'updated' => 'تعديل', 'deleted' => 'حذف'];

    public function index(Request $request)
    {
        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date']);

        $audits = Audit::with('user')
            ->when(array_key_exists((string) $request->model, self::MODELS), fn ($q) => $q->where('auditable_type', 'App\\Models\\' . $request->model))
            ->when(array_key_exists((string) $request->event, self::EVENTS), fn ($q) => $q->where('event', $request->event))
            ->when($request->filled('record'), fn ($q) => $q->where('auditable_id', (int) $request->record))
            ->when($request->filled('user'), fn ($q) => $q->whereHasMorph('user', [\App\Models\User::class], fn ($u) => $u->where('name', 'like', "%{$request->input('user')}%")))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.audits.index', ['audits' => $audits, 'models' => self::MODELS, 'events' => self::EVENTS]);
    }
}
