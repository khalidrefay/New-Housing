<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apartment_id')->constrained()->cascadeOnDelete();
            $table->string('room_number');                                 // A, B, 1, 2 ...
            $table->enum('type', ['single', 'double'])->default('double');// فردي / مزدوج
            $table->enum('status', ['available','partial','full','maintenance','inactive'])
                  ->default('available');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('rooms'); }
};
