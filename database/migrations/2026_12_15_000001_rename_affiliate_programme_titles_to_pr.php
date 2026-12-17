<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Earn with us partners are now called PR partners. The launch programme
 * still carrying the old "Affiliate" name is renamed; a title anyone has
 * since edited is left as it is.
 */
return new class extends Migration
{
    private const RENAMES = [
        'title' => ['Affiliate Partnership Programme', 'PR Partnership Programme'],
        'title_bn' => ['অ্যাফিলিয়েট পার্টনারশিপ প্রোগ্রাম', 'PR পার্টনারশিপ প্রোগ্রাম'],
        'short_title' => ['Affiliate Partnership', 'PR Partnership'],
        'short_title_bn' => ['অ্যাফিলিয়েট পার্টনারশিপ', 'PR পার্টনারশিপ'],
    ];

    public function up(): void
    {
        foreach (self::RENAMES as $column => [$old, $new]) {
            DB::table('affiliate_programmes')->where($column, $old)->update([$column => $new]);
        }
    }

    public function down(): void
    {
        foreach (self::RENAMES as $column => [$old, $new]) {
            DB::table('affiliate_programmes')->where($column, $new)->update([$column => $old]);
        }
    }
};
