<?php

namespace App\Services;

use Google\Client;
use Google\Service\Sheets;

class GoogleSheetService
{
    protected Sheets $service;
    protected string $spreadsheetId;
    protected string $tabName;

    public function __construct()
    {
        // Setup Google API client
        $client = new Client();
        $client->setApplicationName('Mailchimp Google Sheet Sync');
        $client->setScopes([Sheets::SPREADSHEETS]);

        $credentialsPath = config('google.credentials');
        if (!file_exists($credentialsPath)) {
            throw new \Exception("Missing Google credentials file at: {$credentialsPath}");
        }
        $client->setAuthConfig($credentialsPath);

        // Initialize Sheets API
        $this->service = new Sheets($client);
        $this->spreadsheetId = (string) config('google.spreadsheet_id');
        $this->tabName       = (string) config('google.tab_name');

        if (!$this->spreadsheetId || !$this->tabName) {
            throw new \Exception("Google Sheets Spreadsheet ID or Tab Name is not set in config.");
        }

        $this->ensureHeaderRow();
    }

    /**
     * Add header row if sheet is empty (A1:E1)
     */
    protected function ensureHeaderRow(): void
    {
        $range = "{$this->tabName}!A1:E1";
        $data  = $this->service->spreadsheets_values->get($this->spreadsheetId, $range);

        if (!$data->getValues()) {
            $headers = [['Email', 'First Name', 'Last Name', 'Signup Date', 'Tags']];
            $body = new Sheets\ValueRange(['values' => $headers]);
            $this->service->spreadsheets_values->update(
                $this->spreadsheetId,
                $range,
                $body,
                ['valueInputOption' => 'RAW']
            );
        }
    }

    /**
     * Append a contact to the sheet
     */
    public function appendContact(array $contact): void
    {
        $email = strtolower(trim($contact['email'] ?? ''));
        if (!$email) {
            throw new \Exception("Email is required.");
        }

        // Avoid duplicates
        if ($this->isDuplicate($email)) {
            return;
        }

        $row = [
            $email,
            $contact['first_name'] ?? '',
            $contact['last_name'] ?? '',
            $contact['signup_date'] ?? '',
            $contact['tags'] ?? '',
        ];

        $body = new Sheets\ValueRange(['values' => [$row]]);
        $this->service->spreadsheets_values->append(
            $this->spreadsheetId,
            "{$this->tabName}!A:E",
            $body,
            [
                'valueInputOption' => 'USER_ENTERED',
                'insertDataOption' => 'INSERT_ROWS',
            ]
        );
    }

    /**
     * Check if an email already exists in column A (ignores header)
     */
    public function isDuplicate(string $email): bool
    {
        $range  = "{$this->tabName}!A2:A";
        $result = $this->service->spreadsheets_values->get($this->spreadsheetId, $range);
        $emails = array_column($result->getValues() ?? [], 0);

        return in_array(strtolower(trim($email)), array_map('strtolower', array_map('trim', $emails)));
    }
}
