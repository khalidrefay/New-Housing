<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // null في users = سوبر أدمن (كل الفروع). null في acceptance_criteria = معيار عام لكل الفروع.
        foreach (['users', 'buildings', 'applications', 'acceptance_criteria'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->index('branch_id');
            });
        }
    }

    public function down(): void
    {
        foreach (['users', 'buildings', 'applications', 'acceptance_criteria'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropConstrainedForeignId('branch_id');
            });
        }
        Schema::dropIfExists('branches');
    }
};
