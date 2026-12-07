<?php

namespace App\Support;

class RegistrationHistory
{
    public const GROUPS = [
        'education' => ['qualification' => 'Degree or qualification', 'institution' => 'Institution', 'year' => 'Completion year'],
        'occupations' => ['title' => 'Occupation or job title', 'institution' => 'Institution or organization', 'start_date' => 'Start date', 'end_date' => 'End date (leave blank if current)'],
        'experience' => ['position' => 'Role or job title', 'organization' => 'Organization', 'period' => 'Period (e.g. 2021 to 2024)'],
    ];

    public static function rules(array $requiredGroups = [], ?array $groups = null, bool $allowPartial = false): array
    {
        $rules = [];
        foreach (self::GROUPS as $group => $fields) {
            if ($groups !== null && ! in_array($group, $groups, true)) {
                continue;
            }
            $rules[$group] = in_array($group, $requiredGroups, true)
                ? ['required', 'array', 'min:1', 'max:15']
                : ['sometimes', 'array', 'max:15'];
            $rules["$group.*"] = ['required', 'array:'.implode(',', array_keys($fields))];
            foreach (array_keys($fields) as $field) {
                $rules["$group.*.$field"] = match ($field) {
                    'year' => ['required', 'integer', 'min:1900', 'max:'.now()->year],
                    'start_date' => ['required', 'date_format:Y-m-d'],
                    'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:occupations.*.start_date'],
                    default => ['required', 'string', 'max:150'],
                };
                if ($allowPartial) {
                    $rules["$group.*.$field"][0] = 'nullable';
                }
            }
        }

        return $rules;
    }
}
