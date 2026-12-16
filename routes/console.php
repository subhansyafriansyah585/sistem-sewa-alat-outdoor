<?php

use Illuminate\Support\Facades\Schedule;

// Tandai penyewaan yang lewat jatuh tempo setiap hari (butuh cron: php artisan schedule:run).
Schedule::command('rentals:mark-late')->dailyAt('00:05');
