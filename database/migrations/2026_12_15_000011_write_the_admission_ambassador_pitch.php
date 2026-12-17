<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Earn with us text is written to bring people in: it says who to refer
 * (a student ready for university, a family with a young child, an
 * organisation needing expert help) and what each place offers, in place of
 * the proposal's administrative wording. Only fields still holding the old
 * wording change.
 */
return new class extends Migration
{
    private const TEXT = [
        'admission-ambassador' => [
            'summary' => [
                'Register prospective students on the portal before they apply, and earn points for every confirmed admission at UGV or Kingston.',
                'Know a family choosing where to study? Recommend University of Global Village or Kingston International School, and earn on every admission you bring.',
            ],
            'summary_bn' => [
                'ভর্তির আগে সম্ভাব্য শিক্ষার্থীর লিড পোর্টালে নিবন্ধন করুন এবং UGV বা Kingston-এ প্রতিটি চূড়ান্ত ভর্তিতে পয়েন্ট অর্জন করুন।',
                'পরিচিত কেউ কি পড়ার জায়গা খুঁজছেন? ইউনিভার্সিটি অব গ্লোবাল ভিলেজ বা Kingston International School-এর খোঁজ দিন, আর আপনার মাধ্যমে হওয়া প্রতিটি ভর্তিতে আয় করুন।',
            ],
            'description' => [
                "A fully digital, results-based programme to grow new student admissions. Students, teachers, staff and well-wishers become Promotional Representatives (UGV-RICH PR) for UGV and Kingston International School: they register prospective students on the portal before they apply, and earn points for every admission that is confirmed.\n\nEverything happens on the portal, from lead registration to commission payment, so the process stays paperless, transparent and accountable. Commission is paid only for successful admissions.",
                "Every year, families around you decide where their children will study. As a UGV-RICH PR (Promotional Representative), you point them to the right place, from a child’s first classroom at Kingston International School to a degree at University of Global Village, and you earn on every admission you bring.\n\nIt all runs on the portal. Register a student from your phone, follow each lead on your dashboard, and receive your earnings in bKash or Nagad. No paperwork, and every step on record.",
            ],
            'description_bn' => [
                "নতুন শিক্ষার্থী ভর্তি বাড়ানোর লক্ষ্যে একটি সম্পূর্ণ ডিজিটাল, পোর্টালভিত্তিক ও ফলনির্ভর কর্মসূচি। শিক্ষার্থী, শিক্ষক-কর্মচারী ও শুভানুধ্যায়ীরা UGV ও Kingston International School-এর প্রচারদূত (UGV-RICH PR) হিসেবে ভর্তির আগেই সম্ভাব্য শিক্ষার্থীর লিড পোর্টালে নিবন্ধন করেন এবং প্রতিটি চূড়ান্ত ভর্তিতে পয়েন্ট অর্জন করেন।\n\nলিড নিবন্ধন থেকে কমিশন পরিশোধ পর্যন্ত পুরো প্রক্রিয়া পোর্টালে সম্পন্ন হয়, তাই ব্যবস্থাটি কাগজবিহীন, স্বচ্ছ ও জবাবদিহিমূলক। কমিশন কেবল সফল ভর্তির ভিত্তিতে দেওয়া হয়।",
                "প্রতি বছর আপনার চারপাশের অনেক পরিবার ঠিক করে, সন্তান কোথায় পড়বে। UGV-RICH PR (প্রমোশনাল রিপ্রেজেন্টেটিভ) হিসেবে আপনি তাদের সঠিক জায়গার খোঁজ দেবেন: শিশুর প্রথম শ্রেণিকক্ষ Kingston International School থেকে ইউনিভার্সিটি অব গ্লোবাল ভিলেজের ডিগ্রি পর্যন্ত। আপনার মাধ্যমে হওয়া প্রতিটি ভর্তিতেই আপনার আয়।\n\nসবকিছু চলে পোর্টালে। মোবাইল থেকেই শিক্ষার্থীর লিড নিবন্ধন করুন, ড্যাশবোর্ডে প্রতিটি লিডের অগ্রগতি দেখুন, আর আয়ের টাকা নিন বিকাশ বা নগদে। কোনো কাগজপত্র নেই, প্রতিটি ধাপের রেকর্ড থাকে।",
            ],
        ],
        'ambassador' => [
            'summary' => [
                'Introduce prospective students to UGV and earn points for each confirmed admission.',
                'For students finishing college: point them to the undergraduate and master’s programmes at University of Global Village, Barishal.',
            ],
            'summary_bn' => [
                'সম্ভাব্য শিক্ষার্থীদের লিড UGV-তে পাঠান এবং প্রতিটি চূড়ান্ত ভর্তিতে পয়েন্ট অর্জন করুন।',
                'কলেজ পাস শিক্ষার্থীদের বরিশালের ইউনিভার্সিটি অব গ্লোবাল ভিলেজের স্নাতক ও মাস্টার্স প্রোগ্রামের খোঁজ দিন।',
            ],
        ],
        'partnership' => [
            'summary' => [
                'Introduce consultancy and service work to RICH and earn on paid projects.',
                'Know an organisation that needs consultancy or research support? Connect them with RICH and earn a share of every project they pay for.',
            ],
            'summary_bn' => [
                'RICH-এ পরামর্শ ও সেবামূলক কাজের লিড পাঠান এবং পরিশোধিত প্রকল্পে ইনসেনটিভ অর্জন করুন।',
                'পরিচিত কোনো প্রতিষ্ঠানের কি পরামর্শ বা গবেষণা সহায়তা দরকার? RICH-এর সঙ্গে তাদের যুক্ত করুন, আর প্রতিটি পরিশোধিত প্রকল্পের একটি অংশ আয় করুন।',
            ],
        ],
        'kingston-ambassador' => [
            'summary' => [
                'Introduce prospective students to Kingston and earn points for each confirmed admission.',
                'For parents of young children: Kingston International School, a trilingual Play to Class 5 school on C&B Road, Barisal, now admitting for 2027.',
            ],
            'summary_bn' => [
                'সম্ভাব্য শিক্ষার্থীদের লিড Kingston-এ পাঠান এবং প্রতিটি চূড়ান্ত ভর্তিতে পয়েন্ট অর্জন করুন।',
                'ছোট শিশুর অভিভাবকদের জন্য: বরিশালের সিঅ্যান্ডবি রোডে প্লে থেকে পঞ্চম শ্রেণির ত্রিভাষিক স্কুল Kingston International School, ২০২৭ সালের ভর্তি চলছে।',
            ],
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
