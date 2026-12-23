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
            ['college',          'الكلية',                       'select',   true,  false, config('housing.colleges')],
            ['level',            'المستوى الدراسي',              'select',   true,  false, ['1', '2', '3', '4', '5']],
            ['gpa',              'المعدل التراكمي (GPA)',        'number',   false, false, null],
            ['governorate',      'المحافظة',                     'select',   true,  false, config('housing.governorates')],
            ['phone',            'رقم الهاتف',                   'tel',      true,  false, null],
            ['chronic_diseases', 'أمراض مزمنة (إن وُجدت)',       'textarea', false, false, null],
        ];

        foreach ($fields as $i => [$name, $label, $type, $required, $protected, $options]) {
            FormField::firstOrCreate(['name' => $name], [
                'label' => $label, 'type' => $type, 'is_required' => $required, 'is_protected' => $protected,
                'options' => $options, 'is_active' => true, 'sort_order' => $i + 1,
            ]);
        }
    }
}
