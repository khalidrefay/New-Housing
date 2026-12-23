<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    /** إخراج الغرفة من الخدمة (صيانة/تعطيل) أو إعادتها. الساكنون الحاليون يبقون حتى يُنقَلوا يدوياً */
    public function updateStatus(Request $request, Room $room)
    {
        // علاقة building مفلترة بالفرع: null تعني أن الغرفة تخص فرعاً آخر
        abort_unless($room->apartment->floor->building, 404);
        $status = $request->validate(['status' => 'required|in:available,maintenance,inactive'])['status'];

        $room->update(['status' => $status]);
        $room->refreshStatus();   // "متاحة" تُحسب من إشغال الأسرة: متاحة / جزئية / ممتلئة

        $occupied = $room->beds()->whereNotNull('user_id')->count();
        return back()->with('success', "حالة الغرفة {$room->room_number}: {$room->status_arabic}"
            . ($status !== 'available' && $occupied ? " — بها {$occupied} طالب، انقلهم من شاشة التوزيع اليدوي" : ''));
    }
}
