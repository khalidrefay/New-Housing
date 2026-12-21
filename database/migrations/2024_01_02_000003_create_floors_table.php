<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('floors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('floor_number');  // 1, 2, 3 ...
            $table->timestamps();
            $table->unique(['building_id', 'floor_number']);
        });
    }
    public function down(): void { Schema::dropIfExists('floors'); }
};
