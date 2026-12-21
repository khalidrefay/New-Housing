<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('form_fields', function (Blueprint $table) {
            $table->id();
            $table->string('label');                   // اسم الحقل بالعربي (للعرض)
            $table->string('name')->unique();           // المفتاح في JSON (english)
            $table->enum('type', ['text','number','email','tel','textarea','select','file','date','checkbox']);
            $table->json('options')->nullable();       // للقوائم المنسدلة
            $table->boolean('is_required')->default(false);
            $table->boolean('is_protected')->default(false); // لا يُحذف (رقم قومي، رقم قيد)
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('form_fields'); }
};
