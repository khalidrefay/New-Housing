<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class HousingSeason extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['name','year','fee_amount','apply_start','apply_end','is_active'];
    protected $casts    = ['apply_start' => 'date', 'apply_end' => 'date', 'is_active' => 'boolean'];

    public function applications() { return $this->hasMany(Application::class); }

    public static function active(): ?self
    {
        return self::where('is_active', true)->latest()->first();
    }

    /** هل باب التقديم مفتوح الآن؟ (يوم النهاية محسوب) */
    public function isOpen(): bool
    {
        return $this->is_active
            && (!$this->apply_start || !$this->apply_start->startOfDay()->isFuture())
            && (!$this->apply_end || !$this->apply_end->endOfDay()->isPast());
    }
}
