<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The UGV and Kingston programmes take the group's new name: "UGV Admission
 * PR Program" and "Kingston Admission PR Program". Only fields still holding
 * the old wording change.
 */
return new class extends Migration
{
    private const TEXT = [
        'ambassador' => [
            'title' => ['UGV Admission Ambassador Programme', 'UGV Admission PR Program'],
            'title_bn' => ['ইউজিভি অ্যাডমিশন অ্যাম্বাসেডর প্রোগ্রাম', 'ইউজিভি অ্যাডমিশন PR প্রোগ্রাম'],
            'short_title' => ['UGV Admission Ambassador', 'UGV Admission PR'],
            'short_title_bn' => ['ইউজিভি অ্যাডমিশন অ্যাম্বাসেডর', 'ইউজিভি অ্যাডমিশন PR'],
        ],
        'kingston-ambassador' => [
            'title' => ['Kingston Admission Ambassador Programme', 'Kingston Admission PR Program'],
            'title_bn' => ['Kingston অ্যাডমিশন অ্যাম্বাসেডর প্রোগ্রাম', 'Kingston অ্যাডমিশন PR প্রোগ্রাম'],
            'short_title' => ['Kingston Admission Ambassador', 'Kingston Admission PR'],
            'short_title_bn' => ['Kingston অ্যাডমিশন অ্যাম্বাসেডর', 'Kingston অ্যাডমিশন PR'],
        ],
    ];

    public function up(): void
    {
        $this->swap(0, 1);
    }

    public function down(): void
    {
        $this->swap(1, 0);
    }

    private function swap(int $from, int $to): void
    {
        foreach (self::TEXT as $slug => $columns) {
            foreach ($columns as $column => $versions) {
                DB::table('affiliate_programmes')->where('slug', $slug)->where($column, $versions[$from])
                    ->update([$column => $versions[$to]]);
            }
        }
    }
};
