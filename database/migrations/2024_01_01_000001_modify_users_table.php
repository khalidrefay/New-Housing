<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // الجنس — مهم لمطابقة الطالب مع المبنى
            $table->enum('gender', ['male', 'female'])->after('email');

            // رقم الهاتف
            $table->string('phone', 11)->nullable()->after('gender');

            // هل الحساب مفعّل؟ الأدمن يقدر يعطّل أي حساب
            $table->boolean('is_active')->default(true)->after('phone');

            // آخر دخول — مفيد في التقارير
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['gender', 'phone', 'is_active', 'last_login_at']);
        });
    }
};
