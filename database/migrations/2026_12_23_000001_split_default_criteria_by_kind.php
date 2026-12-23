<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * الطالب الجديد ليس له GPA بل نسبة الثانوية العامة:
 *  - معيار GPA الافتراضي يصبح للقدامى فقط
 *  - إضافة معيار نسبة الثانوية للجدد + حقلها في نموذج التقديم
 * (تعديل بيانات فقط، ولا يلمس معايير أضافها الأدمن بنفسه)
 */
return new class extends Migration {
    public function up(): void
    {
        $now = now();

        if (DB::table('acceptance_criteria')->exists()) {
            DB::table('acceptance_criteria')
                ->where('field_key', 'gpa')->where('name', 'المعدل التراكمي (من 4)')->where('applies_to', 'all')
                ->update(['applies_to' => 'old']);

            if (!DB::table('acceptance_criteria')->where('field_key', 'high_school_percent')->exists()) {
                DB::table('acceptance_criteria')->insert([
                    'name' => 'نسبة الثانوية العامة (من 100)', 'field_key' => 'high_school_percent', 'operator' => 'scale',
                    'value' => '100', 'weight' => 40, 'is_mandatory' => false, 'is_active' => true,
                    'applies_to' => 'new', 'branch_id' => null, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        if (DB::table('form_fields')->exists() && !DB::table('form_fields')->where('name', 'high_school_percent')->exists()) {
            DB::table('form_fields')->insert([
                'label' => 'نسبة الثانوية العامة (%) — للطلاب الجدد', 'name' => 'high_school_percent', 'type' => 'number',
                'options' => null, 'is_required' => false, 'is_protected' => false, 'is_active' => true,
                'sort_order' => (int) DB::table('form_fields')->max('sort_order') + 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('acceptance_criteria')->where('field_key', 'high_school_percent')->where('applies_to', 'new')->delete();
        DB::table('acceptance_criteria')->where('field_key', 'gpa')->where('name', 'المعدل التراكمي (من 4)')->update(['applies_to' => 'all']);
        DB::table('form_fields')->where('name', 'high_school_percent')->delete();
    }
};
