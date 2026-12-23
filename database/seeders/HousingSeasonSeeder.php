<?php
namespace Database\Seeders;

use App\Models\HousingSeason;
use Illuminate\Database\Seeder;

/** موسم تجريبي ليعمل التقديم فوراً — عدّل الرسوم والتواريخ من شاشة "مواسم التسكين" */
class HousingSeasonSeeder extends Seeder
{
    public function run(): void
    {
        if (HousingSeason::exists()) {
            return;
        }
        HousingSeason::create([
            'name' => now()->year . '/' . (now()->year + 1), 'year' => now()->year, 'fee_amount' => 3000,
            'apply_start' => now()->startOfMonth(), 'apply_end' => now()->addMonths(3)->endOfMonth(), 'is_active' => true,
        ]);
    }
}
