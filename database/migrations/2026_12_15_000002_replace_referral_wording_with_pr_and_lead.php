<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Earn with us talks about PR and leads, never "referrals". The launch
 * programmes' wording is updated phrase by phrase, and only where the old
 * phrase is still there, so text anyone has since rewritten is left alone.
 */
return new class extends Migration
{
    public const PHRASES = [
        // English
        'Corporate Training Referral Programme' => 'Corporate Training PR Programme',
        'Research Collaboration Referral' => 'Research Collaboration PR Programme',
        'Refer consultancy and service work to RICH' => 'Introduce consultancy and service work to RICH',
        'The first recorded referral is the one recognised' => 'The first recorded lead is the one recognised',
        'Internal Referral Associates' => 'Internal PR Associates',
        'Refer prospective students to the University' => 'Introduce prospective students to the University',
        'checks it is a new referral' => 'checks it is a new lead',
        'Refer organisations that need staff training' => 'Introduce organisations that need staff training',
        'in return for a referral' => 'in return for a lead',
        'and refer them to the RICH incubation programme' => 'and introduce them to the RICH incubation programme',
        'Refer the founder with a summary of the idea' => 'Introduce the founder with a summary of the idea',
        // Bangla
        'কর্পোরেট ট্রেনিং রেফারেল প্রোগ্রাম' => 'কর্পোরেট ট্রেনিং PR প্রোগ্রাম',
        'রিসার্চ কোলাবরেশন রেফারেল' => 'রিসার্চ কোলাবরেশন PR প্রোগ্রাম',
        'পরামর্শ ও সেবামূলক কাজ রেফার করুন' => 'পরামর্শ ও সেবামূলক কাজের লিড পাঠান',
        'প্রথম নথিভুক্ত রেফারেলই স্বীকৃত হবে' => 'প্রথম নথিভুক্ত লিডই স্বীকৃত হবে',
        'ইন্টারনাল রেফারেল অ্যাসোসিয়েট' => 'ইন্টারনাল PR অ্যাসোসিয়েট',
        'সম্ভাব্য শিক্ষার্থীদের বিশ্ববিদ্যালয়ে রেফার করুন' => 'সম্ভাব্য শিক্ষার্থীদের লিড বিশ্ববিদ্যালয়ে পাঠান',
        'এটি নতুন রেফারেল কি না' => 'এটি নতুন লিড কি না',
        'এমন প্রতিষ্ঠান রেফার করুন' => 'এমন প্রতিষ্ঠানের লিড পাঠান',
        'রেফারেলের বিনিময়ে' => 'লিডের বিনিময়ে',
        'ইনকিউবেশন প্রোগ্রামে রেফার করুন' => 'ইনকিউবেশন প্রোগ্রামে পরিচয় করিয়ে দিন',
        'উদ্যোক্তাকে রেফার করুন' => 'উদ্যোক্তার লিড পাঠান',
        'রেফার করা স্টার্টআপে' => 'আপনার পাঠানো স্টার্টআপে',
    ];

    private const TEXT = [
        'title', 'title_bn', 'short_title', 'short_title_bn', 'summary', 'summary_bn',
        'description', 'description_bn', 'eligibility', 'eligibility_bn', 'conduct', 'conduct_bn',
    ];

    private const LISTS = ['instructions', 'instructions_bn', 'incentive', 'incentive_bn'];

    public function up(): void
    {
        $this->rewrite(self::PHRASES);
    }

    public function down(): void
    {
        $this->rewrite(array_flip(self::PHRASES));
    }

    /** @param  array<string, string>  $phrases */
    private function rewrite(array $phrases): void
    {
        $from = array_keys($phrases);
        $to = array_values($phrases);

        DB::table('affiliate_programmes')->orderBy('id')->each(function (object $row) use ($from, $to) {
            $changes = [];

            foreach (self::TEXT as $column) {
                if (is_string($row->{$column}) && ($new = str_replace($from, $to, $row->{$column})) !== $row->{$column}) {
                    $changes[$column] = $new;
                }
            }

            foreach (self::LISTS as $column) {
                $list = is_string($row->{$column}) ? json_decode($row->{$column}, true) : null;

                if (is_array($list) && ($new = str_replace($from, $to, $list)) !== $list) {
                    $changes[$column] = json_encode($new, JSON_UNESCAPED_UNICODE);
                }
            }

            if ($changes) {
                DB::table('affiliate_programmes')->where('id', $row->id)->update($changes);
            }
        });
    }
};
