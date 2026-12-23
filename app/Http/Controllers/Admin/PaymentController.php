<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request)
    {
        $query = Payment::with('application.student')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $payments = $query->paginate(20)->withQueryString();
        $pendingCount = Payment::where('status', 'receipt_uploaded')->count();

        return view('admin.payments.index', compact('payments', 'pendingCount'));
    }

    /** الإيصالات في المجلد المشترك مع بوابة الطالب؛ الإيصالات القديمة قد تكون في القرص الخاص أو العام */
    public function receipt(Payment $payment)
    {
        abort_unless($payment->receipt_path, 404);
        foreach (['shared', 'local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($payment->receipt_path)) {
                return Storage::disk($disk)->response($payment->receipt_path);
            }
        }
        abort(404);
    }

    public function confirm(Payment $payment)
    {
        try {
            $this->payments->confirm($payment, auth()->id());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'تم تأكيد الدفع بنجاح');
    }

    public function reject(Request $request, Payment $payment)
    {
        $data = $request->validate(['rejection_reason' => 'required|string|max:500']);
        try {
            $this->payments->reject($payment, $data['rejection_reason']);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'تم رفض الإيصال مع إخطار الطالب');
    }
}
