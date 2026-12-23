<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormField extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use \OwenIt\Auditing\Auditable;

    public const TYPES = [
        'text' => 'نص قصير', 'number' => 'رقم', 'email' => 'بريد إلكتروني', 'tel' => 'هاتف',
        'textarea' => 'نص طويل', 'select' => 'قائمة منسدلة', 'file' => 'ملف / صورة',
        'date' => 'تاريخ', 'checkbox' => 'خانة اختيار',
    ];

    protected $fillable = ['label', 'name', 'type', 'options', 'is_required', 'is_protected', 'is_active', 'sort_order'];

    protected $casts = [
        'options'      => 'array',
        'is_required'  => 'boolean',
        'is_protected' => 'boolean',
        'is_active'    => 'boolean',
    ];

    public function getTypeArabicAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
