<?php

/*
| "Claim your listing" emails sent from, and replies read from, the
| listings@ mailbox. Sending stays off until the mailbox password is set
| (or LISTINGS_MAILER is set explicitly, e.g. "log" for local testing).
*/

return [
    'address' => env('LISTINGS_MAIL_ADDRESS', 'listings@helloalibaug.com'),
    'name'    => env('LISTINGS_MAIL_NAME', 'Hello Alibaug Listings'),

    'mailer'  => env('LISTINGS_MAILER', env('MAIL_LISTINGS_PASSWORD') ? 'listings' : null),

    'imap' => [
        'host'     => env('LISTINGS_IMAP_HOST', 'imap.hostinger.com'),
        'port'     => (int) env('LISTINGS_IMAP_PORT', 993),
        'username' => env('MAIL_LISTINGS_USERNAME', env('LISTINGS_MAIL_ADDRESS', 'listings@helloalibaug.com')),
        'password' => env('MAIL_LISTINGS_PASSWORD'),
        'days'     => (int) env('LISTINGS_IMAP_DAYS', 14), // how far back to look each run
    ],
];
