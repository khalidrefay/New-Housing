<?php
namespace App\Http\Controllers;

use App\Models\Complaint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** صور الشكوى: في المجلد المشترك مع بوابة الطالب (أو القرص العام للصور الأقدم)، ولا تُعرض إلا لمن يرى الشكوى */
class ComplaintImageController extends Controller
{
    public function __invoke(Complaint $complaint, int $index)
    {
        Gate::authorize('view', $complaint);
        $path = $complaint->images[$index] ?? abort(404);
        abort_unless(is_string($path), 404);
        foreach (['shared', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path);
            }
        }
        abort(404);
    }
}
