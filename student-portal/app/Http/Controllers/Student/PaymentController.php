<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\ApplicationFormService;
use App\Services\PaymentService;
use App\Services\PaymobGateway;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments, private ApplicationFormService $form) {}

    public function show()
    {
        $application = $this->application()->load('payments');

        return view('student.payment', [
            'application' => $application,
            'amount'      => $this->payments->amountFor($application),
            'blocked'     => $this->payments->blockedReason($application),
            'online'      => PaymobGateway::configured(),
        ]);
    }

    public function online()
    {
        abort_unless(PaymobGateway::configured(), 404);
        try {
            return redirect()->away($this->payments->startOnline($this->application()));
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function receipt(Request $request)
    {
        $request->validate(['receipt' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120']);
        try {
            $this->payments->uploadReceipt($this->application(), $request->file('receipt'));
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'تم رفع الإيصال وسيراجعه المسؤول قريباً');
    }

    /** عودة الطالب من صفحة البوابة. النتيجة المعتمدة تأتي من الـ webhook فقط، لا من هذا الرابط */
    public function return()
    {
        return redirect()->route('student.payment.show')->with('success', 'عُدت من صفحة الدفع. ستُحدَّث حالة الدفع خلال لحظات فور تأكيد البوابة');
    }

    private function application(): Application
    {
        return $this->form->current(auth()->user()) ?? abort(404, 'لا يوجد طلب سكن');
    }
}
