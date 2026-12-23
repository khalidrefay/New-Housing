<?php

namespace Tests;

use App\Models\Apartment;
use App\Models\Application;
use App\Models\Bed;
use App\Models\Branch;
use App\Models\Building;
use App\Models\Floor;
use App\Models\HousingSeason;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/** بيئة جاهزة: الأدوار والفروع والموسم والحقول من الـ seeders الفعلية */
abstract class HousingTestCase extends TestCase
{
    use RefreshDatabase;

    protected Branch $tur;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
        Storage::fake('public');
        Storage::fake('shared');
        $this->seed(DatabaseSeeder::class);
        $this->tur = Branch::where('slug', 'tur')->first();
    }

    protected function staff(string $prefix, string $branch = 'tur'): User
    {
        return User::where('email', $prefix === 'superadmin' ? 'superadmin@housing.edu' : "{$prefix}.{$branch}@housing.edu")->firstOrFail();
    }

    protected function student(array $attributes = []): User
    {
        $user = User::factory()->create($attributes + ['branch_id' => $this->tur->id]);
        $user->assignRole('student');
        return $user;
    }

    protected function application(User $student, string $status = 'submitted', array $attributes = []): Application
    {
        return Application::create($attributes + [
            'user_id' => $student->id, 'branch_id' => $student->branch_id, 'housing_season_id' => HousingSeason::active()->id,
            'form_data' => ['gpa' => 3, 'college' => 'الطب', 'level' => '1'], 'status' => $status, 'applicant_type' => 'new', 'submitted_at' => now(),
        ]);
    }

    /** عمارة بدور واحد وشقة واحدة وعدد من الغرف المزدوجة */
    protected function building(int $rooms = 1, array $attributes = []): Building
    {
        $building = Building::create($attributes + ['branch_id' => $this->tur->id, 'name' => 'عمارة 1', 'gender' => 'male', 'floors_count' => 1,
            'supervisor_id' => $this->staff('supervisor')->id]);
        $apt = Apartment::create(['floor_id' => Floor::create(['building_id' => $building->id, 'floor_number' => 1])->id, 'apartment_number' => '101']);
        for ($r = 0; $r < $rooms; $r++) {
            $room = Room::create(['apartment_id' => $apt->id, 'room_number' => chr(65 + $r), 'type' => 'double', 'status' => 'available']);
            foreach ([1, 2] as $n) {
                Bed::create(['room_id' => $room->id, 'bed_number' => $n]);
            }
        }
        return $building;
    }

    protected function house(User $student, Building $building): Bed
    {
        $bed = Bed::whereNull('user_id')->whereHas('room.apartment.floor', fn ($q) => $q->where('building_id', $building->id))->first();
        $bed->update(['user_id' => $student->id]);
        $bed->room->refreshStatus();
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
