<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Admission PR Program's own text (who can join, and about) speaks for
 * every institution RICH vouches for and names none: each institution is
 * named only on its own card and page. Only fields still holding the old
 * wording change.
 */
return new class extends Migration
{
    private const PORTAL = 'It all runs on the portal. Register a student from your phone, follow each lead on your dashboard, and receive your earnings in bKash or Nagad. No paperwork, and every step on record.';

    private const PORTAL_BN = 'সবকিছু চলে পোর্টালে। মোবাইল থেকেই শিক্ষার্থীর লিড নিবন্ধন করুন, ড্যাশবোর্ডে প্রতিটি লিডের অগ্রগতি দেখুন, আর আয়ের টাকা নিন বিকাশ বা নগদে। কোনো কাগজপত্র নেই, প্রতিটি ধাপের রেকর্ড থাকে।';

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
        $text = [
            'eligibility' => [
                'At UGV, regular students and all teachers, lab instructors and staff; at Kingston International School, all teachers and staff, and parents and guardians. Anyone working on admissions is excluded. Anyone else aged 18 or over may also join. There is no limit on the number of PRs.',
                'Students, teachers and staff of the institutions in this programme, and the parents and guardians of their students. Anyone working on admissions is excluded. Anyone else aged 18 or over may also join. There is no limit on the number of PRs.',
            ],
            'eligibility_bn' => [
                'UGV-এর নিয়মিত শিক্ষার্থী এবং সকল শিক্ষক, ল্যাব ইন্সট্রাক্টর ও কর্মচারী; Kingston International School-এর সকল শিক্ষক ও কর্মচারী এবং অভিভাবক। ভর্তি কার্যক্রমে নিযুক্ত কর্মকর্তা-কর্মচারী এর বাইরে থাকবেন। এ ছাড়া ১৮ বছর বা তার বেশি বয়সী যে কোনো ব্যক্তি যোগ দিতে পারবেন। PR-এর কোনো নির্দিষ্ট সংখ্যা নেই।',
                'এই প্রোগ্রামের প্রতিষ্ঠানগুলোর শিক্ষার্থী, শিক্ষক ও কর্মচারী এবং তাদের শিক্ষার্থীদের অভিভাবক। ভর্তি কার্যক্রমে নিযুক্ত কর্মকর্তা-কর্মচারী এর বাইরে থাকবেন। এ ছাড়া ১৮ বছর বা তার বেশি বয়সী যে কোনো ব্যক্তি যোগ দিতে পারবেন। PR-এর কোনো নির্দিষ্ট সংখ্যা নেই।',
            ],
            'description' => [
                "Every year, families around you decide where their children will study. As a UGV-RICH PR (Promotional Representative), you point them to the right place, from a child’s first classroom at Kingston International School to a degree at University of Global Village, and you earn on every admission you bring.\n\n".self::PORTAL,
                "Every year, families around you decide where their children will study. As a UGV-RICH PR (Promotional Representative), you point them to the right place, from a child’s first classroom to a university degree, at institutions UGV RICH has verified and trusts, and you earn on every admission you bring.\n\n".self::PORTAL,
            ],
            'description_bn' => [
                "প্রতি বছর আপনার চারপাশের অনেক পরিবার ঠিক করে, সন্তান কোথায় পড়বে। UGV-RICH PR (প্রমোশনাল রিপ্রেজেন্টেটিভ) হিসেবে আপনি তাদের সঠিক জায়গার খোঁজ দেবেন: শিশুর প্রথম শ্রেণিকক্ষ Kingston International School থেকে ইউনিভার্সিটি অব গ্লোবাল ভিলেজের ডিগ্রি পর্যন্ত। আপনার মাধ্যমে হওয়া প্রতিটি ভর্তিতেই আপনার আয়।\n\n".self::PORTAL_BN,
                "প্রতি বছর আপনার চারপাশের অনেক পরিবার ঠিক করে, সন্তান কোথায় পড়বে। UGV-RICH PR (প্রমোশনাল রিপ্রেজেন্টেটিভ) হিসেবে আপনি তাদের সঠিক জায়গার খোঁজ দেবেন: শিশুর প্রথম শ্রেণিকক্ষ থেকে বিশ্ববিদ্যালয়ের ডিগ্রি পর্যন্ত, UGV RICH কর্তৃক যাচাইকৃত ও বিশ্বস্ত প্রতিষ্ঠানে। আপনার মাধ্যমে হওয়া প্রতিটি ভর্তিতেই আপনার আয়।\n\n".self::PORTAL_BN,
            ],
        ];

        foreach ($text as $column => $versions) {
            DB::table('affiliate_programmes')->where('slug', 'admission-ambassador')->where($column, $versions[$from])
                ->update([$column => $versions[$to]]);
        }
    }
};
