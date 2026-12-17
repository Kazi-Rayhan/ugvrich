{{--
    The Admission Ambassador Programme in the PR's dashboard, in the same
    layout as any other programme's page (affiliate/dashboard/programme), with
    the programme's full detail: what each admission earns (members), the
    steps, the stages a lead moves through, the conditions, the code of
    conduct and the questions. The group page lists UGV and Kingston with each
    one's own action; a programme's page carries its own.
--}}
@php
    use App\Models\Affiliate;

    $isFamily = $programme->is($family);
    $joinedHere = $universities->filter(fn ($u) => in_array($u->slug, $joined, true));

    // Points and their taka value are for members: a programme's page shows its
    // own rates once joined; the group page lists the rates of each one joined.
    $member = ! $isFamily && in_array($programme->slug, $joined, true);
    $sources = $isFamily ? $joinedHere : collect($member ? [$programme] : []);
    $rows = $sources->flatMap(fn ($p) => collect($p->tiers())->map(fn ($tier, $key) => $tier + [
        'key' => $key,
        'where' => $isFamily ? $p->university() : null,
        'amount' => $p->rewardForPoints($tier['points']),
    ])->values());
    $conditions = $member ? (array) $rules->incentive : $rules->conditionsWithoutReward();
    $eligibility = ($isFamily ? $family->eligibility : null) ?: $rules->eligibility;
    $rulesList = preg_split('/(?<=[.।])\s+/u', trim((string) ($rules->conduct ?: $family->conduct)), -1, PREG_SPLIT_NO_EMPTY);
    $digits = fn ($n) => Affiliate::digits((string) $n);

    $back = $isFamily
        ? [route('affiliate.programmes.index'), __('affiliate.dashboard.back')]
        : [route('affiliate.programmes.show', $family->slug), $family->title];
    $thumb = $programme->thumbnailUrl() ?? $family->thumbnailUrl();
    $preselect = $isFamily ? $joinedHere->first()?->slug : $programme->slug;
    $icons = ['document', 'academic', 'shield', 'wallet', 'check'];
@endphp

<x-affiliate-dashboard page="programmes" :title="$programme->shortName()">
    <a href="{{ $back[0] }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-brand-700 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
        <x-ui-icon name="arrow-left" class="size-4" /> {{ $back[1] }}
    </a>

    {{-- On a phone the side panel (and its actions) follows the facts, not the long detail. --}}
    <div class="grid grid-cols-[minmax(0,1fr)] gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(18rem,1fr)] lg:grid-rows-[auto_1fr]">
        <div class="space-y-5 lg:col-start-1 lg:row-start-1">
            @if ($thumb)
                <img src="{{ $thumb }}" alt="" width="1600" height="800" class="aspect-[2/1] w-full rounded-2xl object-cover">
            @endif
            <h2 class="font-display text-[22px] font-bold text-ink-950">{{ $programme->title }}</h2>

            {{-- What each admission earns (members) and how it is paid. --}}
            <div @class(['grid gap-3', 'sm:grid-cols-2' => $member])>
                @if ($member)
                    @foreach ($rows as $row)
                        <div class="flex items-center gap-3 rounded-2xl border border-ink-200 bg-white p-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-gold-100 text-gold-700"><x-ui-icon name="star" class="size-5" /></span>
                            <div class="min-w-0">
                                <p class="font-display text-[17px] font-bold">
                                    {{ __('affiliate.reward.points', ['points' => $digits(number_format($row['points']))]) }}
                                    <span class="font-sans text-[14px] font-semibold text-brand-700">{{ Affiliate::money($row['amount']) }}</span>
                                </p>
                                <p class="text-[13px] text-ink-600">{{ trans()->has('affiliate.ambassador.facts.'.$row['key']) ? __('affiliate.ambassador.facts.'.$row['key']) : $row['label'] }}</p>
                            </div>
                        </div>
                    @endforeach
                @endif
                <div class="flex items-center gap-3 rounded-2xl border border-ink-200 bg-white p-4">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-800"><x-ui-icon name="wallet" class="size-5" /></span>
                    <div class="min-w-0">
                        <p class="font-display text-[17px] font-bold">{{ __('affiliate.ambassador.payout') }}</p>
                        <p class="text-[13px] text-ink-600">{{ __('affiliate.dashboard.payout_label') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <aside class="h-fit space-y-4 lg:col-start-2 lg:row-span-2 lg:row-start-1 rounded-2xl border border-ink-200 bg-white p-5 sm:p-6 lg:sticky lg:top-6">
            <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.dashboard.about') }}</h3>
            <p class="text-[15px] text-ink-700">{{ $programme->summary }}</p>
            @if (filled($rules->instructions))
                <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.dashboard.how') }}</h3>
                <ol class="list-decimal space-y-2 pl-5 text-[15px] text-ink-700 marker:font-bold marker:text-brand-700">
                    @foreach ($rules->instructions as $line)<li>{{ $line }}</li>@endforeach
                </ol>
            @endif

            @unless ($isFamily)
                <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.programmes.lead_asks') }}</h3>
                <ul class="space-y-1.5 text-[15px] text-ink-700">
                    <li>{{ __('affiliate.leads.name') }}, {{ mb_strtolower(__('affiliate.leads.phone')) }}</li>
                    @if ($programme->asks_course)<li>{{ __('affiliate.leads.course') }}</li>@endif
                    @foreach ($programme->fields as $input)
                        <li>{{ $input->label }}@unless ($input->is_required) <span class="text-ink-500">({{ __('affiliate.leads.optional') }})</span>@endunless</li>
                    @endforeach
                </ul>
            @endunless
        </aside>

        <div class="space-y-5 lg:col-start-1 lg:row-start-2">
            {{-- The group page: the rates of each programme joined, since UGV and Kingston differ. --}}
            @if ($isFamily && $rows->isNotEmpty())
                <section class="rounded-2xl border border-ink-200 bg-white p-5 sm:p-6" aria-labelledby="points-title">
                    <h3 id="points-title" class="font-display text-[16px] font-bold">{{ __('affiliate.ambassador.points_heading') }}</h3>
                    <p class="mt-1 text-[14px] text-ink-600">{{ __('affiliate.ambassador.points_lede', ['value' => Affiliate::money($rules->point_value_minor)]) }}</p>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-[15px]">
                            <thead class="text-[13px] text-ink-600">
                                <tr class="border-b border-ink-200">
                                    <th scope="col" class="py-2 pr-4 font-semibold">{{ __('affiliate.ambassador.level') }}</th>
                                    <th scope="col" class="py-2 pr-4 text-right font-semibold">{{ __('affiliate.ambassador.points') }}</th>
                                    <th scope="col" class="py-2 text-right font-semibold">{{ __('affiliate.ambassador.value') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ink-100">
                                @foreach ($rows as $row)
                                    <tr>
                                        <th scope="row" class="py-3 pr-4 font-semibold text-ink-900">
                                            <span class="mr-1.5 rounded-md bg-navy-50 px-1.5 py-0.5 text-[12px] font-bold text-navy-800">{{ $row['where'] }}</span>
                                            {{ $row['label'] }}
                                        </th>
                                        <td class="py-3 pr-4 text-right tabular-nums">{{ $digits(number_format($row['points'])) }}</td>
                                        <td class="py-3 text-right font-semibold tabular-nums text-brand-800">{{ Affiliate::money($row['amount']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @include('affiliate.partials.programme-about', ['programme' => $family, 'compact' => true])

            {{-- The stages a lead moves through, as the leads page shows them. --}}
            <section class="rounded-2xl border border-ink-200 bg-white p-5 sm:p-6" aria-labelledby="stages-title">
                <h3 id="stages-title" class="font-display text-[16px] font-bold">{{ __('affiliate.ambassador.stages_heading') }}</h3>
                <p class="mt-1 max-w-[65ch] text-[14px] text-ink-600">{{ __('affiliate.ambassador.stages_lede') }}</p>
                <ol class="mt-5" role="list">
                    @foreach (__('affiliate.ambassador.stages') as $i => [$title, $body])
                        <li class="relative flex gap-4 pb-5 last:pb-0">
                            @unless ($loop->last)
                                <span class="absolute top-11 bottom-1 left-5 w-px bg-ink-200" aria-hidden="true"></span>
                            @endunless
                            <span class="relative grid size-10 shrink-0 place-items-center rounded-xl bg-navy-800 text-gold-300"><x-ui-icon :name="$icons[$i] ?? 'check'" class="size-5" /></span>
                            <div class="min-w-0 pt-1">
                                <p class="font-display text-[15px] font-bold text-ink-950"><span class="text-brand-700">{{ $digits($i + 1) }}.</span> {{ $title }}</p>
                                <p class="mt-0.5 text-[14px] text-ink-600">{{ $body }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- When an admission counts, who can join, and the code of conduct. --}}
            @if ($conditions || filled($eligibility) || $rulesList)
                <section class="space-y-6 rounded-2xl border border-ink-200 bg-white p-5 sm:p-6">
                    @if ($conditions)
                        <div>
                            <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.ambassador.conditions_heading') }}</h3>
                            <ul class="mt-3 space-y-2 text-[15px] text-ink-700" role="list">
                                @foreach ($conditions as $line)
                                    <li class="flex gap-2.5"><x-ui-icon name="check" class="mt-0.5 size-5 shrink-0 text-brand-600" /><span>{{ $line }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if (filled($eligibility))
                        <div>
                            <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.programmes.who') }}</h3>
                            <p class="mt-2 text-[15px] text-ink-700">{{ $eligibility }}</p>
                        </div>
                    @endif
                    @if ($rulesList)
                        <div id="conduct">
                            <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.programmes.conduct') }}</h3>
                            <p class="mt-1 text-[14px] text-ink-600">{{ __('affiliate.ambassador.conduct_lede') }}</p>
                            <ol class="mt-3 space-y-2.5 text-[15px] text-ink-700" role="list">
                                @foreach ($rulesList as $i => $line)
                                    <li class="flex gap-3">
                                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-ink-100 text-[12px] font-bold text-ink-700" aria-hidden="true">{{ $digits($i + 1) }}</span>
                                        <span>{{ $line }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endif
                </section>
            @endif

            {{-- Questions, folded. --}}
            <section class="rounded-2xl border border-ink-200 bg-white p-5 sm:p-6" aria-labelledby="faq-title">
                <h3 id="faq-title" class="font-display text-[16px] font-bold">{{ __('affiliate.ambassador.faq_heading') }}</h3>
                <div class="mt-3 divide-y divide-ink-200 border-t border-ink-200">
                    @foreach (__('affiliate.ambassador.faq') as [$question, $answer])
                        <details class="group">
                            <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-4 py-3 text-[15px] font-semibold text-ink-900 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 [&::-webkit-details-marker]:hidden">
                                {{ $question }}
                                <x-ui-icon name="chevron-down" class="size-5 shrink-0 text-ink-500 transition-transform duration-200 group-open:rotate-180 motion-reduce:transition-none" />
                            </summary>
                            <p class="pb-4 text-[15px] text-ink-700">{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        </div>

    </div>

    {{-- Join or send a lead, always in reach: this programme's action, or one per institution on the group page. --}}
    @php($barFor = $isFamily ? $universities : collect($programme->isLive() ? [$programme] : []))
    @if ($barFor->isNotEmpty())
        @include('affiliate.dashboard.partials.action-bar', [
            'id' => 'universities',
            'title' => $programme->title,
            'icon' => 'academic',
            'joinedNote' => __('affiliate.ambassador.dash_close_lede'),
            'actions' => $barFor->map(fn ($p) => [$p, $isFamily ? $p->university() : null])->values()->all(),
        ])
    @endif

    @include('affiliate.dashboard.partials.lead-dialog', ['preselect' => $preselect])
</x-affiliate-dashboard>
