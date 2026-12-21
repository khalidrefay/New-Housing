<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('acceptance_criteria', function (Blueprint $table) {
            $table->id();
            $table->string('name');              // اسم المعيار بالعربي
            $table->string('field_key');         // الحقل في form_data (gpa, level ...)
            $table->string('operator', 20);       // gte, lte, eq, in, not_in, filled, scale, scale_inverse
            $table->string('value')->nullable();  // القيمة (قائمة مفصولة بفاصلة للـ in/not_in، أو الحد الأقصى للـ scale)
            $table->smallInteger('weight')->default(10); // النقاط (يمكن أن تكون سالبة كخصم)
            $table->boolean('is_mandatory')->default(false); // شرط إلزامي: عدم تحققه = رفض
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('acceptance_criteria'); }
};
