<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            // new | old — يكتبه مشروع الطالب عند التقديم (أو يُصحَّح يدوياً من الأدمن)
            $table->string('applicant_type', 10)->nullable()->index();
            // auto = قرار المحرك (يُعاد تقييمه) | manual = قرار الأدمن (لا يغيّره المحرك)
            $table->string('decision_source', 10)->default('auto');
            // آخر موعد للدفع بعد القبول
            $table->timestamp('payment_due_at')->nullable();
        });

        Schema::table('acceptance_criteria', function (Blueprint $table) {
            $table->string('applies_to', 10)->default('all'); // all | new | old
        });

        Schema::create('admission_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('name');
            $table->json('settings');   // نسب الجدد/القدامى، أساس الترتيب، الحد الأدنى...
            $table->json('summary');    // أعداد المقبول/الانتظار/المرفوض لكل فئة
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_rounds');
        Schema::table('acceptance_criteria', fn (Blueprint $t) => $t->dropColumn('applies_to'));
        Schema::table('applications', fn (Blueprint $t) => $t->dropColumn(['applicant_type', 'decision_source', 'payment_due_at']));
    }
};
