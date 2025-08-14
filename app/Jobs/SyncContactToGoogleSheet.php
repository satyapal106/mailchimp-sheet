<?php

namespace App\Jobs;

use App\Services\GoogleSheetService;
use App\Services\MailchimpService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncContactToGoogleSheet implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public array $contact;

    // Retry settings
    public int $tries   = 5;
    public array $backoff = [10, 30, 60, 120, 300]; // in seconds

    public function __construct(array $contact)
    {
        $this->contact = $contact;
    }

    /**
     * Main job logic - fetch tags if missing and push to Google Sheet
     */
    public function handle(GoogleSheetService $sheetService, MailchimpService $mailchimp)
    {
        // If tags are missing, fetch them from Mailchimp
        if (empty($this->contact['tags'])) {
            $tags = $mailchimp->getActiveTags($this->contact['email']);
            $this->contact['tags'] = implode(',', $tags);
        }

        // Push contact data to Google Sheet
        $sheetService->appendContact([
            'email'       => strtolower(trim($this->contact['email'] ?? '')),
            'first_name'  => $this->contact['first_name']  ?? '',
            'last_name'   => $this->contact['last_name']   ?? '',
            'signup_date' => $this->contact['signup_date'] ?? '',
            'tags'        => $this->contact['tags']        ?? '',
        ]);
    }
}
