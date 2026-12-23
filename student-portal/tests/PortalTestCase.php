<?php

namespace Tests;

use App\Models\Apartment;
use App\Models\Application;
use App\Models\Bed;
use App\Models\BedAssignment;
use App\Models\Branch;
use App\Models\Building;
use App\Models\Floor;
use App\Models\FormField;
use App\Models\HousingSeason;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

/**
 * الجداول يملكها تطبيق الإدارة: الاختبارات تشغّل migrations المستودع الرئيسي (../database/migrations)
 * على SQLite في الذاكرة، ثم تُنشئ بيانات بسيطة بدل seeders تطبيق الإدارة.
 */
abstract class PortalTestCase extends TestCase
{
    use RefreshDatabase;

    protected Branch $tur;
    protected Branch $sharm;
    protected HousingSeason $season;

    protected function migrateFreshUsing(): array
    {
        $path = realpath(base_path('../database/migrations'));
        if (!$path) {
            $this->markTestSkipped('اختبارات البوابة تحتاج migrations تطبيق الإدارة في ../database/migrations');
        }
        return ['--path' => $path, '--realpath' => true];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('shared');
        config(['housing.admin_url' => 'https://admin.test', 'housing.student_email_domains' => ['uni.edu']]);

        foreach (['student', 'housing_admin', 'finance', 'supervisor', 'super_admin'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        $this->tur   = Branch::create(['slug' => 'tur', 'name' => 'الطور', 'is_active' => true]);
        $this->sharm = Branch::create(['slug' => 'sharm', 'name' => 'شرم الشيخ', 'is_active' => true]);
        foreach ([$this->tur, $this->sharm] as $branch) {
            foreach (['housing_admin', 'finance', 'supervisor'] as $role) {
                User::factory()->create(['email' => "{$role}.{$branch->slug}@housing.edu", 'branch_id' => $branch->id])->assignRole($role);
            }
        }

        $fields = [
            ['national_id', 'الرقم القومي', 'text', true, true, null],
            ['student_code', 'رقم القيد الجامعي', 'text', true, true, null],
            ['college', 'الكلية', 'select', true, false, ['الطب', 'الهندسة']],
            ['level', 'المستوى الدراسي', 'select', true, false, ['1', '2', '3', '4', '5']],
            ['gpa', 'المعدل التراكمي (GPA)', 'number', false, false, null],
            ['governorate', 'المحافظة', 'select', true, false, ['القاهرة', 'الجيزة']],
            ['phone', 'رقم الهاتف', 'tel', true, false, null],
            ['chronic_diseases', 'أمراض مزمنة (إن وُجدت)', 'textarea', false, false, null],
        ];
        foreach ($fields as $i => [$name, $label, $type, $required, $protected, $options]) {
            FormField::create(['name' => $name, 'label' => $label, 'type' => $type, 'is_required' => $required, 'is_protected' => $protected,
                'options' => $options, 'is_active' => true, 'sort_order' => $i + 1]);
        }

        $this->season = HousingSeason::create(['name' => '2026/2027', 'year' => 2026, 'fee_amount' => 3000,
            'apply_start' => now()->subDay(), 'apply_end' => now()->addMonth(), 'is_active' => true]);
    }

    protected function staff(string $role, string $branch = 'tur'): User
    {
        return User::where('email', "{$role}.{$branch}@housing.edu")->firstOrFail();
    }

    protected function student(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['branch_id' => $this->tur->id])->assignRole('student');
    }

    protected function application(User $student, string $status = 'submitted', array $attributes = []): Application
    {
        return Application::create($attributes + [
            'user_id' => $student->id, 'branch_id' => $student->branch_id, 'housing_season_id' => $this->season->id,
            'form_data' => $this->validForm(), 'status' => $status, 'applicant_type' => 'new', 'submitted_at' => now(),
        ]);
    }

    protected function building(): Building
    {
        $building = Building::create(['branch_id' => $this->tur->id, 'name' => 'عمارة 1', 'gender' => 'male', 'floors_count' => 1,
            'supervisor_id' => $this->staff('supervisor')->id]);
        $apt = Apartment::create(['floor_id' => Floor::create(['building_id' => $building->id, 'floor_number' => 1])->id, 'apartment_number' => '101']);
        $room = Room::create(['apartment_id' => $apt->id, 'room_number' => 'A', 'type' => 'double', 'status' => 'available']);
        foreach ([1, 2] as $n) {
            Bed::create(['room_id' => $room->id, 'bed_number' => $n]);
        }
        return $building;
    }

    protected function house(User $student, Building $building): Bed
    {
        $bed = Bed::whereNull('user_id')->whereHas('room.apartment.floor', fn ($q) => $q->where('building_id', $building->id))->first();
        $bed->update(['user_id' => $student->id]);
        // تطبيق الإدارة يسجّل الإقامة في bed_assignments عند التسكين
        BedAssignment::create(['bed_id' => $bed->id, 'building_id' => $building->id, 'user_id' => $student->id, 'assigned_at' => now()]);
        return $bed;
    }

    protected function validForm(array $overrides = []): array
    {
        return $overrides + [
            'national_id' => '30001011234567', 'student_code' => 'S-1', 'college' => 'الهندسة', 'level' => '2',
            'gpa' => '3.2', 'governorate' => 'القاهرة', 'phone' => '01012345678',
        ];
    }
}
