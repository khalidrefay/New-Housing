<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /*
    |--------------------------------------------------------------------------
    | قائمة كل الصلاحيات في النظام
    |--------------------------------------------------------------------------
    */
    private array $permissions = [

        // ── إدارة المستخدمين (Super Admin فقط) ──────────────────────
        'users.view',
        'users.create',
        'users.edit',
        'users.delete',

        // ── نموذج التقديم الديناميكي ──────────────────────────────────
        'form-fields.view',
        'form-fields.manage',

        // ── طلبات التقديم ─────────────────────────────────────────────
        'applications.view',
        'applications.review',
        'applications.reject',

        // ── الدفع ──────────────────────────────────────────────────────
        'payments.view',
        'payments.confirm-manual',
        'payments.reject-manual',

        // ── معايير القبول ─────────────────────────────────────────────
        'acceptance-criteria.view',
        'acceptance-criteria.manage',

        // ── التوزيع على الغرف ─────────────────────────────────────────
        'distribution.run',
        'distribution.manual-edit',

        // ── المباني والغرف ────────────────────────────────────────────
        'buildings.view',
        'buildings.manage',

        // ── الحضور ────────────────────────────────────────────────────
        'attendance.record',           // المشرف يسجّل
        'attendance.view-building',    // المشرف يشوف عمارته
        'attendance.view-all',         // الأدمن يشوف الكل
        'attendance.edit',             // الأدمن يصحّح سجلاً مغلقاً

        // ── مواسم التسكين والرسوم (مشتركة بين الفروع) ─────────────────
        'seasons.view',
        'seasons.manage',              // السوبر أدمن فقط

        // ── بوابة الطالب ──────────────────────────────────────────────
        'applications.submit',
        'payments.submit',

        // ── الشكاوى والصيانة ──────────────────────────────────────────
        'complaints.create',
        'complaints.view-building',    // المشرف يشوف عمارته
        'complaints.view-all',         // الأدمن يشوف الكل
        'complaints.update-status',

        // ── التقارير ──────────────────────────────────────────────────
        'reports.view-building',       // المشرف: تقرير عمارته
        'reports.view-all',            // الأدمن: كل التقارير
        'reports.export',
    ];

    /*
    |--------------------------------------------------------------------------
    | توزيع الصلاحيات على الأدوار
    |--------------------------------------------------------------------------
    */
    private array $rolePermissions = [

        /*
         * Super Admin
         * يأخذ كل الصلاحيات تلقائياً — أي صلاحية جديدة بتتضاف للـ seeder
         * بتتضاف له تلقائياً
         */
        'super_admin' => '*',

        /*
         * Housing Admin
         * كل شيء ما عدا إدارة المستخدمين
         */
        'housing_admin' => [
            'form-fields.view', 'form-fields.manage',
            'applications.view', 'applications.review', 'applications.reject',
            'payments.view', 'payments.confirm-manual', 'payments.reject-manual',
            'acceptance-criteria.view', 'acceptance-criteria.manage',
            'distribution.run', 'distribution.manual-edit',
            'buildings.view', 'buildings.manage',
            'attendance.view-all', 'attendance.edit',
            'seasons.view',
            'complaints.view-all', 'complaints.update-status',
            'reports.view-all', 'reports.export',
        ],

        /*
         * Finance (الإدارة المالية)
         * صفحة المدفوعات فقط
         */
        'finance' => [
            'payments.view', 'payments.confirm-manual', 'payments.reject-manual',
        ],

        /*
         * Supervisor
         * يتعامل فقط مع عمارته/عماراته
         */
        'supervisor' => [
            'attendance.record', 'attendance.view-building',
            'complaints.create', 'complaints.view-building', 'complaints.update-status',
            'reports.view-building', 'reports.export',
        ],

        /*
         * Student
         * بوابة الطالب: طلبه ومدفوعاته وشكاواه فقط
         */
        'student' => [
            'applications.submit', 'payments.submit', 'complaints.create',
        ],
    ];

    public function run(): void
    {
        // --- 1) إنشاء كل الصلاحيات ---
        foreach ($this->permissions as $permission) {
            Permission::firstOrCreate([
                'name'       => $permission,
                'guard_name' => 'web',
            ]);
        }

        // --- 2) إنشاء الأدوار وربطها بالصلاحيات ---
        foreach ($this->rolePermissions as $roleName => $perms) {
            $role = Role::firstOrCreate([
                'name'       => $roleName,
                'guard_name' => 'web',
            ]);

            if ($perms === '*') {
                $role->syncPermissions(Permission::all());
            } else {
                $role->syncPermissions($perms);
            }
        }

        // --- 3) أول Super Admin في النظام ---
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@housing.edu'],
            [
                'name'              => 'المدير الأعلى',
                'password'          => Hash::make('SuperAdmin@123'),
                'gender'            => 'male',
                'phone'             => '01000000001',
                'is_active'         => true,
                'email_verified_at' => now(),
            ]
        );
        $superAdmin->assignRole('super_admin');

        // --- 4) الفروع + حسابات كل فرع (أدمن / مالية / مشرف) ---
        $branches = [
            'tur'   => ['الطور',       'tur'],
            'sedr'  => ['رأس سدر',     'sedr'],
            'sharm' => ['شرم الشيخ',   'sharm'],
        ];
        $rows = [['Super Admin', 'superadmin@housing.edu', 'SuperAdmin@123', 'كل الفروع']];
        $n = 4;
        foreach ($branches as $slug => [$name]) {
            $branch = Branch::firstOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
            foreach ([
                ['housing_admin', "housing.$slug@housing.edu",    "Housing@123",    "مسؤول سكن $name"],
                ['finance',       "finance.$slug@housing.edu",    "Finance@123",    "الإدارة المالية - $name"],
                ['supervisor',    "supervisor.$slug@housing.edu", "Supervisor@123", "مشرف - $name"],
            ] as [$role, $email, $pass, $label]) {
                $u = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name'              => $label,
                        'password'          => Hash::make($pass),
                        'gender'            => 'male',
                        'phone'             => '010000000' . str_pad((string) $n++, 2, '0', STR_PAD_LEFT),
                        'is_active'         => true,
                        'email_verified_at' => now(),
                        'branch_id'         => $branch->id,
                    ]
                );
                $u->assignRole($role);
                $rows[] = [$role, $email, $pass, $name];
            }
        }
        // --- Output ---
        $this->command->info('');
        $this->command->info('✅  تم إنشاء الأدوار والصلاحيات والمستخدمين الافتراضيين');
        $this->command->table(['الدور', 'الإيميل', 'كلمة المرور', 'الفرع'], $rows);
    }
}
