<?php
namespace App\Models;
use App\Models\Scopes\BranchViaRelationScope;
use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope(new BranchViaRelationScope('building'));
    }

    protected $fillable = [
        'user_id','building_id','room_id','type','title',
        'body','images','status','assigned_to','admin_note','closed_at'
    ];
    protected $casts = ['images' => 'array', 'closed_at' => 'datetime'];

    public function reporter()   { return $this->belongsTo(User::class, 'user_id'); }
    public function building()   { return $this->belongsTo(Building::class); }
    public function room()       { return $this->belongsTo(Room::class); }
    public function assignee()   { return $this->belongsTo(User::class, 'assigned_to'); }

    public function getTypeArabicAttribute(): string
    {
        return match($this->type) {
            'electrical' => 'كهرباء',
            'plumbing'   => 'سباكة',
            'cleaning'   => 'نظافة',
            'security'   => 'أمن',
            'other'      => 'أخرى',
        };
    }

    public function getStatusArabicAttribute(): string
    {
        return match($this->status) {
            'open'             => 'مفتوحة',
            'in_progress'      => 'قيد المعالجة',
            'pending_feedback' => 'تنتظر التقييم',
            'closed'           => 'مُغلقة',
            'rejected'         => 'مرفوضة',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'open'             => 'red',
            'in_progress'      => 'yellow',
            'pending_feedback' => 'blue',
            'closed'           => 'green',
            'rejected'         => 'gray',
        };
    }
}
