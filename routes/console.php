<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('bookings:expire-pending')->everyThirtyMinutes();
Schedule::command('schedules:generate --days=7')->dailyAt('00:10');
