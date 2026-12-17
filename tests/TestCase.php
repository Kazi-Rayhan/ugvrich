<?php

namespace Tests;

use App\Models\Affiliate;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Fills in a PR's sign-up details (proposal 6.1), so they may join programmes and send leads. */
    protected function withPrDetails(Affiliate $affiliate, array $details = []): Affiliate
    {
        static $wallet = 1700000000;

        $affiliate->update($details + [
            'phone' => $affiliate->phone ?? '01'.(++$wallet),
            'participant_type' => Affiliate::STUDENT,
            'identity_number' => 'STU-'.$affiliate->id,
            'date_of_birth' => '2000-05-01',
            'address' => 'Barishal Sadar, Barishal',
            'payout_method' => 'bkash',
            'payout_number' => '01'.(++$wallet),
            'agreed_at' => now(),
        ]);

        return $affiliate;
    }
}
