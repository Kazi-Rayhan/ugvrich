<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Admission Ambassador rules from the approved proposal (sections 3, 4,
 * 6 and 8): points by level of study, a lead window, one lead per mobile
 * number, and the programme's text.
 *
 * Programmes gain a point value and reward tiers; a lead keeps the level it
 * was sent for and the points that level was worth then, a reference shown
 * to the partner, and its mobile number reduced to digits for matching.
 */
return new class extends Migration
{
    private const UNIVERSITIES = ['ambassador', 'kingston-ambassador'];

    public function up(): void
    {
        Schema::table('affiliate_programmes', function (Blueprint $table) {
            $table->unsignedInteger('point_value_minor')->nullable()->after('reward_minor');
            $table->json('reward_tiers')->nullable()->after('point_value_minor');
            $table->date('starts_on')->nullable()->after('reward_tiers');
            $table->date('ends_on')->nullable()->after('starts_on');
        });

        Schema::table('affiliate_leads', function (Blueprint $table) {
            $table->string('reference', 20)->nullable()->unique()->after('id');
            $table->string('phone_key', 20)->nullable()->after('phone');
            $table->string('level', 30)->nullable()->after('interest');
            $table->unsignedInteger('points')->nullable()->after('level');
            $table->index(['programme', 'phone_key']);
        });

        DB::table('affiliate_leads')->orderBy('id')->each(function (object $lead) {
            DB::table('affiliate_leads')->where('id', $lead->id)->update([
                'reference' => 'LD-'.date('ymd', strtotime($lead->created_at)).'-'.str_pad((string) $lead->id, 4, '0', STR_PAD_LEFT),
                'phone_key' => $this->phoneKey($lead->phone),
            ]);
        });

        $now = now();
        $programmes = DB::table('affiliate_programmes');
        $content = $this->content();

        (clone $programmes)->whereIn('slug', self::UNIVERSITIES)->update([
            'point_value_minor' => 1000,
            'reward_tiers' => json_encode([
                ['key' => 'undergraduate', 'label' => 'Undergraduate', 'label_bn' => 'স্নাতক', 'points' => 100],
                ['key' => 'masters', 'label' => 'Master’s', 'label_bn' => 'মাস্টার্স', 'points' => 50],
            ], JSON_UNESCAPED_UNICODE),
            'reward_minor' => null,
            'starts_on' => '2026-12-21',
            'ends_on' => '2027-03-31',
            'asks_course' => true,
            'updated_at' => $now,
        ] + $content);

        (clone $programmes)->where('slug', 'admission-ambassador')->update([
            'starts_on' => '2026-12-21',
            'ends_on' => '2027-03-31',
            'description' => 'A fully digital, results-based programme to grow new student admissions. Students, teachers, staff and well-wishers become the university’s Promotional Representatives (UGV-RICH PR): they register prospective students on the portal before they apply, and earn points for every admission that is confirmed.'
                ."\n\n".'Everything happens on the portal, from lead registration to commission payment, so the process stays paperless, transparent and accountable. Commission is paid only for successful admissions.',
            'description_bn' => 'নতুন শিক্ষার্থী ভর্তি বাড়ানোর লক্ষ্যে একটি সম্পূর্ণ ডিজিটাল, পোর্টালভিত্তিক ও ফলনির্ভর কর্মসূচি। শিক্ষার্থী, শিক্ষক-কর্মচারী ও শুভানুধ্যায়ীরা বিশ্ববিদ্যালয়ের প্রচারদূত (UGV-RICH PR) হিসেবে ভর্তির আগেই সম্ভাব্য শিক্ষার্থীর লিড পোর্টালে নিবন্ধন করেন এবং প্রতিটি চূড়ান্ত ভর্তিতে পয়েন্ট অর্জন করেন।'
                ."\n\n".'লিড নিবন্ধন থেকে কমিশন পরিশোধ পর্যন্ত পুরো প্রক্রিয়া পোর্টালে সম্পন্ন হয়, তাই ব্যবস্থাটি কাগজবিহীন, স্বচ্ছ ও জবাবদিহিমূলক। কমিশন কেবল সফল ভর্তির ভিত্তিতে দেওয়া হয়।',
            'updated_at' => $now,
        ] + $content);

        // The lead form of section 6.2, in place of the launch form's "Expected date".
        foreach ((clone $programmes)->whereIn('slug', self::UNIVERSITIES)->pluck('id') as $id) {
            $fields = DB::table('affiliate_programme_fields')->where('programme_id', $id);
            if ((clone $fields)->where('label', '!=', 'Expected date')->exists()) {
                continue;
            }
            (clone $fields)->delete();
            foreach ([['Previous institution', 'পূর্ববর্তী শিক্ষাপ্রতিষ্ঠান', 'School or college the student last attended', 'শিক্ষার্থী সর্বশেষ যে স্কুল বা কলেজে পড়েছেন'], ['Area', 'এলাকা', 'Upazila or district', 'উপজেলা বা জেলা']] as $i => [$label, $labelBn, $help, $helpBn]) {
                DB::table('affiliate_programme_fields')->insert([
                    'programme_id' => $id, 'type' => 'text', 'label' => $label, 'label_bn' => $labelBn,
                    'help' => $help, 'help_bn' => $helpBn, 'is_required' => true, 'position' => $i + 1,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('affiliate_leads', function (Blueprint $table) {
            $table->dropIndex(['programme', 'phone_key']);
            $table->dropUnique(['reference']);
            $table->dropColumn(['reference', 'phone_key', 'level', 'points']);
        });

        Schema::table('affiliate_programmes', function (Blueprint $table) {
            $table->dropColumn(['point_value_minor', 'reward_tiers', 'starts_on', 'ends_on']);
        });
    }

    /** The last eleven digits, Bangla digits read as Latin: 01711-000000, +8801711000000 and ০১৭১১০০০০০০ all match. */
    private function phoneKey(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', strtr((string) $phone, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']));

        return $digits === '' ? null : substr($digits, -11);
    }

    /** @return array<string, string> the proposal's text, as stored in the programme columns */
    private function content(): array
    {
        return [
            'instructions' => json_encode([
                'Register the student as a lead on the portal, with their consent, before they come to the admission office',
                'The portal gives the lead a unique ID and turns away a mobile number already registered',
                'When the admission is final, the Admission Office matches it to your lead',
                'RICH verifies the lead within 7 days and the points reach your dashboard',
                'Redeem your points: the money reaches your bKash or Nagad within 7 days',
            ], JSON_UNESCAPED_UNICODE),
            'instructions_bn' => json_encode([
                'শিক্ষার্থীর সম্মতি নিয়ে ভর্তি অফিসে আসার আগেই পোর্টালে লিড নিবন্ধন করুন',
                'পোর্টাল লিডকে ইউনিক আইডি দেয় এবং আগে নিবন্ধিত মোবাইল নম্বর গ্রহণ করে না',
                'ভর্তি চূড়ান্ত হলে ভর্তি অফিস আপনার লিডের সঙ্গে তা মিলিয়ে নেয়',
                'RICH ৭ দিনের মধ্যে লিড যাচাই করে, পয়েন্ট আপনার ড্যাশবোর্ডে যুক্ত হয়',
                'পয়েন্ট রিডিম করুন: ৭ দিনের মধ্যে টাকা আপনার বিকাশ বা নগদে পৌঁছায়',
            ], JSON_UNESCAPED_UNICODE),
            'incentive' => json_encode([
                'Undergraduate admission: 100 points (৳1,000). Master’s admission: 50 points (৳500). One point is worth ৳10',
                'The lead must be on the portal before the admission; claims made at the admission office are not accepted',
                'The admission must be final: the admission fee and the first instalment paid',
                'If two PRs claim one student, the first valid lead registered counts; a mobile number is accepted only once',
                'No points for your own admission',
                'An admission cancelled or withdrawn within 30 days earns no points; anything already paid is set against later earnings',
                'Only admissions finalised by 31 March 2027 count',
            ], JSON_UNESCAPED_UNICODE),
            'incentive_bn' => json_encode([
                'স্নাতক ভর্তি: ১০০ পয়েন্ট (১,০০০ টাকা)। মাস্টার্স ভর্তি: ৫০ পয়েন্ট (৫০০ টাকা)। প্রতি পয়েন্টের মূল্য ১০ টাকা',
                'ভর্তির আগেই পোর্টালে লিড নিবন্ধন করতে হবে; ভর্তি অফিসে এসে আলাদা দাবি গ্রহণযোগ্য নয়',
                'ভর্তি চূড়ান্ত হতে হবে, অর্থাৎ ভর্তি ফি ও প্রথম কিস্তি পরিশোধিত',
                'একই শিক্ষার্থীর জন্য একাধিক PR দাবি করলে প্রথম লিপিবদ্ধ বৈধ লিড গণ্য হবে; একই মোবাইল নম্বর দ্বিতীয়বার গ্রহণ করা হবে না',
                'নিজের ভর্তির জন্য পয়েন্ট পাবেন না',
                'ভর্তির ৩০ দিনের মধ্যে বাতিল বা প্রত্যাহার হলে পয়েন্ট প্রযোজ্য হবে না; পরিশোধিত কমিশন পরবর্তী প্রাপ্য থেকে সমন্বয় করা হবে',
                '৩১ মার্চ ২০২৭-এর মধ্যে চূড়ান্ত হওয়া ভর্তিই গণ্য হবে',
            ], JSON_UNESCAPED_UNICODE),
            'eligibility' => 'Regular students of the university; all teachers, lab instructors and staff, except those working on admissions; and anyone outside the university aged 18 or over. There is no limit on the number of PRs.',
            'eligibility_bn' => 'ভর্তি কার্যক্রমে নিযুক্ত কর্মকর্তা-কর্মচারী ব্যতীত বিশ্ববিদ্যালয়ের নিয়মিত শিক্ষার্থী; সকল শিক্ষক, ল্যাব ইন্সট্রাক্টর ও কর্মচারী; এবং বিশ্ববিদ্যালয়ের বাইরের যে কোনো ব্যক্তি, যাঁর বয়স ১৮ বছর বা তার বেশি। PR-এর কোনো নির্দিষ্ট সংখ্যা নেই।',
            'conduct' => 'Never take money from a student or guardian: every fee is paid through the university’s approved channels. Give no false, misleading or exaggerated information about fees, scholarships, waivers, jobs or recognition. Use only university-approved material, and never run down another institution. Collect a lead’s details only with their consent, and use them only for admission. Staff PRs may not use their position or authority to influence anyone, or let the work get in the way of their duties. Fake leads, falsified information or misuse of the portal end the PR-ship and forfeit unpaid commission. This is a voluntary incentive programme and creates no right to a job.',
            'conduct_bn' => 'PR কোনো অবস্থাতেই শিক্ষার্থী বা অভিভাবকের কাছ থেকে অর্থ গ্রহণ করবেন না; সকল ফি বিশ্ববিদ্যালয়ের অনুমোদিত পদ্ধতিতে পরিশোধ করতে হবে। ফি, বৃত্তি, ছাড়, চাকরির নিশ্চয়তা বা স্বীকৃতি সম্পর্কে অসত্য, বিভ্রান্তিকর বা অতিরঞ্জিত তথ্য দেওয়া যাবে না। কেবল বিশ্ববিদ্যালয়-অনুমোদিত প্রচারসামগ্রী ব্যবহার করুন; অন্য প্রতিষ্ঠানের বিরুদ্ধে অশোভন প্রচারণা নিষিদ্ধ। লিডের তথ্য সংশ্লিষ্ট ব্যক্তির সম্মতিতে সংগ্রহ করুন এবং শুধু ভর্তি-সংক্রান্ত কাজে ব্যবহার করুন। শিক্ষক-কর্মচারী PR পদমর্যাদা বা দাপ্তরিক ক্ষমতা ব্যবহার করে কারও ওপর প্রভাব খাটাবেন না এবং দাপ্তরিক দায়িত্বে ব্যাঘাত ঘটাবেন না। ভুয়া লিড, তথ্য জালিয়াতি বা পোর্টালের অপব্যবহার প্রমাণিত হলে PR-শিপ বাতিল ও অপ্রদত্ত কমিশন বাজেয়াপ্ত হবে। এটি একটি স্বেচ্ছাভিত্তিক প্রণোদনা কর্মসূচি; এর মাধ্যমে কোনো চাকরির অধিকার সৃষ্টি হয় না।',
        ];
    }
};
