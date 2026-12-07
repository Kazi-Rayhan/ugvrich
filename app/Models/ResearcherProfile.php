<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A researcher's academic record. One row per user.
 *
 * Name, email and password stay on `users`; nothing here repeats them. The
 * completion figure is worked out from the groups below rather than from every
 * column, because a profile is useful once the important parts are filled in,
 * not only when every optional field has been answered.
 */
class ResearcherProfile extends Model
{
    protected $guarded = [];

    protected $casts = [
        'date_of_birth' => 'date',
        'research_interests' => 'array',
        'research_fields' => 'array',
        'expertise' => 'array',
        'languages' => 'array',
        'education' => 'array',
        'occupations' => 'array',
        'experience' => 'array',
    ];

    /**
     * The sections the dashboard checks off, and what counts as done.
     *
     * @return array<string, array<int, string>>
     */
    public const SECTIONS = [
        'identity' => ['phone'],
        'academic' => ['affiliation', 'highest_degree', 'research_fields'],
        'expertise' => ['expertise', 'biography'],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function prefill(): array
    {
        $registration = $this->user?->setRelation('researcherProfile', $this)->registrationProfile() ?? [];
        $degree = collect($registration['education'] ?? $this->education)
            ->filter(fn ($entry): bool => is_array($entry) && filled($entry['qualification'] ?? null))
            ->sortByDesc('year')->first();

        return [
            'phone' => $this->phone ?: ($registration['phone'] ?? null),
            'designation' => $this->designation ?: ($registration['designation'] ?? null),
            'profession' => $this->profession ?: match ($registration['member_type'] ?? null) {
                'faculty', 'lecturer' => __('researcher.auth.registration_faculty'),
                'student' => __('researcher.auth.registration_student'),
                default => __('researcher.role'),
            },
            'affiliation' => $this->affiliation ?: ($registration['affiliation'] ?? null),
            'member_type' => ($registration['member_type'] ?? null) === 'lecturer' ? 'faculty' : ($registration['member_type'] ?? null),
            'student_id' => $registration['student_id'] ?? null,
            'highest_degree' => $this->highest_degree ?: ($degree['qualification'] ?? null),
            'biography' => $this->biography ?: ($registration['bio'] ?? null),
        ];
    }

    /** A section counts as done once every field in it has something in it. */
    public function hasSection(string $section): bool
    {
        $prefill = $this->prefill();
        foreach (self::SECTIONS[$section] ?? [] as $field) {
            if (blank($prefill[$field] ?? $this->{$field})) {
                return false;
            }
        }

        return true;
    }

    /** How far through the profile is, as a whole number of per cent. */
    public function completion(): int
    {
        $fields = array_merge(...array_values(self::SECTIONS));
        $prefill = $this->prefill();
        $done = count(array_filter($fields, fn (string $field): bool => filled($prefill[$field] ?? $this->{$field})));

        return (int) round($done / count($fields) * 100);
    }

    /** @return array<string, bool> section => done */
    public function checklist(): array
    {
        return collect(array_keys(self::SECTIONS))
            ->mapWithKeys(fn (string $s) => [$s => $this->hasSection($s)])
            ->all();
    }
}
