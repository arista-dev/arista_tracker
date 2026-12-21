<?php

return [

    /*
    | Local development shortcut: run as one user without logging in.
    | Only used when APP_ENV=local and nobody is logged in. Leave it EMPTY to use
    | the real login page (otherwise you are "logged in" again right after logout).
    | Example in .env:  DEV_LOGIN_USERNAME=PSTITD01
    */
    'dev_login_username' => env('DEV_LOGIN_USERNAME'),

    /*
    | Tracking attachments.
    |   disk         a disk from config/filesystems.php; new uploads go here (default: s3)
    |   prefix       optional folder in front of every path, e.g. "dev" so a shared bucket
    |                keeps environments apart (dev/trackings/...)
    |   url_minutes  how long an S3 download link stays valid
    | Each tracking_attachments row stores its own disk, so files uploaded earlier to another
    | disk keep working (see: php artisan attachments:move).
    */
    'attachments' => [
        'disk' => env('ATTACHMENT_DISK', 's3'),
        'prefix' => trim((string) env('ATTACHMENT_PREFIX', ''), '/'),
        'url_minutes' => (int) env('ATTACHMENT_URL_MINUTES', 5),
    ],

];
