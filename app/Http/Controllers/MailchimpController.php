<?php

namespace App\Http\Controllers;

use App\Jobs\SyncContactToGoogleSheet;
use App\Services\MailchimpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class MailchimpController extends Controller
{
    /**
     * Show basic welcome page
     */
    public function index()
    {
        return view('welcome');
    }

    /**
     * Subscribe a contact to Mailchimp and Google Sheets (via form)
     */
    public function subscribe(Request $request, MailchimpService $mailchimp)
    {
        // Validate form input
        $validated = $request->validate([
            'email'       => 'required|email',
            'first_name'  => 'required|string|max:100',
            'last_name'   => 'required|string|max:100',
            'signup_date' => 'required|date|before_or_equal:today',
            'tags'        => 'nullable|string',
        ]);

        $email  = strtolower(trim($validated['email']));
        $signup = Carbon::parse($validated['signup_date']);

        // Upsert member in Mailchimp
        $resp = Http::withBasicAuth('anystring', config('mailchimp.key'))
            ->put($mailchimp->memberUrl($email), [
                'email_address'    => $email,
                'status_if_new'    => 'subscribed',
                'merge_fields'     => [
                    'FNAME'  => $validated['first_name'],
                    'LNAME'  => $validated['last_name'],
                    'SIGNUP' => $signup->format('Y-m-d'),
                ],
                'timestamp_signup' => $signup->toIso8601String(),
                'ip_signup'        => $request->ip(),
            ]);

        if ($resp->failed()) {
            Log::warning('Mailchimp member upsert failed', [
                'status' => $resp->status(),
                'body'   => $resp->body(),
            ]);
            return back()->with('error', 'Failed to subscribe: ' . ($resp->json('detail') ?? 'Unknown error'));
        }

        // Add tags if provided
        $tagsString = trim((string) ($validated['tags'] ?? ''));
        if ($tagsString !== '') {
            $tags = collect(explode(',', $tagsString))
                ->map(fn($t) => trim($t))
                ->filter()
                ->unique()
                ->values()
                ->all();

            Http::withBasicAuth('anystring', config('mailchimp.key'))
                ->post($mailchimp->memberUrl($email) . '/tags', [
                    'tags' => collect($tags)->map(fn($t) => [
                        'name' => $t,
                        'status' => 'active',
                    ])->all(),
                ]);
        }

        // Push to Google Sheets in the background
        SyncContactToGoogleSheet::dispatch([
            'email'       => $email,
            'first_name'  => $validated['first_name'],
            'last_name'   => $validated['last_name'],
            'signup_date' => $signup->format('Y-m-d'),
            'tags'        => $tagsString,
        ]);

        return back()->with('success', 'You have been subscribed successfully!');
    }

    /**
     * Handle Mailchimp webhook events (realtime sync to Google Sheets)
     * Secured via token in query or X-Mailchimp-Secret header
     */
    public function handleWebhook(Request $request, MailchimpService $mailchimp)
    {
        $secret = config('mailchimp.webhook_secret');

        // Security check
        if (
            !$secret ||
            ($request->header('X-Mailchimp-Secret') !== $secret &&
             $request->query('token') !== $secret)
        ) {
            abort(403, 'Unauthorized webhook request');
        }

        $type   = $request->input('type'); // e.g., 'subscribe', 'profile'
        $email  = $request->input('data.email');
        $fname  = $request->input('data.merges.FNAME', '');
        $lname  = $request->input('data.merges.LNAME', '');
        $signup = $request->input('data.merges.SIGNUP', '');

        // Get active tags for this contact
        $tags = [];
        if ($email) {
            try {
                $tags = $mailchimp->getActiveTags($email);
            } catch (\Throwable $e) {
                Log::warning('Mailchimp tag fetch failed', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Dispatch sync to Google Sheets
        SyncContactToGoogleSheet::dispatch([
            'email'       => $email,
            'first_name'  => $fname,
            'last_name'   => $lname,
            'signup_date' => $signup ?: now()->format('Y-m-d'),
            'tags'        => implode(',', $tags),
        ]);

        return response()->json(['status' => 'ok']);
    }
}
