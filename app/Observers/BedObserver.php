<?php
namespace App\Observers;

use App\Models\Bed;
use App\Models\BedAssignment;

/** يحفظ تاريخ الإقامة كلما تغيّر ساكن السرير، أياً كان مصدر التغيير */
class BedObserver
{
    public function updated(Bed $bed): void
    {
        if (!$bed->wasChanged('user_id')) {
            return;
        }

        BedAssignment::where('bed_id', $bed->id)->whereNull('released_at')->update(['released_at' => now()]);

        if ($bed->user_id) {
            BedAssignment::create([
                'bed_id'      => $bed->id,
                'building_id' => $bed->room->apartment->floor->building_id,
                'user_id'     => $bed->user_id,
                'assigned_at' => now(),
            ]);
        }
    }
}
