<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('housing_seasons', function (Blueprint $table) {
            $table->id();
            $table->string('name');           // مثال: "2024/2025"
            $table->year('year');
            $table->decimal('fee_amount', 10, 2)->default(0);
            $table->date('apply_start')->nullable();
            $table->date('apply_end')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('housing_seasons'); }
};
