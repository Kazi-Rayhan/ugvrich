<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Earn with us now runs two programmes: PR Partnership, and Admission
 * Ambassador, which groups one programme per university (UGV and Kingston).
 * Partners join and send leads to a university's programme; the group is
 * only its page and its card. The four sample programmes are closed, not
 * deleted, so they can be reopened from the admin.
 */
return new class extends Migration
{
    private const GROUP = 'admission-ambassador';

    private const UGV = 'ambassador';

    private const KINGSTON = 'kingston-ambassador';

    private const SAMPLES = ['corporate-training', 'research-collaboration', 'startup-scout', 'internship-placement'];

    public function up(): void
    {
        Schema::table('affiliate_programmes', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('owner_id')
                ->constrained('affiliate_programmes')->nullOnDelete();
        });

        $now = now();
        $programmes = DB::table('affiliate_programmes');

        if (! (clone $programmes)->where('slug', self::GROUP)->exists()) {
            (clone $programmes)->insert([
                'slug' => self::GROUP,
                'category' => 'education',
                'status' => 'live',
                'position' => 2,
                'thumbnail' => 'media/affiliate/ambassador.svg',
                'title' => 'Admission Ambassador Programme',
                'title_bn' => 'অ্যাডমিশন অ্যাম্বাসেডর প্রোগ্রাম',
                'short_title' => 'Admission Ambassador',
                'short_title_bn' => 'অ্যাডমিশন অ্যাম্বাসেডর',
                'summary' => 'Register prospective students on the portal before they apply, and earn points for every confirmed admission at UGV or Kingston.',
                'summary_bn' => 'ভর্তির আগে সম্ভাব্য শিক্ষার্থীর লিড পোর্টালে নিবন্ধন করুন এবং UGV বা Kingston-এ প্রতিটি চূড়ান্ত ভর্তিতে পয়েন্ট অর্জন করুন।',
                'asks_course' => true,
                'is_sample' => false,
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        $groupId = (clone $programmes)->where('slug', self::GROUP)->value('id');

        (clone $programmes)->where('slug', 'partnership')->update(['position' => 1]);
        (clone $programmes)->where('slug', self::UGV)->update(['parent_id' => $groupId, 'position' => 1, 'updated_at' => $now]);

        // Kingston starts as a copy of the UGV programme, lead form included.
        $ugv = (clone $programmes)->where('slug', self::UGV)->first();
        if ($ugv && ! (clone $programmes)->where('slug', self::KINGSTON)->exists()) {
            $kingston = collect((array) $ugv)->except('id')->merge([
                'slug' => self::KINGSTON,
                'parent_id' => $groupId,
                'status' => 'live',
                'position' => 2,
                'title' => 'Kingston Admission Ambassador Programme',
                'title_bn' => 'Kingston অ্যাডমিশন অ্যাম্বাসেডর প্রোগ্রাম',
                'short_title' => 'Kingston Admission Ambassador',
                'short_title_bn' => 'Kingston অ্যাডমিশন অ্যাম্বাসেডর',
                'summary' => 'Introduce prospective students to Kingston and earn points for each confirmed admission.',
                'summary_bn' => 'সম্ভাব্য শিক্ষার্থীদের লিড Kingston-এ পাঠান এবং প্রতিটি চূড়ান্ত ভর্তিতে পয়েন্ট অর্জন করুন।',
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();
            $kingstonId = (clone $programmes)->insertGetId($kingston);

            DB::table('affiliate_programme_fields')->where('programme_id', $ugv->id)->orderBy('id')->get()
                ->each(fn (object $field) => DB::table('affiliate_programme_fields')->insert(
                    collect((array) $field)->except('id')->merge(['programme_id' => $kingstonId, 'created_at' => $now, 'updated_at' => $now])->all(),
                ));
        }

        (clone $programmes)->whereIn('slug', self::SAMPLES)->where('status', 'live')->update(['status' => 'closed', 'updated_at' => $now]);
    }

    public function down(): void
    {
        $programmes = DB::table('affiliate_programmes');

        (clone $programmes)->whereIn('slug', self::SAMPLES)->where('status', 'closed')->update(['status' => 'live']);

        $kingston = (clone $programmes)->where('slug', self::KINGSTON)->first();
        if ($kingston && ! DB::table('affiliate_leads')->where('programme', self::KINGSTON)->exists()
            && ! DB::table('affiliate_enrolments')->where('programme', self::KINGSTON)->exists()) {
            DB::table('affiliate_programme_fields')->where('programme_id', $kingston->id)->delete();
            (clone $programmes)->where('id', $kingston->id)->delete();
        }

        (clone $programmes)->update(['parent_id' => null]);
        (clone $programmes)->where('slug', self::GROUP)->delete();

        Schema::table('affiliate_programmes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
