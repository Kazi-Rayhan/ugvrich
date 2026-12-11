<?php

namespace Database\Seeders;

use App\Models\AffiliateProgramme;
use Illuminate\Database\Seeder;

/**
 * The six programmes the Earn with us page launched with. The migration that
 * creates the table runs this, so every database has them; it inserts only
 * the slugs that are missing and leaves edited programmes alone.
 */
class AffiliateProgrammeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (require database_path('seeders/data/affiliate_programmes.php') as $row) {
            AffiliateProgramme::firstOrCreate(
                ['slug' => $row['slug']],
                $row + ['status' => AffiliateProgramme::LIVE, 'published_at' => now()],
            );
        }
    }
}
