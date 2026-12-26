<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * UGV's lead form asks for the father's name. With the phone and full name it
 * lets an admission from UGVOS be linked to its lead without a person; the
 * matcher finds the answer by this label (config/ugvos.php). Kingston's
 * admissions are not in UGVOS, so its form stays as it is.
 */
return new class extends Migration
{
    private const LABEL = 'Father’s name';

    public function up(): void
    {
        $id = DB::table('affiliate_programmes')->where('slug', 'ambassador')->value('id');

        // Someone may have added the question under PR programmes already.
        if ($id === null || $this->fields($id)->whereIn('label', [self::LABEL, "Father's name", 'Father name', 'Fathers name', 'পিতার নাম', 'বাবার নাম'])->exists()) {
            return;
        }

        $now = now();
        $this->fields($id)->increment('position');
        DB::table('affiliate_programme_fields')->insert([
            'programme_id' => $id, 'type' => 'text', 'label' => self::LABEL, 'label_bn' => 'পিতার নাম',
            'help' => 'Full name in English, spelled as on the student’s certificate', 'help_bn' => 'ইংরেজিতে পুরো নাম, শিক্ষার্থীর সনদে যেভাবে আছে',
            'is_required' => true, 'position' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    /** Leads keep the answers they were sent with. */
    public function down(): void
    {
        $id = DB::table('affiliate_programmes')->where('slug', 'ambassador')->value('id');
        $this->fields($id ?? 0)->where('label', self::LABEL)->delete();
    }

    private function fields(int $programmeId): Builder
    {
        return DB::table('affiliate_programme_fields')->where('programme_id', $programmeId);
    }
};
