<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MailchimpController;
use App\Jobs\SyncContactToGoogleSheet;
use Illuminate\Support\Facades\Log;

Route::get('/', [MailchimpController::class, 'index']);
Route::post('subscribe', [MailchimpController::class, 'subscribe']);
Route::post('/webhooks/mailchimp', [MailchimpController::class, 'handleWebhook']);

Route::get('/test-job', function () {
    try {
        SyncContactToGoogleSheet::dispatch([
            'email'       => 'test12@example.com',
            'first_name'  => 'Test2',
            'last_name'   => 'User1',
            'signup_date' => now()->toDateString(),
            'tags'        => 'test,hello', // comma-separated string
        ]);

        Log::info('Test job dispatched successfully.');
        return "Job dispatched! Check queue worker logs.";
    } catch (\Exception $e) {
        Log::error('Error dispatching test job: ' . $e->getMessage());
        return "Error: " . $e->getMessage();
    }
});