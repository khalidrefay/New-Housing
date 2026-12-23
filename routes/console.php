<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// أول كل شهر: تقرير الشهر الماضي لكل مشرف
Schedule::command('reports:send-monthly')->monthlyOn(1, '06:00');
// يومياً: تذكير من تنتهي مهلة دفعه خلال 24 ساعة
Schedule::command('payments:remind')->dailyAt('09:00');
