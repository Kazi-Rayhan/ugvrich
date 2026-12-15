<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The UGV programme kept the short name and summary it had before Kingston
 * joined, so the two universities read alike in menus and lead lists.
 */
return new class extends Migration
{
    private const BEFORE = [
        'short_title' => 'Admission Ambassador',
        'short_title_bn' => 'অ্যাডমিশন অ্যাম্বাসেডর',
        'summary' => 'Introduce prospective students to the University and earn for each completed admission.',
        'summary_bn' => 'সম্ভাব্য শিক্ষার্থীদের লিড বিশ্ববিদ্যালয়ে পাঠান এবং প্রতিটি সম্পন্ন ভর্তির জন্য ইনসেনটিভ অর্জন করুন।',
    ];

    private const AFTER = [
        'short_title' => 'UGV Admission Ambassador',
        'short_title_bn' => 'ইউজিভি অ্যাডমিশন অ্যাম্বাসেডর',
        'summary' => 'Introduce prospective students to UGV and earn points for each confirmed admission.',
        'summary_bn' => 'সম্ভাব্য শিক্ষার্থীদের লিড UGV-তে পাঠান এবং প্রতিটি চূড়ান্ত ভর্তিতে পয়েন্ট অর্জন করুন।',
    ];

    public function up(): void
    {
        $this->swap(self::BEFORE, self::AFTER);
    }

    public function down(): void
    {
        $this->swap(self::AFTER, self::BEFORE);
    }

    /** Changes only the fields still holding the old wording, so edits made in the admin stay. */
    private function swap(array $from, array $to): void
    {
        foreach ($from as $column => $old) {
            DB::table('affiliate_programmes')->where('slug', 'ambassador')->where($column, $old)->update([$column => $to[$column]]);
        }
    }
};
