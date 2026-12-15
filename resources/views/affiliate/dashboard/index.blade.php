@php
    use App\Models\Affiliate;
    $max = max(1, $earnings->max('minor'));
@endphp

<x-affiliate-dashboard page="dashboard">
    <section class="relative overflow-hidden rounded-2xl bg-navy-800 px-6 py-7 text-white sm:px-8">
        <img src="{{ asset('media/affiliate/ambassador.svg') }}" alt="" class="pointer-events-none absolute inset-y-0 right-0 hidden h-full w-[46%] object-cover opacity-40 [mask-image:linear-gradient(to_right,transparent,black_45%)] md:block">
        <div class="relative max-w-xl">
            <h2 class="font-display text-white text-[22px] font-bold sm:text-[26px]">{{ __('affiliate.dashboard.welcome', ['name' => strtok(auth()->user()->name, ' ')]) }}</h2>
            <p class="mt-2 text-[15px] leading-relaxed text-navy-100">
                @if ($joined)
                    {{ __('affiliate.dashboard.welcome_new.'.$joined) }}
                @else
                    {!! __('affiliate.dashboard.earned_so_far', ['amount' => '<strong class="text-gold-300">'.e(Affiliate::money($stats['earned'])).'</strong>']) !!}
                    {{ trans_choice('affiliate.dashboard.waiting', $stats['pending'], ['count' => Affiliate::taka($stats['pending'] * 100)]) }}
                @endif
            </p>
            <p class="mt-4 text-[13px] text-navy-200">{{ __('affiliate.dashboard.code') }} <span class="ml-1 rounded-md bg-white/10 px-2 py-1 font-mono text-[13px] font-semibold tracking-wide text-white">{{ $affiliate->code }}</span></p>
        </div>
    </section>

    {{-- Featured: the Admission Ambassador Programme, with where the PR stands at each school. --}}
    @if ($featured)
        @php
            $members = $featured->liveChildren->filter(fn ($child) => $affiliate->hasJoined($child->slug));
            $send = $members->first();
        @endphp
        <div class="earn amb-feature-wrap" data-theme="earn">
            <section class="amb-feature" aria-labelledby="featured-title">
                <div>
                    <span class="amb-feature__badge"><x-ui-icon name="star" width="14" height="14" /> {{ __('affiliate.ambassador.featured.badge') }}</span>
                    <h2 id="featured-title" class="amb-feature__title">
                        <a href="{{ route('affiliate.programmes.show', $featured->slug) }}">{{ $featured->title }}</a>
                    </h2>
                    <p class="amb-feature__text">{{ $featured->summary }}</p>
                    <ul class="amb-feature__list" role="list">
                        @foreach ($featured->liveChildren as $child)
                            @php $in = $affiliate->hasJoined($child->slug); @endphp
                            <li class="amb-feature__item">
                                <span class="amb-feature__name">{{ $child->title }}</span>
                                <span @class(['amb-feature__status', 'amb-feature__status--in' => $in])>
                                    @if ($in)<x-ui-icon name="check" width="16" height="16" />@endif
                                    {{ $in ? __('affiliate.dashboard.joined_badge') : __('affiliate.ambassador.featured.not_joined') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="amb-feature__actions">
                        @if ($send)
                            <a class="earn-btn" href="{{ route('affiliate.leads.index', ['new' => $send->slug]) }}" data-lead-programme="{{ $send->slug }}">
                                <x-ui-icon name="plus" width="18" height="18" /> {{ __('affiliate.ambassador.send_lead') }}
                            </a>
                            <a class="earn-btn earn-btn--quiet" href="{{ route('affiliate.programmes.show', $featured->slug) }}">{{ __('affiliate.ambassador.featured.open') }}</a>
                        @else
                            <a class="earn-btn" href="{{ route('affiliate.programmes.show', $featured->slug) }}#universities">{{ __('affiliate.ambassador.featured.join') }}</a>
                            <a class="earn-btn earn-btn--quiet" href="{{ route('affiliate.programmes.show', $featured->slug) }}">{{ __('affiliate.ambassador.featured.open') }}</a>
                        @endif
                    </div>
                </div>
                <figure class="amb-feature__art">
                    <img src="{{ asset('media/earn/ambassador.svg') }}" width="640" height="560" alt="" loading="lazy">
                </figure>
            </section>
        </div>
    @endif

    <dl class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @foreach ([
            'balance' => ['wallet', 'bg-navy-800 text-gold-300', Affiliate::money($stats['balance'])],
            'points' => ['chart', 'bg-gold-100 text-gold-700', __('affiliate.dashboard.points_value', ['points' => Affiliate::digits(number_format($stats['points']))])],
            'progress' => ['clock', 'bg-navy-100 text-navy-700', Affiliate::taka($stats['pending'] * 100)],
            'verified' => ['check', 'bg-brand-100 text-brand-800', Affiliate::taka($stats['verified'] * 100)],
        ] as $key => [$icon, $tone, $value])
            <div class="flex items-center gap-3 rounded-2xl border border-ink-200 bg-white p-4 sm:p-5">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl {{ $tone }}"><x-ui-icon :name="$icon" class="size-5" /></span>
                <div class="min-w-0">
                    <dd class="font-display text-[20px] font-bold leading-tight tabular-nums text-ink-950 sm:text-[24px]">{{ $value }}</dd>
                    <dt class="text-[14px] text-ink-600">{{ __('affiliate.dashboard.board.'.$key) }}</dt>
                </div>
            </div>
        @endforeach
    </dl>

    {{-- The PR's standing, beside the last redemption and where it is (proposal 6.1 and 6.4). --}}
    <div class="grid grid-cols-[minmax(0,1fr)] gap-4 md:grid-cols-2">
        <section class="rounded-2xl border border-ink-200 bg-white p-5 sm:p-6" aria-labelledby="pr-title">
            <div class="flex items-center justify-between gap-3">
                <h2 id="pr-title" class="font-display text-[17px] font-bold">{{ __('affiliate.dashboard.pr_card') }}</h2>
                @include('affiliate.dashboard.partials.status', [
                    'status' => $affiliate->isBlocked() ? 'rejected' : ($affiliate->isVerified() ? 'confirmed' : 'pending'),
                    'label' => $affiliate->verificationLabel(),
                ])
            </div>
            <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-[14px]">
                <div>
                    <dt class="text-ink-600">{{ __('affiliate.pr.id') }}</dt>
                    <dd class="font-mono font-semibold text-ink-950">{{ $affiliate->code }}</dd>
                </div>
                <div>
                    <dt class="text-ink-600">{{ __('affiliate.dashboard.pr_wallet') }}</dt>
                    <dd class="font-semibold text-ink-950">
                        @if ($affiliate->payout_number)
                            {{ __('affiliate.wallet.'.$affiliate->payout_method) }} ••{{ substr($affiliate->payout_number, -4) }}
                        @else
                            {{ __('affiliate.dashboard.pr_wallet_none') }}
                        @endif
                    </dd>
                </div>
            </dl>
            <a href="{{ route('affiliate.profile') }}" class="mt-4 inline-block text-[14px] font-semibold text-brand-700 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">{{ __('affiliate.dashboard.pr_edit') }}</a>
        </section>

        <section class="rounded-2xl border border-ink-200 bg-white p-5 sm:p-6" aria-labelledby="redemption-title">
            <div class="flex items-center justify-between gap-3">
                <h2 id="redemption-title" class="font-display text-[17px] font-bold">{{ __('affiliate.dashboard.redemption') }}</h2>
                <a href="{{ route('affiliate.wallet') }}" class="text-[14px] font-semibold text-brand-700 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">{{ __('affiliate.dashboard.redeem') }}</a>
            </div>
            @if ($redemption)
                @include('affiliate.dashboard.partials.redemption', ['withdrawal' => $redemption])
            @else
                <p class="mt-3 border-t border-ink-100 pt-4 text-[15px] text-ink-600">{{ __('affiliate.dashboard.redemption_empty') }}</p>
            @endif
        </section>
    </div>

    @if ($affiliate->enrolments->isEmpty())
        <a href="{{ route('affiliate.programmes.index') }}" class="flex items-center justify-between gap-4 rounded-2xl border-2 border-gold-300 bg-gold-100/60 p-5 font-semibold text-navy-800 hover:bg-gold-100 focus-visible:outline-2 focus-visible:outline-brand-600">
            <span>{{ __('affiliate.dashboard.programmes_lead') }}</span>
            <span class="rounded-lg bg-gold-400 px-4 py-2 text-[14px] font-bold">{{ __('affiliate.dashboard.nav.programmes') }}</span>
        </a>
    @endif

    <div class="grid grid-cols-[minmax(0,1fr)] gap-4 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        <section class="rounded-2xl border border-ink-200 bg-white p-5 sm:p-6" aria-labelledby="recent-title">
            <div class="flex items-center justify-between gap-3">
                <h2 id="recent-title" class="font-display text-[17px] font-bold">{{ __('affiliate.dashboard.recent') }}</h2>
                <a href="{{ route('affiliate.leads.index') }}" class="text-[14px] font-semibold text-brand-700 underline-offset-4 hover:underline">{{ __('affiliate.dashboard.all_leads') }}</a>
            </div>
            @forelse ($recent as $lead)
                <div class="flex items-start gap-3 border-t border-ink-100 py-3 first-of-type:mt-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-gold-100 text-[13px] font-bold text-gold-700" aria-hidden="true">{{ $lead->initials() }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-ink-950">{{ $lead->name }}</p>
                        <p class="truncate text-[13px] text-ink-600">{{ $lead->programmeName() }}@if ($lead->reference), <span class="font-mono">{{ $lead->reference }}</span>@endif</p>
                        @include('affiliate.dashboard.partials.lead-track', ['admission' => in_array($lead->programme, $admission, true)])
                    </div>
                    @if ($lead->stageIndex() === null)
                        @include('affiliate.dashboard.partials.status', ['status' => $lead->status, 'label' => __('affiliate.leads.statuses.'.$lead->status)])
                    @endif
                </div>
            @empty
                <p class="mt-3 border-t border-ink-100 pt-4 text-[15px] text-ink-600">{{ __('affiliate.dashboard.recent_empty') }}</p>
            @endforelse
        </section>

        <section class="rounded-2xl border border-ink-200 bg-white p-5 sm:p-6" aria-labelledby="earnings-title">
            <h2 id="earnings-title" class="font-display text-[17px] font-bold">{{ __('affiliate.dashboard.earnings') }}</h2>
            <p class="mt-1 text-[13px] text-ink-600">{{ __('affiliate.dashboard.earnings_caption') }}</p>
            <table class="mt-5 w-full">
                <caption class="sr-only">{{ __('affiliate.dashboard.earnings_caption') }}</caption>
                <tbody class="flex h-44 items-end gap-2 border-b border-ink-200 sm:gap-3">
                    @foreach ($earnings as $month)
                        <tr class="flex h-full flex-1 flex-col items-center justify-end gap-1">
                            <td class="text-[11.5px] font-semibold tabular-nums text-ink-700">@if ($month['minor']){{ Affiliate::taka($month['minor']) }}@endif</td>
                            <td class="w-full max-w-10 rounded-t-md {{ $month['current'] ? 'bg-gold-400' : 'bg-navy-100' }}"
                                style="height: {{ max(3, round($month['minor'] / $max * 100)) }}%"><span class="sr-only">{{ Affiliate::money($month['minor']) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="flex gap-2 pt-2 sm:gap-3">
                    <tr class="contents">
                        @foreach ($earnings as $month)
                            <th scope="col" class="flex-1 text-center text-[12.5px] {{ $month['current'] ? 'font-bold text-ink-950' : 'font-medium text-ink-600' }}">{{ $month['label'] }}</th>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </section>
    </div>

    <x-portal-access />

    @include('affiliate.dashboard.partials.lead-dialog')
</x-affiliate-dashboard>
