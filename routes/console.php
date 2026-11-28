<?php

use App\Features\Appointments\Jobs\GenerateUpcomingAppointmentRemindersJob;
use App\Features\Appointments\Jobs\UpdatePendingAppointmentsAttendanceJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job((new GenerateUpcomingAppointmentRemindersJob('24h'))->onQueue('notifications'))
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::job((new GenerateUpcomingAppointmentRemindersJob('same_day'))->onQueue('notifications'))
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::job((new UpdatePendingAppointmentsAttendanceJob)->onQueue('appointments'))
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer();
