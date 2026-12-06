<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'geoapify' => [
        'key' => env('GEOAPIFY_API_KEY'),
    ],

    'turnstile' => [
        'key' => env('TURNSTILE_SITE_KEY'),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret' => env('TURNSTILE_SECRET_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', 'http://localhost:8000/auth/google/callback'),
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('FACEBOOK_REDIRECT_URI', 'http://localhost:8000/auth/facebook/callback'),
    ],

    // Google Analytics 4. Empty = no tag, no cookie banner.
    'ga4' => [
        'measurement_id' => env('GA4_MEASUREMENT_ID'),
    ],

    // Google Analytics and Search Console numbers on the admin Analytics page (read-only).
    // GOOGLE_SERVICE_ACCOUNT_JSON is the absolute path to the key file, kept OUTSIDE public_html.
    'google_data' => [
        'credentials' => env('GOOGLE_SERVICE_ACCOUNT_JSON'),
        'ga4_property_id' => env('GA4_PROPERTY_ID'),
        'search_console_site' => env('SEARCH_CONSOLE_SITE'),
        'timezone' => 'Asia/Kolkata',
        'cache_minutes' => 60,
    ],

    // Claude API (runtime features only). The key lives in the server's .env.
    // Leave ANTHROPIC_API_KEY empty to switch every AI feature off.
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-haiku-5-5'),
        // USD per million tokens, used only to keep the daily spend guard honest.
        'price_input_per_mtok' => (float) env('ANTHROPIC_PRICE_INPUT', 0.10),
        'price_output_per_mtok' => (float) env('ANTHROPIC_PRICE_OUTPUT', 0.50),
        // Hard stop for the whole site per day, across all AI features.
        'daily_budget_usd' => (float) env('AI_DAILY_BUDGET_USD', 0.50),
        'listing_writer' => [
            'enabled' => (bool) env('AI_LISTING_WRITER', true),
            'per_user_daily' => (int) env('AI_LISTING_WRITER_PER_USER_DAILY', 10),
        ],
        // "Ask AI" chat for visitors, on every page. AI_SITE_ASSISTANT=false hides it.
        // It has its own daily cap inside the site-wide one, so a busy day of
        // chats can't use up the budget the listing writer needs.
        'site_assistant' => [
            'enabled' => (bool) env('AI_SITE_ASSISTANT', true),
            'daily_budget_usd' => (float) env('AI_SITE_ASSISTANT_DAILY_USD', 0.30),
            'per_visitor_daily' => (int) env('AI_SITE_ASSISTANT_PER_VISITOR_DAILY', 40),
            // Keep chats (anonymous, personal details blanked) to improve the site.
            'store_chats' => (bool) env('AI_SITE_ASSISTANT_STORE_CHATS', true),
            'keep_chats_days' => (int) env('AI_SITE_ASSISTANT_KEEP_DAYS', 180),
        ],
    ],

];
