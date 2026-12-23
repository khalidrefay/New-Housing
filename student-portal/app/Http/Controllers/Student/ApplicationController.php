<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\HousingSeason;
use App\Services\ApplicationFormService;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function __construct(private ApplicationFormService $form) {}

    public function edit()
    {
        $student     = auth()->user();
        $application = $this->form->current($student);
        $season      = HousingSeason::active();

        return view('student.application', [
            'application' => $application,
            'season'      => $season,
            'fields'      => $this->form->fields(),
            'returning'   => $this->form->isReturning($student, $application),
            'editable'    => $application ? $application->status === 'draft' && ($application->reviewed_at || $season?->isOpen()) : (bool) $season?->isOpen(),
        ]);
    }

    public function save(Request $request)
    {
        $submit = $request->input('action') === 'submit';
        try {
            $this->form->save($request, auth()->user(), $submit);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $submit
            ? redirect()->route('student.dashboard')->with('success', 'تم إرسال طلبك بنجاح')
            : redirect()->route('student.application.edit')->with('success', 'تم حفظ المسودة. لن يُراجَع طلبك إلا بعد الضغط على «إرسال الطلب»');
    }
}
