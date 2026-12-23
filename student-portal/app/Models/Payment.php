<?php
namespace App\Models;
use App\Models\Scopes\BranchViaRelationScope;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected static function booted(): void
    {
        static::addGlobalScope(new BranchViaRelationScope('application'));
    }

    protected $fillable = [
        'application_id','amount','method','status',
        'transaction_id','receipt_path','rejection_reason','confirmed_by','confirmed_at'
    ];
    protected $casts = ['confirmed_at' => 'datetime'];

    public function application()  { return $this->belongsTo(Application::class); }
    public function confirmedBy()  { return $this->belongsTo(User::class, 'confirmed_by'); }

    public function getStatusArabicAttribute(): string
    {
        return match($this->status) {
            'pending'          => 'لم يُدفع بعد',
            'receipt_uploaded' => 'إيصال مرفوع — ينتظر التأكيد',
            'processing'       => 'جارٍ المعالجة',
            'confirmed'        => 'مؤكَّد',
            'rejected'         => 'مرفوض',
            'failed'           => 'فشل الدفع',
        };
    }

    public function getMethodArabicAttribute(): string
    {
        return $this->method === 'online' ? 'إلكتروني' : 'إيصال يدوي';
    }
}
