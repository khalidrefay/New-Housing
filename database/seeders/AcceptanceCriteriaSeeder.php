<?php

namespace Database\Seeders;

use App\Models\AcceptanceCriterion;
use Illuminate\Database\Seeder;

/**
 * معايير قبول افتراضية — الأدمن يعدّلها أو يحذفها أو يضيف غيرها من صفحة "معايير القبول".
 * لا تُنشأ إلا إذا كان الجدول فارغاً.
 */
class AcceptanceCriteriaSeeder extends Seeder
{
    public function run(): void
    {
        if (AcceptanceCriterion::exists()) {
            return;
        }

        $defaults = [
            // الشرط الإلزامي: المستويات المؤهلة
            ['name' => 'المستويات المؤهلة (1 إلى 4)', 'field_key' => 'level', 'operator' => 'in',
             'value' => '1,2,3,4', 'weight' => 0, 'is_mandatory' => true, 'is_active' => false],

            // نقاط تناسبية على المعدل (من 4)
            ['name' => 'المعدل التراكمي (من 4)', 'field_key' => 'gpa', 'operator' => 'scale',
             'value' => '4', 'weight' => 40, 'is_mandatory' => false, 'is_active' => true],

            // أولوية للمحافظات البعيدة: أي محافظة غير القاهرة والجيزة
            ['name' => 'أولوية للقادمين من خارج القاهرة الكبرى', 'field_key' => 'governorate', 'operator' => 'not_in',
             'value' => 'القاهرة,الجيزة,القليوبية', 'weight' => 25, 'is_mandatory' => false, 'is_active' => true],

            ['name' => 'حالة صحية مزمنة', 'field_key' => 'chronic_diseases', 'operator' => 'filled',
             'value' => null, 'weight' => 15, 'is_mandatory' => false, 'is_active' => true],

            ['name' => 'المستوى الدراسي الأول والثاني', 'field_key' => 'level', 'operator' => 'in',
             'value' => '1,2', 'weight' => 10, 'is_mandatory' => false, 'is_active' => true],
        ];

        foreach ($defaults as $row) {
            AcceptanceCriterion::create($row);
        }
    }
}
