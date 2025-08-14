<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\LazyCollection;

class MailchimpService
{
    protected string $apiKey;
    protected string $listId;
    protected string $dc; // Data center from API key

    public function __construct()
    {
        $this->apiKey = (string) config('mailchimp.key');
        $this->listId = (string) config('mailchimp.list_id');

        if (!$this->apiKey || !$this->listId) {
            throw new \RuntimeException('Mailchimp configuration is missing.');
        }

        // Extract data center from API key (e.g. "abcd1234-us21" → "us21")
        $this->dc = substr($this->apiKey, strpos($this->apiKey, '-') + 1);
    }

    /**
     * Prepare a base HTTP client for Mailchimp API
     */
    protected function http()
    {
        return Http::withBasicAuth('anystring', $this->apiKey)
            ->asJson()
            ->timeout(20);
    }

    /**
     * Generate the API URL for a specific member
     */
    public function memberUrl(string $emailOrHash): string
    {
        $hash = (strlen($emailOrHash) === 32 && ctype_xdigit($emailOrHash))
            ? $emailOrHash
            : md5(strtolower(trim($emailOrHash)));

        return "https://{$this->dc}.api.mailchimp.com/3.0/lists/{$this->listId}/members/{$hash}";
    }

    /**
     * Get all active tags for a subscriber
     */
    public function getActiveTags(string $email): array
    {
        $resp = $this->http()->get($this->memberUrl($email) . '/tags');
        if (!$resp->ok()) {
            return [];
        }

        return collect($resp->json('tags', []))
            ->where('status', 'active')
            ->pluck('name')
            ->values()
            ->all();
    }

    /**
     * Stream all subscribed members (for large historical syncs)
     */
    public function streamAllMembers(int $pageSize = 1000): LazyCollection
    {
        return LazyCollection::make(function () use ($pageSize) {
            $offset = 0;

            do {
                $resp = $this->http()->get(
                    "https://{$this->dc}.api.mailchimp.com/3.0/lists/{$this->listId}/members",
                    [
                        'count'   => $pageSize,
                        'offset'  => $offset,
                        'fields'  => 'members.email_address,members.merge_fields,members.timestamp_signup,total_items',
                        'status'  => 'subscribed', // Change if you want all statuses
                    ]
                );

                if (!$resp->ok()) {
                    break;
                }

                $data = $resp->json();
                $members = $data['members'] ?? [];
                $total   = (int)($data['total_items'] ?? 0);

                foreach ($members as $member) {
                    yield $member;
                }

                $offset += count($members);

            } while ($offset < $total && !empty($members));
        });
    }
}
