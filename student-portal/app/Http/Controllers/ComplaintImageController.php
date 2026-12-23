<?php
namespace App\Http\Controllers;

use App\Models\Complaint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** صور الشكوى محفوظة في المجلد المشترك الخاص، ولا يراها إلا صاحب الشكوى */
class ComplaintImageController extends Controller
{
    public function __invoke(Complaint $complaint, int $index)
    {
        Gate::authorize('view', $complaint);
        $path = $complaint->images[$index] ?? abort(404);
        abort_unless(is_string($path) && Storage::disk('shared')->exists($path), 404);
        return Storage::disk('shared')->response($path);
    }
}
