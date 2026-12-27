<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('leads:check-sla')->hourly();
Schedule::command('crm:run-automations')->hourly();
Schedule::command('crm:run-marketing')->hourly();

Artisan::command('email-center:dispatch-due', function (\App\Services\EmailCenterEventService $service) {
    $this->info('Queued '.$service->dispatchDue().' due dispatches.');
})->purpose('Queue due Email Center messages');
Schedule::command('email-center:dispatch-due')->everyMinute()->withoutOverlapping();

Artisan::command('email-center:scan-due', function (\App\Services\EmailCenterEventService $service) {
    $service->scanDue();
})->purpose('Evaluate explicitly activated Email Center reminder rules');
Schedule::command('email-center:scan-due')->everyFiveMinutes()->withoutOverlapping();
