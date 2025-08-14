<?php

    return [
        //'credentials' => env('GOOGLE_APPLICATION_CREDENTIALS'),
        'credentials' => storage_path(env('GOOGLE_APPLICATION_CREDENTIALS')),
        'spreadsheet_id' => env('GOOGLE_SHEETS_SPREADSHEET_ID'),
        'tab_name' => env('GOOGLE_SHEETS_TAB_NAME', 'Contacts'),
    ];

?>
