<?php

/*
 | Earn with us settings.
 |
 | The programmes themselves live in the affiliate_programmes table
 | (App\Models\AffiliateProgramme); the six launch programmes are seeded from
 | database/seeders/data/affiliate_programmes.php.
 */

return [
    /*
     | Withdrawal limits, in poisha (BDT x 100).
     |
     | minimum_minor      the smallest withdrawal.
     | mobile_max_minor   up to this amount goes to mobile banking (bKash,
     |                    Nagad, Rocket); anything larger goes to a bank account.
     */
    'withdrawal' => [
        'minimum_minor' => (int) env('AFFILIATE_WITHDRAWAL_MINIMUM_MINOR', 10000),
        'mobile_max_minor' => (int) env('AFFILIATE_WITHDRAWAL_MOBILE_MAX_MINOR', 1000000),
    ],
];
