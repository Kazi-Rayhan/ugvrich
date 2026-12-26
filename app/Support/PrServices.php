<?php

namespace App\Support;

use App\Models\Service;

/** The consultancy services a PR can refer clients to, grouped by category: one list for Earn with us and the partner dashboard. */
class PrServices
{
    /** Icon names of the landing page's sprite, by category slug. */
    private const ICONS = [
        'smart-ict-services' => 'code',
        'smart-electrical-systems-automation-services' => 'bolt',
        'smart-infrastructure-services' => 'building',
        'smart-mechanical-automobile-services' => 'gear',
        'language-services' => 'chat',
        'business-advisory-income-tax-services' => 'chart',
    ];

    /** @return array<string, array{label: string, icon: string, items: list<array{title: string, text: string, url: string}>}> */
    public static function groups(): array
    {
        $groups = [];
        $services = Service::active()->whereHas('category', fn ($q) => $q->active())->with('category')->orderBy('sort_order')->get();

        foreach ($services as $service) {
            $slug = $service->category->slug;
            $title = self::text('service_cards.'.$service->slug.'.name') ?? $service->name;
            $groups[$slug] ??= [
                'label' => self::text('service_categories.'.$slug) ?? $service->category->name,
                'icon' => self::ICONS[$slug] ?? 'grid',
                'items' => [],
            ];
            $groups[$slug]['items'][] = [
                'title' => $title,
                'text' => self::text('service_motivation.'.$service->slug) ?? __('affiliate.service_list.service_description', ['service' => $title]),
                'url' => route('affiliate.service-programme', $service),
            ];
        }

        return $groups;
    }

    private static function text(string $key): ?string
    {
        return trans()->has('affiliate.'.$key) ? __('affiliate.'.$key) : null;
    }
}
