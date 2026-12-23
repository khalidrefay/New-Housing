<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // يُخطر الطالب بتغييرات الحالة التي تحدث هنا (إرسال الطلب، تأكيد الدفع الإلكتروني).
        // تغييرات الإدارة يُخطر بها تطبيق الإدارة بنفس الطريقة.
        \App\Models\Application::observe(\App\Observers\ApplicationObserver::class);
    }
}
