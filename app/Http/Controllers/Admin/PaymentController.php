<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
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

    public function confirm(Payment $payment)
    {
        $payment->update([
            'status'       => 'confirmed',
            'confirmed_by' => auth()->id(),
            'confirmed_at' => now(),
        ]);

        // تحديث حالة الطلب
        $payment->application->update(['status' => 'payment_confirmed']);

        return back()->with('success', 'تم تأكيد الدفع بنجاح');
    }

    public function reject(Request $request, Payment $payment)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $payment->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->rejection_reason,
        ]);

        return back()->with('success', 'تم رفض الإيصال مع إخطار الطالب');
    }
}
