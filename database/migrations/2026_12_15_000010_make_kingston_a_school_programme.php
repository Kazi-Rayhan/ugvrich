<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Kingston International School (Barisal) is a school, Play to Class 5, not a
 * university: its programme pays one rate, 80 points for any admission, its
 * text speaks of the school, and its lead form asks for the class rather than
 * a university department. Only wording still as first written is changed,
 * so edits made in the admin stay.
 */
return new class extends Migration
{
    private const KINGSTON = 'kingston-ambassador';

    private const GROUP = 'admission-ambassador';

    /** Phrases replaced inside Kingston's text, before => after. */
    private const KINGSTON_TEXT = [
        'eligibility' => [
            'Regular students of the university; all teachers, lab instructors and staff, except those working on admissions; and anyone outside the university aged 18 or over.' => 'All teachers and staff of Kingston International School, except those working on admissions; parents and guardians; and anyone else aged 18 or over.',
        ],
        'eligibility_bn' => [
            'ভর্তি কার্যক্রমে নিযুক্ত কর্মকর্তা-কর্মচারী ব্যতীত বিশ্ববিদ্যালয়ের নিয়মিত শিক্ষার্থী; সকল শিক্ষক, ল্যাব ইন্সট্রাক্টর ও কর্মচারী; এবং বিশ্ববিদ্যালয়ের বাইরের যে কোনো ব্যক্তি, যাঁর বয়স ১৮ বছর বা তার বেশি।' => 'ভর্তি কার্যক্রমে নিযুক্ত কর্মকর্তা-কর্মচারী ব্যতীত Kingston International School-এর সকল শিক্ষক ও কর্মচারী; অভিভাবক; এবং ১৮ বছর বা তার বেশি বয়সী যে কোনো ব্যক্তি।',
        ],
        'conduct' => [
            'the university’s approved channels' => 'the school’s approved channels',
            'university-approved material' => 'school-approved material',
        ],
        'conduct_bn' => [
            'বিশ্ববিদ্যালয়ের অনুমোদিত পদ্ধতিতে' => 'স্কুলের অনুমোদিত পদ্ধতিতে',
            'বিশ্ববিদ্যালয়-অনুমোদিত' => 'স্কুল-অনুমোদিত',
        ],
    ];

    /** The reward line in Kingston's conditions, before => after. */
    private const KINGSTON_REWARD = [
        'incentive' => [
            'Undergraduate admission: 100 points (৳1,000). Master’s admission: 50 points (৳500). One point is worth ৳10' => 'Each admission, in any class from Play to Class 5: 80 points (৳800). One point is worth ৳10',
        ],
        'incentive_bn' => [
            'স্নাতক ভর্তি: ১০০ পয়েন্ট (১,০০০ টাকা)। মাস্টার্স ভর্তি: ৫০ পয়েন্ট (৫০০ টাকা)। প্রতি পয়েন্টের মূল্য ১০ টাকা' => 'প্লে থেকে পঞ্চম শ্রেণি পর্যন্ত যে কোনো শ্রেণিতে প্রতিটি ভর্তি: ৮০ পয়েন্ট (৮০০ টাকা)। প্রতি পয়েন্টের মূল্য ১০ টাকা',
        ],
    ];

    /** The group's description and eligibility name both, not "the university". */
    private const GROUP_TEXT = [
        'eligibility' => [
            'Regular students of the university; all teachers, lab instructors and staff, except those working on admissions; and anyone outside the university aged 18 or over.' => 'At UGV, regular students and all teachers, lab instructors and staff; at Kingston International School, all teachers and staff, and parents and guardians. Anyone working on admissions is excluded. Anyone else aged 18 or over may also join.',
        ],
        'eligibility_bn' => [
            'ভর্তি কার্যক্রমে নিযুক্ত কর্মকর্তা-কর্মচারী ব্যতীত বিশ্ববিদ্যালয়ের নিয়মিত শিক্ষার্থী; সকল শিক্ষক, ল্যাব ইন্সট্রাক্টর ও কর্মচারী; এবং বিশ্ববিদ্যালয়ের বাইরের যে কোনো ব্যক্তি, যাঁর বয়স ১৮ বছর বা তার বেশি।' => 'UGV-এর নিয়মিত শিক্ষার্থী এবং সকল শিক্ষক, ল্যাব ইন্সট্রাক্টর ও কর্মচারী; Kingston International School-এর সকল শিক্ষক ও কর্মচারী এবং অভিভাবক। ভর্তি কার্যক্রমে নিযুক্ত কর্মকর্তা-কর্মচারী এর বাইরে থাকবেন। এ ছাড়া ১৮ বছর বা তার বেশি বয়সী যে কোনো ব্যক্তি যোগ দিতে পারবেন।',
        ],
        'description' => [
            'become the university’s Promotional Representatives (UGV-RICH PR)' => 'become Promotional Representatives (UGV-RICH PR) for UGV and Kingston International School',
        ],
        'description_bn' => [
            'বিশ্ববিদ্যালয়ের প্রচারদূত (UGV-RICH PR)' => 'UGV ও Kingston International School-এর প্রচারদূত (UGV-RICH PR)',
        ],
    ];

    private const TIERS_BEFORE = [
        ['key' => 'undergraduate', 'label' => 'Undergraduate', 'label_bn' => 'স্নাতক', 'points' => 100],
        ['key' => 'masters', 'label' => 'Master’s', 'label_bn' => 'মাস্টার্স', 'points' => 50],
    ];

    private const TIERS_AFTER = [
        ['key' => 'admission', 'label' => 'Any class (Play to Class 5)', 'label_bn' => 'যে কোনো শ্রেণি (প্লে থেকে পঞ্চম)', 'points' => 80],
    ];

    private const CLASS_FIELD = ['Class for admission', 'ভর্তির শ্রেণি', 'For example Play, Nursery, KG or Class 1', 'যেমন প্লে, নার্সারি, কেজি বা প্রথম শ্রেণি'];

    private const PREVIOUS_HELP = [
        ['School or college the student last attended', 'শিক্ষার্থী সর্বশেষ যে স্কুল বা কলেজে পড়েছেন'],
        ['School the child last attended, if any', 'শিশু আগে কোনো স্কুলে পড়ে থাকলে তার নাম'],
    ];

    public function up(): void
    {
        $this->apply(false);
        $this->leadForm(false);
    }

    public function down(): void
    {
        $this->leadForm(true);
        $this->apply(true);
    }

    /** Kingston's lead form: the class sought in place of a UGV department; earlier school optional. */
    private function leadForm(bool $back): void
    {
        $id = DB::table('affiliate_programmes')->where('slug', self::KINGSTON)->value('id');
        if (! $id) {
            return;
        }
        DB::table('affiliate_programmes')->where('id', $id)->update(['asks_course' => $back]);

        [$fromHelp, $toHelp] = $back ? [self::PREVIOUS_HELP[1], self::PREVIOUS_HELP[0]] : self::PREVIOUS_HELP;
        DB::table('affiliate_programme_fields')->where('programme_id', $id)->where('label', 'Previous institution')->where('help', $fromHelp[0])
            ->update(['help' => $toHelp[0], 'help_bn' => $toHelp[1], 'is_required' => $back]);

        $class = DB::table('affiliate_programme_fields')->where('programme_id', $id)->where('label', self::CLASS_FIELD[0]);
        if ($back) {
            $class->delete();
        } elseif (! $class->exists()) {
            [$label, $labelBn, $help, $helpBn] = self::CLASS_FIELD;
            DB::table('affiliate_programme_fields')->insert([
                'programme_id' => $id, 'type' => 'text', 'label' => $label, 'label_bn' => $labelBn,
                'help' => $help, 'help_bn' => $helpBn, 'is_required' => true, 'position' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function apply(bool $back): void
    {
        $this->replaceText(self::KINGSTON, self::KINGSTON_TEXT, $back);
        $this->replaceInLists(self::KINGSTON, self::KINGSTON_REWARD, $back);
        $this->replaceText(self::GROUP, self::GROUP_TEXT, $back);

        [$from, $to] = $back ? [self::TIERS_AFTER, self::TIERS_BEFORE] : [self::TIERS_BEFORE, self::TIERS_AFTER];
        $row = DB::table('affiliate_programmes')->where('slug', self::KINGSTON)->first();
        if ($row && $this->sameTiers(json_decode((string) $row->reward_tiers, true), $from)) {
            DB::table('affiliate_programmes')->where('slug', self::KINGSTON)
                ->update(['reward_tiers' => json_encode($to, JSON_UNESCAPED_UNICODE)]);
        }
    }

    /** @param array<string, array<string, string>> $columns */
    private function replaceText(string $slug, array $columns, bool $back): void
    {
        $row = DB::table('affiliate_programmes')->where('slug', $slug)->first();
        if (! $row) {
            return;
        }
        $changes = [];
        foreach ($columns as $column => $pairs) {
            $text = (string) $row->{$column};
            foreach ($pairs as $before => $after) {
                [$from, $to] = $back ? [$after, $before] : [$before, $after];
                $text = str_replace($from, $to, $text);
            }
            if ($text !== (string) $row->{$column}) {
                $changes[$column] = $text;
            }
        }
        if ($changes) {
            DB::table('affiliate_programmes')->where('slug', $slug)->update($changes);
        }
    }

    /** @param array<string, array<string, string>> $columns */
    private function replaceInLists(string $slug, array $columns, bool $back): void
    {
        $row = DB::table('affiliate_programmes')->where('slug', $slug)->first();
        if (! $row) {
            return;
        }
        $changes = [];
        foreach ($columns as $column => $pairs) {
            $lines = json_decode((string) $row->{$column}, true);
            if (! is_array($lines)) {
                continue;
            }
            $map = $back ? array_flip($pairs) : $pairs;
            $new = array_map(fn ($line) => $map[$line] ?? $line, $lines);
            if ($new !== $lines) {
                $changes[$column] = json_encode($new, JSON_UNESCAPED_UNICODE);
            }
        }
        if ($changes) {
            DB::table('affiliate_programmes')->where('slug', $slug)->update($changes);
        }
    }

    private function sameTiers(mixed $stored, array $expected): bool
    {
        if (! is_array($stored)) {
            return false;
        }
        $norm = fn (array $tiers) => array_map(fn ($t) => [$t['key'] ?? null, (int) ($t['points'] ?? 0)], $tiers);

        return $norm($stored) === $norm($expected);
    }
};
