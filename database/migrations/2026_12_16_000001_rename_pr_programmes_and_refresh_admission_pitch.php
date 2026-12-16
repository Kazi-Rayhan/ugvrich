<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Renames the admission group to "Admission PR Program" and PR Partnership to
 * "UGV RICH Consultancy PR Program", and gives the admission group a pitch
 * that speaks for every institution RICH vouches for rather than naming two.
 * Only fields still holding the old wording change.
 */
return new class extends Migration
{
    private const TEXT = [
        'admission-ambassador' => [
            'title' => ['Admission Ambassador Programme', 'Admission PR Program'],
            'title_bn' => ['অ্যাডমিশন অ্যাম্বাসেডর প্রোগ্রাম', 'অ্যাডমিশন PR প্রোগ্রাম'],
            'short_title' => ['Admission Ambassador', 'Admission PR'],
            'short_title_bn' => ['অ্যাডমিশন অ্যাম্বাসেডর', 'অ্যাডমিশন PR'],
            'summary' => [
                'Know a family choosing where to study? Recommend University of Global Village or Kingston International School, and earn on every admission you bring.',
                'Know someone looking for the right place to study? Connect them with educational institutions verified and trusted by UGV RICH, and earn for every successful admission you bring.',
            ],
            'summary_bn' => [
                'পরিচিত কেউ কি পড়ার জায়গা খুঁজছেন? ইউনিভার্সিটি অব গ্লোবাল ভিলেজ বা Kingston International School-এর খোঁজ দিন, আর আপনার মাধ্যমে হওয়া প্রতিটি ভর্তিতে আয় করুন।',
                'পরিচিত কেউ কি পড়াশোনার জন্য ভালো প্রতিষ্ঠান খুঁজছেন? UGV RICH কর্তৃক যাচাইকৃত ও বিশ্বস্ত শিক্ষা প্রতিষ্ঠানের তথ্য পৌঁছে দিন এবং আপনার মাধ্যমে হওয়া প্রতিটি ভর্তিতে আয় করুন।',
            ],
        ],
        'partnership' => [
            'title' => ['PR Partnership Programme', 'UGV RICH Consultancy PR Program'],
            'title_bn' => ['PR পার্টনারশিপ প্রোগ্রাম', 'UGV RICH কনসালটেন্সি PR প্রোগ্রাম'],
            'short_title' => ['PR Partnership', 'Consultancy PR'],
            'short_title_bn' => ['PR পার্টনারশিপ', 'কনসালটেন্সি PR'],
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
