<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class HousingSeason extends Model
{
    protected $fillable = ['name','year','fee_amount','apply_start','apply_end','is_active'];
    protected $casts    = ['apply_start' => 'date', 'apply_end' => 'date', 'is_active' => 'boolean'];

    public function applications() { return $this->hasMany(Application::class); }

    public static function active(): ?self
    {
        return self::where('is_active', true)->latest()->first();
    }
}
