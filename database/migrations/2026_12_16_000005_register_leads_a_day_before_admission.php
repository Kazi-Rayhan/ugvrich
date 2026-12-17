<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * UGV and Kingston: a lead counts only if it was on the portal at least one
 * day before the admission. The condition and the first step say so. Only a
 * line still holding the old wording changes.
 */
return new class extends Migration
{
    private const SLUGS = ['admission-ambassador', 'ambassador', 'kingston-ambassador'];

    private const LINES = [
        'incentive' => [
            'The lead must be on the portal before the admission; claims made at the admission office are not accepted',
            'The lead must be on the portal at least 1 day before the admission; a lead registered on the admission day, or claimed at the admission office, is not accepted',
        ],
        'incentive_bn' => [
            'ভর্তির আগেই পোর্টালে লিড নিবন্ধন করতে হবে; ভর্তি অফিসে এসে আলাদা দাবি গ্রহণযোগ্য নয়',
            'ভর্তির অন্তত ১ দিন আগে পোর্টালে লিড নিবন্ধন করতে হবে; ভর্তির দিনে নিবন্ধিত লিড বা ভর্তি অফিসে এসে আলাদা দাবি গ্রহণযোগ্য নয়',
        ],
        'instructions' => [
            'Register the student: Add them on the portal from your phone, before they apply.',
            'Register the student: Add them on the portal from your phone, at least a day before they are admitted.',
        ],
        'instructions_bn' => [
            'শিক্ষার্থীর লিড দিন: আবেদনের আগেই মোবাইল থেকে পোর্টালে তাঁর লিড নিবন্ধন করুন।',
            'শিক্ষার্থীর লিড দিন: ভর্তির অন্তত ১ দিন আগে মোবাইল থেকে পোর্টালে তাঁর লিড নিবন্ধন করুন।',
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
        foreach (DB::table('affiliate_programmes')->whereIn('slug', self::SLUGS)->get() as $row) {
            $changes = [];
            foreach (self::LINES as $column => $versions) {
                $lines = json_decode((string) $row->{$column}, true);
                if (! is_array($lines) || ($i = array_search($versions[$from], $lines, true)) === false) {
                    continue;
                }
                $lines[$i] = $versions[$to];
                $changes[$column] = json_encode($lines, JSON_UNESCAPED_UNICODE);
            }
            if ($changes) {
                DB::table('affiliate_programmes')->where('id', $row->id)->update($changes);
            }
        }
    }
};
