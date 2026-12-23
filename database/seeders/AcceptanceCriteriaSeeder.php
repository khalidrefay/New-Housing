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
            // الطلاب القدامى: المعدل التراكمي. الجدد: نسبة الثانوية العامة (لا GPA لهم بعد)
            ['name' => 'المعدل التراكمي (من 4)', 'field_key' => 'gpa', 'operator' => 'scale',
             'value' => '4', 'weight' => 40, 'is_mandatory' => false, 'is_active' => true, 'applies_to' => 'old'],

            ['name' => 'نسبة الثانوية العامة (من 100)', 'field_key' => 'high_school_percent', 'operator' => 'scale',
             'value' => '100', 'weight' => 40, 'is_mandatory' => false, 'is_active' => true, 'applies_to' => 'new'],

            // أولوية للمحافظات البعيدة: أي محافظة غير القاهرة والجيزة
            ['name' => 'أولوية للقادمين من خارج القاهرة الكبرى', 'field_key' => 'governorate', 'operator' => 'not_in',
             'value' => 'القاهرة,الجيزة,القليوبية', 'weight' => 25, 'is_mandatory' => false, 'is_active' => true],

            ['name' => 'حالة صحية مزمنة', 'field_key' => 'chronic_diseases', 'operator' => 'filled',
             'value' => null, 'weight' => 15, 'is_mandatory' => false, 'is_active' => true],

            ['name' => 'المستوى الدراسي الأول والثاني', 'field_key' => 'level', 'operator' => 'in',
             'value' => '1,2', 'weight' => 10, 'is_mandatory' => false, 'is_active' => true],

            // معايير جاهزة لكنها معطّلة
            ['name' => 'الدخل المنخفض للأسرة (حتى 10000 ج.م)', 'field_key' => 'family_income', 'operator' => 'scale_inverse',
             'value' => '10000', 'weight' => 20, 'is_mandatory' => false, 'is_active' => false],

            ['name' => 'المسافة عن السكن الأصلي (حتى 500 كم)', 'field_key' => 'distance_km', 'operator' => 'scale',
             'value' => '500', 'weight' => 15, 'is_mandatory' => false, 'is_active' => false],

            ['name' => 'يتيم', 'field_key' => 'is_orphan', 'operator' => 'filled',
             'value' => null, 'weight' => 20, 'is_mandatory' => false, 'is_active' => false],

            ['name' => 'من ذوي الاحتياجات الخاصة', 'field_key' => 'has_disability', 'operator' => 'filled',
             'value' => null, 'weight' => 20, 'is_mandatory' => false, 'is_active' => false],
        ];

        foreach ($defaults as $row) {
            AcceptanceCriterion::create($row);
        }
    }
}
