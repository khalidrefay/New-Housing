<?php
namespace Database\Seeders;

use App\Models\FormField;
use Illuminate\Database\Seeder;

class FormFieldsSeeder extends Seeder
{
    public function run(): void
    {
        // [المفتاح, الاسم, النوع, إجباري, محمي, خيارات]
        $fields = [
            ['national_id',      'الرقم القومي',                 'text',     true,  true,  null],
            ['student_code',     'رقم القيد الجامعي',            'text',     true,  true,  null],
            ['college',          'الكلية',                       'text',     true,  false, null],
            ['level',            'المستوى الدراسي',              'number',   true,  false, null],
            ['gpa',              'المعدل التراكمي (GPA) — للقدامى', 'number', false, false, null],
            ['high_school_percent', 'نسبة الثانوية العامة (%) — للجدد', 'number', false, false, null],
            ['governorate',      'المحافظة',                     'select',   true,  false, config('housing.governorates')],
            ['distance_km',      'المسافة عن السكن الأصلي (كم)', 'number',   false, false, null],
            ['family_income',    'الدخل الشهري للأسرة',          'number',   false, false, null],
            ['chronic_diseases', 'أمراض مزمنة (إن وُجدت)',       'textarea', false, false, null],
            ['is_orphan',        'يتيم',                         'checkbox', false, false, null],
            ['has_disability',   'من ذوي الاحتياجات الخاصة',     'checkbox', false, false, null],
        ];

        foreach ($fields as $i => [$name, $label, $type, $required, $protected, $options]) {
            FormField::firstOrCreate(['name' => $name], [
                'label' => $label, 'type' => $type, 'is_required' => $required, 'is_protected' => $protected,
                'options' => $options, 'is_active' => true, 'sort_order' => $i + 1,
            ]);
        }
    }
}
