<?php

/*
 | UGVOS admission integration.
 |
 | RICH asks UGVOS, in the background, for the admissions that carry its open
 | leads' phone numbers, and matches them. Nothing is ever written to UGVOS.
 */

return [
    'base_url' => rtrim((string) env('UGVOS_API_BASE_URL', ''), '/'),
    'token' => env('UGVOS_API_TOKEN'),
    'timeout' => (int) env('UGVOS_API_TIMEOUT', 15),

    'sync' => [
        // Turns the scheduled run on. "Sync now" works whenever the URL and token are set.
        'enabled' => (bool) env('UGVOS_SYNC_ENABLED', false),
        // Minutes between runs, 1 to 59.
        'interval' => max(1, min(59, (int) env('UGVOS_SYNC_INTERVAL', 15))),
        // Phone numbers in one request, 1 to 100 (UGVOS refuses more).
        'phones_per_request' => max(1, min(100, (int) env('UGVOS_SYNC_PHONES', 100))),
        // An admission may come weeks after the lead: an open lead is looked up again for this many days.
        'lead_days' => max(1, (int) env('UGVOS_SYNC_LEAD_DAYS', 180)),
    ],

    // The programmes whose leads are UGVOS applicants (other universities are not in UGVOS).
    'programmes' => ['ambassador'],

    'matching' => [
        // How alike two names must be, in percent, to count as "near". Near names only suggest a match.
        'near_name_percent' => 85,

        // The lead form has no father's name of its own: it is read from a programme
        // question with one of these labels (PR programmes > UGV > Lead form).
        'father_name_labels' => ["father's name", 'father name', 'fathers name', 'পিতার নাম', 'বাবার নাম'],

        /*
         | The first rule a lead satisfies decides its confidence. A field left out
         | does not matter to the rule. Only "high" is linked without a person, and the
         | phone and full name must then be exact whatever is written here.
         |
         | phone    exact, different, missing
         | name     exact, near, different, missing
         | father   exact, near, different, missing
         | program  same, different, missing
         */
        'rules' => [
            'identity' => ['confidence' => 'high', 'phone' => ['exact'], 'name' => ['exact'], 'father' => ['exact']],
            'phone_and_name' => ['confidence' => 'medium', 'phone' => ['exact'], 'name' => ['exact', 'near']],
            'phone_only' => ['confidence' => 'low', 'phone' => ['exact']],
            'name_and_father' => ['confidence' => 'low', 'name' => ['exact'], 'father' => ['exact'], 'program' => ['same']],
            'name_and_program' => ['confidence' => 'low', 'name' => ['exact'], 'father' => ['missing'], 'program' => ['same']],
        ],
    ],

    // When a linked lead moves to "Admission confirmed", the step the Admission Office takes by
    // hand under Admission matching. RICH still verifies the lead before any reward is added.
    'eligibility' => [
        'application_status' => ['approved'],
        'payment_status' => ['paid'],
        'first_installment' => true,
    ],
];
