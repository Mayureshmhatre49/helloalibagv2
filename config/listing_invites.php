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

    // Send the invite automatically (listings:send-invites, every 10 minutes) to
    // every approved, unclaimed, team-added listing that has a business email
    // and hasn't been invited. The daily limit keeps a big batch out of spam.
    'auto_send'   => (bool) env('LISTINGS_AUTO_INVITE', true),
    'daily_limit' => (int) env('LISTINGS_INVITE_DAILY_LIMIT', 40),

    'imap' => [
        'host'     => env('LISTINGS_IMAP_HOST', 'imap.hostinger.com'),
        'port'     => (int) env('LISTINGS_IMAP_PORT', 993),
        'username' => env('MAIL_LISTINGS_USERNAME', env('LISTINGS_MAIL_ADDRESS', 'listings@helloalibaug.com')),
        'password' => env('MAIL_LISTINGS_PASSWORD'),
        'days'     => (int) env('LISTINGS_IMAP_DAYS', 14), // how far back to look each run
    ],
];
