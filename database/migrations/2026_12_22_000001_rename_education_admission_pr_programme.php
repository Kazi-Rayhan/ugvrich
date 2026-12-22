<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD = [
        'title' => 'Admission PR Program',
        'title_bn' => 'অ্যাডমিশন PR প্রোগ্রাম',
        'short_title' => 'Admission PR',
        'short_title_bn' => 'অ্যাডমিশন PR',
    ];

    private const NEW = [
        'title' => 'Educational Institution Admission Program',
        'title_bn' => 'শিক্ষাপ্রতিষ্ঠানে ভর্তি প্রোগ্রাম',
        'short_title' => 'Institution Admission Program',
        'short_title_bn' => 'শিক্ষাপ্রতিষ্ঠানে ভর্তি প্রোগ্রাম',
    ];

    public function up(): void
    {
        $this->rename(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->rename(self::NEW, self::OLD);
    }

    private function rename(array $from, array $to): void
    {
        foreach ($from as $column => $value) {
            DB::table('affiliate_programmes')
                ->where('slug', 'admission-ambassador')
                ->where($column, $value)
                ->update([$column => $to[$column]]);
        }
    }
};
