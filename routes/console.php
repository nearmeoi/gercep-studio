<?php

use App\Models\RecurringExpense;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('gercep:recurring-bills', function () {
    $this->info(RecurringExpense::generateDueBills().' tagihan rutin dibuat.');
})->purpose('Buat tagihan vendor dari biaya rutin yang segera jatuh tempo');

Schedule::command('gercep:recurring-bills')->dailyAt('06:00');
