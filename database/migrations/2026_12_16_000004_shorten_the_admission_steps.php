<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The admission programmes' "How you earn" steps, shortened to a title and a
 * line each ("Title: text") so the page can show them as a visual journey.
 * Only a list still holding the old steps changes.
 */
return new class extends Migration
{
    private const SLUGS = ['admission-ambassador', 'ambassador', 'kingston-ambassador'];

    private const STEPS = [
        'instructions' => [
            [
                'Register the student as a lead on the portal, with their consent, before they come to the admission office',
                'The portal gives the lead a unique ID and turns away a mobile number already registered',
                'When the admission is final, the Admission Office matches it to your lead',
                'RICH verifies the lead within 7 days and the points reach your dashboard',
                'Redeem your points: the money reaches your bKash or Nagad within 7 days',
            ],
            [
                'Register the student: Add them on the portal from your phone, before they apply.',
                'Get a lead ID: Every student gets their own ID, and the first PR to register them gets the credit.',
                'Admission confirmed: Once the student is admitted, the admission office matches it to your lead.',
                'Points added: RICH verifies the admission within 7 days and adds the points to your wallet.',
                'Get paid: Redeem your points and receive the money in bKash or Nagad within 7 days.',
            ],
        ],
        'instructions_bn' => [
            [
                'শিক্ষার্থীর সম্মতি নিয়ে ভর্তি অফিসে আসার আগেই পোর্টালে লিড নিবন্ধন করুন',
                'পোর্টাল লিডকে ইউনিক আইডি দেয় এবং আগে নিবন্ধিত মোবাইল নম্বর গ্রহণ করে না',
                'ভর্তি চূড়ান্ত হলে ভর্তি অফিস আপনার লিডের সঙ্গে তা মিলিয়ে নেয়',
                'RICH ৭ দিনের মধ্যে লিড যাচাই করে, পয়েন্ট আপনার ড্যাশবোর্ডে যুক্ত হয়',
                'পয়েন্ট রিডিম করুন: ৭ দিনের মধ্যে টাকা আপনার বিকাশ বা নগদে পৌঁছায়',
            ],
            [
                'শিক্ষার্থীর লিড দিন: আবেদনের আগেই মোবাইল থেকে পোর্টালে তাঁর লিড নিবন্ধন করুন।',
                'লিড আইডি পান: প্রতিটি শিক্ষার্থী আলাদা আইডি পায়, আর প্রথম নিবন্ধনকারী PR-ই কৃতিত্ব পান।',
                'ভর্তি নিশ্চিত: শিক্ষার্থী ভর্তি হলে ভর্তি অফিস তা আপনার লিডের সঙ্গে মিলিয়ে নেয়।',
                'পয়েন্ট যোগ: RICH ৭ দিনের মধ্যে ভর্তি যাচাই করে আপনার ওয়ালেটে পয়েন্ট যোগ করে।',
                'টাকা পান: পয়েন্ট রিডিম করুন, ৭ দিনের মধ্যে টাকা পৌঁছাবে আপনার বিকাশ বা নগদে।',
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
        foreach (DB::table('affiliate_programmes')->whereIn('slug', self::SLUGS)->get() as $row) {
            foreach (self::STEPS as $column => $versions) {
                if (json_decode((string) $row->{$column}, true) === $versions[$from]) {
                    DB::table('affiliate_programmes')->where('id', $row->id)
                        ->update([$column => json_encode($versions[$to], JSON_UNESCAPED_UNICODE)]);
                }
            }
        }
    }
};
