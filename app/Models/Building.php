<?php
namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Building extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use \OwenIt\Auditing\Auditable;

    use BelongsToBranch;

    protected $fillable = ['branch_id','name','gender','floors_count','notes','supervisor_id','is_active'];
    protected $casts    = ['is_active' => 'boolean'];

    // ── Relations ──────────────────────────────────────────────────────
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function floors(): HasMany
    {
        return $this->hasMany(Floor::class)->orderBy('floor_number');
    }

    public function apartments(): HasManyThrough
    {
        return $this->hasManyThrough(Apartment::class, Floor::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    // ── Helpers ────────────────────────────────────────────────────────
    /** جميع الغرف عبر floors → apartments → rooms */
    public function rooms()
    {
        return Room::whereHas('apartment.floor', fn($q) => $q->where('building_id', $this->id));
    }

    /** جميع الطلاب المُسكَنين في العمارة */
    public function students()
    {
        return User::whereHas('bed.room.apartment.floor', fn($q) => $q->where('building_id', $this->id));
    }

    /** إجمالي الأسرة */
    public function totalBeds(): int
    {
        return Bed::whereHas('room.apartment.floor', fn($q) => $q->where('building_id', $this->id))->count();
    }

    /** الأسرة المشغولة */
    public function occupiedBeds(): int
    {
        return Bed::whereNotNull('user_id')
            ->whereHas('room.apartment.floor', fn($q) => $q->where('building_id', $this->id))
            ->count();
    }

    /** نسبة الإشغال */
    public function occupancyRate(): float
    {
        $total = $this->totalBeds();
        return $total > 0 ? round($this->occupiedBeds() / $total * 100, 1) : 0;
    }

    public function getGenderArabicAttribute(): string
    {
        return $this->gender === 'male' ? 'ذكور' : 'إناث';
    }
}
