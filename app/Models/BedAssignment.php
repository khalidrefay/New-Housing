<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** سجل إقامة طالب في سرير: يُكتب تلقائياً من BedObserver */
class BedAssignment extends Model
{
    protected $fillable = ['bed_id', 'building_id', 'user_id', 'assigned_at', 'released_at'];
    protected $casts    = ['assigned_at' => 'datetime', 'released_at' => 'datetime'];

    public function bed()      { return $this->belongsTo(Bed::class); }
    public function building() { return $this->belongsTo(Building::class); }
    public function student()  { return $this->belongsTo(User::class, 'user_id'); }
}
