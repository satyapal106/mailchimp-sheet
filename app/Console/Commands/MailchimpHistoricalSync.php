<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\MailchimpService;
use App\Jobs\SyncContactToGoogleSheet;
use Carbon\Carbon;

class MailchimpHistoricalSync extends Command
{
    protected $signature = 'mailchimp:sync-historical 
        {--status=subscribed : Filter by status (subscribed, unsubscribed, cleaned, pending, transactional, any)}';

    protected $description = 'Backfill all existing Mailchimp contacts into Google Sheets (includes tags, newest first, skips duplicates)';

    public function handle(MailchimpService $mailchimp): int
    {
        $status = $this->option('status');
        $count = 0;

        $this->info('Fetching members from Mailchimp...');

        // Fetch and reverse order so newest contacts sync first
        $members = collect($mailchimp->streamAllMembers(1000))
            ->values()
            ->reverse();

        foreach ($members as $member) {
            $email = strtolower(trim((string)($member['email_address'] ?? '')));
            if (!$email) {
                continue;
            }

            $firstName   = (string)($member['merge_fields']['FNAME'] ?? '');
            $lastName    = (string)($member['merge_fields']['LNAME'] ?? '');
            $signupDate  = (string)($member['merge_fields']['SIGNUP'] ?? '');

            // If no signup date in merge fields, use Mailchimp's timestamp
            if (!$signupDate && !empty($member['timestamp_signup'])) {
                try {
                    $signupDate = Carbon::parse($member['timestamp_signup'])->format('Y-m-d');
                } catch (\Throwable $e) {
                    $signupDate = now()->format('Y-m-d');
                }
            }

            // Get active tags for this member
            try {
                $tags = $mailchimp->getActiveTags($email);
            } catch (\Throwable $e) {
                $tags = []; // Continue without tags if API call fails
            }

            // Dispatch job to sync contact into Google Sheet
            SyncContactToGoogleSheet::dispatch([
                'email'       => $email,
                'first_name'  => $firstName,
                'last_name'   => $lastName,
                'signup_date' => $signupDate ?: now()->format('Y-m-d'),
                'tags'        => implode(',', $tags),
            ]);

            $count++;

            if ($count % 1000 === 0) {
                $this->info("Queued {$count} contacts so far...");
            }
        }

        $this->info("✅ Finished. Queued {$count} contacts for Google Sheets sync. (Duplicates are skipped automatically.)");

        return self::SUCCESS;
    }
}
