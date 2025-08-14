<?php
    return [
        'key' => env('MAILCHIMP_API_KEY'),
        'server' => env('MAILCHIMP_SERVER_PREFIX'),
        'list_id' => env('MAILCHIMP_LIST_ID'),
        'webhook_secret' => env('MAILCHIMP_WEBHOOK_SECRET'),
    ];
?>