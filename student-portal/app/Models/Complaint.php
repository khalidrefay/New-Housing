<?php
namespace App\Models;
use App\Models\Scopes\BranchViaRelationScope;
use Illuminate\Database\Eloquent\Model;

class Complaint extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected static function booted(): void
    {
        static::addGlobalScope(new BranchViaRelationScope('building'));
    }

    protected $fillable = [
        'user_id','building_id','room_id','type','title',
        'body','images','status','priority','assigned_to','admin_note','first_response_at','closed_at'
    ];
    protected $casts = ['images' => 'array', 'closed_at' => 'datetime', 'first_response_at' => 'datetime'];

    public const TYPES      = ['electrical' => 'كهرباء', 'plumbing' => 'سباكة', 'cleaning' => 'نظافة', 'security' => 'أمن', 'other' => 'أخرى'];
    public const STATUSES   = ['open' => 'مفتوحة', 'in_progress' => 'قيد المعالجة', 'pending_feedback' => 'تنتظر التقييم', 'closed' => 'مُغلقة', 'rejected' => 'مرفوضة'];
    public const PRIORITIES = ['low' => 'منخفضة', 'normal' => 'عادية', 'high' => 'عالية', 'urgent' => 'عاجلة'];

    public function reporter()   { return $this->belongsTo(User::class, 'user_id'); }
    public function building()   { return $this->belongsTo(Building::class); }
    public function room()       { return $this->belongsTo(Room::class); }
    public function comments()   { return $this->hasMany(ComplaintComment::class)->oldest(); }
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

    public function getPriorityArabicAttribute(): string
    {
        return self::PRIORITIES[$this->priority] ?? 'عادية';
    }

    public function isFinished(): bool
    {
        return in_array($this->status, ['closed', 'rejected'], true);
    }

    /** زمن أول استجابة بالساعات، أو null إن لم يُستجَب بعد */
    public function responseHours(): ?float
    {
        return $this->first_response_at ? round($this->created_at->diffInMinutes($this->first_response_at) / 60, 1) : null;
    }

    /** زمن الحل بالساعات */
    public function resolutionHours(): ?float
    {
        return $this->closed_at ? round($this->created_at->diffInMinutes($this->closed_at) / 60, 1) : null;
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
