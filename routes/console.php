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

// Copy attachments uploaded before S3 (local disk) to the attachment disk and update their rows.
//   php artisan attachments:move --dry-run      (only list what would move)
//   php artisan attachments:move --delete       (also delete the local copy after a successful copy)
Artisan::command('attachments:move {--to=} {--delete} {--dry-run}', function () {
    $target = $this->option('to') ?: \App\Models\TrackingAttachment::uploadDisk();
    [$moved, $missing, $failed] = \App\Models\TrackingAttachment::moveToDisk(
        $target, (bool) $this->option('delete'), (bool) $this->option('dry-run'), fn ($line) => $this->line($line)
    );
    $this->info(($this->option('dry-run') ? 'Would move' : 'Moved') . " {$moved} file(s) to {$target}. Missing: {$missing}. Failed: {$failed}.");
})->purpose('Move tracking attachments to the attachment disk (S3)');

// (Re)install the database functions kept in database/sql (save_tracking, update_tracking,
// generate_trc_number, tracking_access). migrate:fresh drops save_tracking / update_tracking
// (they return the trackings row type), so DatabaseSeeder runs this first.
// Renew the access cache (memberships, roles, permissions, pickers) after changing those in SQL
Artisan::command('access:flush', function () {
    \App\Support\AccessCache::flush();
    $this->info('Access cache renewed.');
})->purpose('Renew the cached memberships / permissions / pickers (after direct SQL changes)');

Artisan::command('tracking:install-sql', function () {
    foreach (\App\Support\DatabaseFunctions::FILES as $file) {
        \App\Support\DatabaseFunctions::install($file);
        $this->line("installed {$file}");
    }
    $this->info('Database functions installed.');
})->purpose('Install the tracking database functions from database/sql');

// Check the attachment disk (S3): shows the settings in use (no secrets) and tries a small
// write / read / link / delete, printing the real AWS error when something fails.
Artisan::command('attachments:check', function () {
    $name = \App\Models\TrackingAttachment::uploadDisk();
    $cfg = config("filesystems.disks.{$name}", []);
    $this->line("disk: {$name} (driver " . ($cfg['driver'] ?? '?') . ')');
    if (($cfg['driver'] ?? null) === 's3') {
        $this->line('bucket: ' . ($cfg['bucket'] ?: '(empty)') . ', region: ' . ($cfg['region'] ?: '(empty)')
            . ', endpoint: ' . (($cfg['endpoint'] ?? null) ?: 'AWS default'));
        $this->line('credentials: ' . (! empty($cfg['key']) && ! empty($cfg['secret'])
            ? 'access key from .env'
            : (! empty($cfg['profile']) ? "profile \"{$cfg['profile']}\"" : 'machine default (env vars, ~/.aws default profile or IAM role)')));
    }
    foreach (\App\Models\TrackingAttachment::checkDisk() as $step => $r) {
        if ($r === 'ok') {
            $this->info("{$step}: ok");
            continue;
        }
        $this->error("{$step}: FAILED");
        foreach ($r as $k => $v) {
            $this->line("  {$k}: {$v}");
        }
    }
})->purpose('Check that attachments can be stored on the attachment disk (S3)');
