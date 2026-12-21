<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('bed_number');              // 1 أو 2
            $table->foreignId('user_id')->nullable()               // الطالب المُسكَن
                  ->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['room_id', 'bed_number']);
        });
    }
    public function down(): void { Schema::dropIfExists('beds'); }
};
