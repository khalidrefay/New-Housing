<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = ['apartment_id','room_number','type','status'];

    public function apartment() { return $this->belongsTo(Apartment::class); }
    public function beds()      { return $this->hasMany(Bed::class)->orderBy('bed_number'); }

    /** السرير الفارغ الأول */
    public function firstAvailableBed(): ?Bed
    {
        return $this->beds()->whereNull('user_id')->first();
    }

    /** عدد الأسرة الكلي */
    public function bedsCount(): int
    {
        return $this->type === 'single' ? 1 : 2;
    }

    public function getTypeArabicAttribute(): string
    {
        return $this->type === 'single' ? 'فردية' : 'مزدوجة';
    }

    public function getStatusArabicAttribute(): string
    {
        return match($this->status) {
            'available'   => 'متاحة',
            'partial'     => 'مشغولة جزئياً',
            'full'        => 'ممتلئة',
            'maintenance' => 'صيانة',
            'inactive'    => 'معطّلة',
        };
    }

    /** تحديث الـ status تلقائياً بعد أي تغيير في الأسرة */
    public function refreshStatus(): void
    {
        $occupied = $this->beds()->whereNotNull('user_id')->count();
        $total    = $this->bedsCount();
        $this->status = match(true) {
            $occupied === 0         => 'available',
            $occupied < $total      => 'partial',
            default                 => 'full',
        };
        $this->save();
    }
}
