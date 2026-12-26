@php
    $key = $programme->slug;
    // The reward (points and their taka value) is shown once the PR has joined:
    // this programme, or on a group's page any programme in it.
    $member = $programme->liveChildren->isNotEmpty()
        ? $programme->liveChildren->contains(fn ($child) => $affiliate->hasJoined($child->slug))
        : $affiliate->hasJoined($key);
    $conditions = $member ? (array) $programme->incentive : $programme->conditionsWithoutReward();
@endphp

<x-affiliate-dashboard page="programmes" :title="$programme->shortName()">
    <a href="{{ $programme->parent ? route('affiliate.programmes.show', $programme->parent->slug) : route('affiliate.programmes.index') }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-brand-700 underline-offset-4 hover:underline">
        <x-ui-icon name="arrow-left" class="size-4" /> {{ __('affiliate.dashboard.back') }}
    </a>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(18rem,1fr)]">
        <div class="space-y-5">
            @if ($thumb = $programme->thumbnailUrl())
                <img src="{{ $thumb }}" alt="" width="1600" height="800" class="aspect-[2/1] w-full rounded-2xl object-cover">
            @endif
            <h2 class="font-display text-[22px] font-bold text-ink-950">{{ $programme->title }}</h2>
            @if ($programme->is_sample)
                <p class="rounded-xl border border-dashed border-ink-300 bg-white p-4 text-[14px] text-ink-600">{{ __('affiliate.programmes.placeholder') }}</p>
            @endif
            <div @class(['grid gap-3', 'sm:grid-cols-2' => $member])>
                @if ($member)
                    <div class="flex items-center gap-3 rounded-2xl border border-ink-200 bg-white p-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-gold-100 text-gold-700"><x-ui-icon name="star" class="size-5" /></span>
                        <div class="min-w-0">
                            <p class="font-display text-[17px] font-bold">{{ $programme->rewardText() }}</p>
                            <p class="text-[13px] text-ink-600">{{ __('affiliate.dashboard.reward_label') }}</p>
                        </div>
                    </div>
                @endif
                <div class="flex items-center gap-3 rounded-2xl border border-ink-200 bg-white p-4">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-800"><x-ui-icon name="wallet" class="size-5" /></span>
                    <div class="min-w-0">
                        <p class="font-display text-[17px] font-bold">{{ __('affiliate.dashboard.payout') }}</p>
                        <p class="text-[13px] text-ink-600">{{ __('affiliate.dashboard.payout_label') }}</p>
                    </div>
                </div>
            </div>
            @include('affiliate.partials.programme-about', ['programme' => $programme, 'compact' => true])
            @if ($serviceGroups)
                <div class="rounded-2xl border border-ink-200 bg-white p-5 sm:p-6">
                    @include('affiliate.dashboard.partials.consultancy-services')
                </div>
            @endif
            @if ($conditions || filled($programme->eligibility) || filled($programme->conduct))
                <section class="space-y-5 rounded-2xl border border-ink-200 bg-white p-5 sm:p-6">
                    @if ($conditions)
                        <div>
                            <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.programmes.incentive') }}</h3>
                            <ul class="mt-2 list-disc space-y-1.5 pl-5 text-[15px] text-ink-700 marker:text-brand-600">
                                @foreach ($conditions as $line)<li>{{ $line }}</li>@endforeach
                            </ul>
                        </div>
                    @endif
                    @if (filled($programme->eligibility))
                        <div>
                            <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.programmes.who') }}</h3>
                            <p class="mt-2 text-[15px] text-ink-700">{{ $programme->eligibility }}</p>
                        </div>
                    @endif
                    @if (filled($programme->conduct))
                        <div>
                            <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.programmes.conduct') }}</h3>
                            <p class="mt-2 text-[15px] text-ink-700">{{ $programme->conduct }}</p>
                        </div>
                    @endif
                </section>
            @endif
        </div>

        <aside class="h-fit space-y-4 rounded-2xl border border-ink-200 bg-white p-5 sm:p-6 lg:sticky lg:top-6">
            <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.dashboard.about') }}</h3>
            <p class="text-[15px] text-ink-700">{{ $programme->summary }}</p>
            @if (filled($programme->instructions))
                <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.dashboard.how') }}</h3>
                <ol class="list-decimal space-y-2 pl-5 text-[15px] text-ink-700 marker:font-bold marker:text-brand-700">
                    @foreach ($programme->instructions as $line)<li>{{ $line }}</li>@endforeach
                </ol>
            @endif
            @if ($programme->liveChildren->isNotEmpty())
                <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.programmes.choose') }}</h3>
                <ul class="space-y-3" role="list">
                    @foreach ($programme->liveChildren as $child)
                        <li class="space-y-2 rounded-xl border border-ink-200 p-3">
                            <a href="{{ route('affiliate.programmes.show', $child->slug) }}" class="block font-display text-[15px] font-bold text-ink-950 underline-offset-4 hover:underline">{{ $child->title }}</a>
                            @include('affiliate.dashboard.partials.programme-actions', ['key' => $child->slug, 'programme' => $child, 'wide' => true])
                        </li>
                    @endforeach
                </ul>
            @else
            <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.programmes.lead_asks') }}</h3>
            <ul class="space-y-1.5 text-[15px] text-ink-700">
                <li>{{ __('affiliate.leads.name') }}, {{ mb_strtolower(__('affiliate.leads.phone')) }}</li>
                @if ($programme->asks_course)<li>{{ __('affiliate.leads.course') }}</li>@endif
                @foreach ($programme->fields as $input)
                    <li>{{ $input->label }}@unless ($input->is_required) <span class="text-ink-500">({{ __('affiliate.leads.optional') }})</span>@endunless</li>
                @endforeach
            </ul>
            @endif
        </aside>
    </div>

    {{-- Join or send a lead, always in reach while the page scrolls. --}}
    @if ($programme->liveChildren->isEmpty() && $programme->isLive())
        @include('affiliate.dashboard.partials.action-bar', ['title' => $programme->title, 'actions' => [[$programme, null]]])
    @endif

    @include('affiliate.dashboard.partials.lead-dialog', ['preselect' => $key])
</x-affiliate-dashboard>
