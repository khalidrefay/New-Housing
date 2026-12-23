<?php
namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** تعليقات الشكوى: مشتركة بين الطالب والمشرف والأدمن */
class ComplaintCommentController extends Controller
{
    public function store(Request $request, Complaint $complaint, ComplaintService $service)
    {
        Gate::authorize('comment', $complaint);
        $service->comment($complaint, $request->user(), $request->validate(['body' => 'required|string|max:2000'])['body']);
        return back()->with('success', 'تمت إضافة التعليق');
    }
}
