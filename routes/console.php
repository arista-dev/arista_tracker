<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Turn tracking changes that weren't notified yet (e.g. made by an integration calling
// save_tracking() directly) into in-app notifications. Run by hand, or schedule it later.
Artisan::command('notifications:process {--limit=500}', function () {
    $count = \App\Models\NotificationOutbox::processPending(null, (int) $this->option('limit'));
    $this->info("Processed {$count} tracking change(s).");
})->purpose('Create in-app notifications for unprocessed tracking changes');

// Keep access_logs small: delete rows older than N days (default 90). Run by hand, or schedule it later.
Artisan::command('access-logs:prune {--days=90}', function () {
    $count = \App\Models\AccessLog::prune(max(1, (int) $this->option('days')));
    $this->info("Deleted {$count} access log row(s).");
})->purpose('Delete old access log rows');
