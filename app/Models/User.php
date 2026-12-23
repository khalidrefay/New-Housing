<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, Notifiable, HasRoles, \OwenIt\Auditing\Auditable;

    /** لا تُكتب في سجل التدقيق */
    protected $auditExclude = ['password', 'remember_token', 'last_login_at'];

    /*
    |--------------------------------------------------------------------------
    | الحقول المسموح بملئها (Mass Assignment)
    |--------------------------------------------------------------------------
    */
    protected $fillable = [
        'branch_id',
        'name',
        'email',
        'password',
        'gender',
        'phone',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'is_active'         => 'boolean',
            'password'          => 'hashed',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods — اختصارات للتحقق من الدور
    |--------------------------------------------------------------------------
    | استخدامها في أي مكان: auth()->user()->isSuperAdmin()
    */
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /** مستخدمو فرع معيّن (السوبر أدمن بلا فرع) */
    public function scopeForBranch($q, ?int $branchId)
    {
        return $branchId ? $q->where('branch_id', $branchId) : $q;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isHousingAdmin(): bool
    {
        return $this->hasRole('housing_admin');
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(['super_admin', 'housing_admin']);
    }

    public function isFinance(): bool
    {
        return $this->hasRole('finance');
    }

    public function isSupervisor(): bool
    {
        return $this->hasRole('supervisor');
    }

    public function isStudent(): bool
    {
        return $this->hasRole('student');
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships — العلاقات مع باقي الجداول
    |--------------------------------------------------------------------------
    */

    // المشرف → العمارات المُسندة إليه
    public function supervisedBuildings()
    {
        return $this->hasMany(\App\Models\Building::class, 'supervisor_id');
    }

    // الطالب → طلباته
    public function applications()
    {
        return $this->hasMany(\App\Models\Application::class);
    }

    /** آخر طلب سكن للطالب */
    public function latestApplication()
    {
        return $this->hasOne(\App\Models\Application::class)->latest('id');
    }

    // الطالب → السرير المُخصَّص له
    public function bed()
    {
        return $this->hasOne(\App\Models\Bed::class);
    }

    // الطالب/المشرف → شكاواه
    public function complaints()
    {
        return $this->hasMany(\App\Models\Complaint::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors — قيم محسوبة
    |--------------------------------------------------------------------------
    */

    // اسم الدور بالعربي — للعرض في الواجهة
    public function getRoleNameArabicAttribute(): string
    {
        return match (true) {
            $this->isSuperAdmin()   => 'مدير أعلى',
            $this->isHousingAdmin() => 'مسؤول سكن',
            $this->isFinance()      => 'الإدارة المالية',
            $this->isSupervisor()   => 'مشرف',
            $this->isStudent()      => 'طالب',
            default                 => 'غير محدد',
        };
    }

    // اسم الجنس بالعربي
    public function getGenderArabicAttribute(): string
    {
        return $this->gender === 'male' ? 'ذكر' : 'أنثى';
    }
}
