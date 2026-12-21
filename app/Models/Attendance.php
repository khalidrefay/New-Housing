<?php
namespace App\Models;
use App\Models\Scopes\BranchViaRelationScope;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope(new BranchViaRelationScope('building'));
    }

    protected $fillable = ['student_id','building_id','date','status','note','recorded_by'];
    protected $casts    = ['date' => 'date'];

    public function student()    { return $this->belongsTo(User::class, 'student_id'); }
    public function building()   { return $this->belongsTo(Building::class); }
    public function recorder()   { return $this->belongsTo(User::class, 'recorded_by'); }

    public function getStatusArabicAttribute(): string
    {
        return match($this->status) {
            'present' => 'حاضر',
            'absent'  => 'غائب',
            'excused' => 'بإذن',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'present' => 'green',
            'absent'  => 'red',
            'excused' => 'yellow',
        };
    }
}
