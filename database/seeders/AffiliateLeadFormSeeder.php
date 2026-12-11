<?php

namespace Database\Seeders;

use App\Models\AffiliateProgramme;
use App\Models\AffiliateProgrammeField;
use Illuminate\Database\Seeder;

/**
 * The launch programmes' lead forms: the two questions every lead used to
 * ask, and the date that confirms each programme's leads. A programme that
 * already has a form, or a confirmation label, is left alone.
 */
class AffiliateLeadFormSeeder extends Seeder
{
    /** @var array<string, array{0: string, 1: string}> slug => [English, Bangla] */
    private const CONFIRM_LABELS = [
        'partnership' => ['Work order date', 'কার্যাদেশের তারিখ'],
        'ambassador' => ['Admission date', 'ভর্তির তারিখ'],
        'corporate-training' => ['Booking date', 'বুকিংয়ের তারিখ'],
        'research-collaboration' => ['Agreement date', 'চুক্তির তারিখ'],
        'startup-scout' => ['Incubation admission date', 'ইনকিউবেশনে ভর্তির তারিখ'],
        'internship-placement' => ['Placement start date', 'ইন্টার্নশিপ শুরুর তারিখ'],
    ];

    public function run(): void
    {
        foreach (AffiliateProgramme::whereIn('slug', array_keys(self::CONFIRM_LABELS))->get() as $programme) {
            [$en, $bn] = self::CONFIRM_LABELS[$programme->slug];
            if (blank($programme->getRawOriginal('confirm_label'))) {
                $programme->update(['confirm_label' => $en, 'confirm_label_bn' => $bn]);
            }

            if ($programme->fields()->exists()) {
                continue;
            }

            // The department list stands in for "what they need" on student programmes.
            if (! $programme->asks_course) {
                $programme->fields()->create([
                    'type' => AffiliateProgrammeField::TEXT, 'label' => 'What they need', 'label_bn' => 'কী প্রয়োজন', 'position' => 1,
                ]);
            }
            $programme->fields()->create([
                'type' => AffiliateProgrammeField::DATE, 'label' => 'Expected date', 'label_bn' => 'সম্ভাব্য তারিখ', 'position' => 2,
            ]);
        }
    }
}
