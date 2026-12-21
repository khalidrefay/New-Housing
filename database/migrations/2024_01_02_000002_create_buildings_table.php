<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->string('name');                                       // اسم العمارة
            $table->enum('gender', ['male', 'female']);                   // للذكور أم الإناث
            $table->unsignedTinyInteger('floors_count')->default(1);
            $table->text('notes')->nullable();
            $table->foreignId('supervisor_id')->nullable()
                  ->constrained('users')->nullOnDelete();                 // المشرف المُسند
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('buildings'); }
};
