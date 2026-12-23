<?php
namespace App\Models;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;

class Application extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use \OwenIt\Auditing\Auditable;

    use BelongsToBranch;

    protected $fillable = [
        'branch_id','applicant_type','decision_source','payment_due_at','user_id','housing_season_id','form_data','status',
        'score','score_breakdown','waitlist_position','rejection_reason','reviewed_by','submitted_at','reviewed_at'
    ];
    protected $casts = [
        'form_data'    => 'array',
        'score_breakdown' => 'array',
        'submitted_at' => 'datetime',
        'payment_due_at' => 'datetime',
        'reviewed_at'  => 'datetime',
    ];

    public function student()  { return $this->belongsTo(User::class, 'user_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function season()   { return $this->belongsTo(HousingSeason::class, 'housing_season_id'); }
    /** آخر محاولة دفع */
    public function payment()  { return $this->hasOne(Payment::class)->latest('id'); }
    public function payments() { return $this->hasMany(Payment::class)->latest('id'); }

    /**
     * نوع المتقدم: 'new' (جديد) | 'old' (قديم) | null (غير محدد).
     * المصدر: العمود applicant_type، وإلا المفتاح student_type داخل form_data.
     */
    public function kind(): ?string
    {
        $raw = $this->applicant_type ?? ($this->form_data['student_type'] ?? null);
        $raw = is_string($raw) ? mb_strtolower(trim($raw)) : $raw;
        return match ($raw) {
            'new', 'جديد', 'طالب جديد' => 'new',
            'old', 'قديم', 'طالب قديم' => 'old',
            default => null,
        };
    }

    public function getKindArabicAttribute(): string
    {
        return match ($this->kind()) { 'new' => 'جديد', 'old' => 'قديم', default => 'غير محدد' };
    }

    public function isManual(): bool
    {
        return $this->decision_source === 'manual';
    }

    public function getStatusArabicAttribute(): string
    {
        return match($this->status) {
            'draft'             => 'مسودة',
            'submitted'         => 'مُرسَل',
            'pending_payment'   => 'ينتظر الدفع',
            'payment_confirmed' => 'تم تأكيد الدفع',
            'accepted'          => 'مقبول',
            'rejected'          => 'مرفوض',
            'waitlisted'        => 'قائمة انتظار',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'accepted'          => 'green',
            'rejected'          => 'red',
            'waitlisted'        => 'yellow',
            'payment_confirmed' => 'blue',
            default             => 'gray',
        };
    }
}
