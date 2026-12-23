<?php
namespace App\Http\Controllers;

class NotificationController extends Controller
{
    public function index()
    {
        return view('notifications.index', ['notifications' => auth()->user()->notifications()->paginate(20)]);
    }

    /** يعلّم الإشعار مقروءاً ويفتح الصفحة المرتبطة به */
    public function open(string $id)
    {
        $notification = auth()->user()->notifications()->findOrFail($id);
        $notification->markAsRead();
        return redirect($notification->data['url'] ?? '/');
    }

    public function readAll()
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
        return back();
    }
}
