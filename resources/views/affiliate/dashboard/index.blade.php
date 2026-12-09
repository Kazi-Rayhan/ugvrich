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

    <dl class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @foreach ([
            'balance' => ['wallet', 'bg-navy-800 text-gold-300', Affiliate::taka($stats['balance'])],
            'pending' => ['clock', 'bg-gold-100 text-gold-700', Affiliate::taka($stats['pending'] * 100)],
            'confirmed' => ['check', 'bg-brand-100 text-brand-800', Affiliate::taka($stats['confirmed'] * 100)],
            'earned' => ['chart', 'bg-navy-100 text-navy-700', Affiliate::taka($stats['earned'])],
        ] as $key => [$icon, $tone, $value])
            <div class="flex items-center gap-3 rounded-2xl border border-ink-200 bg-white p-4 sm:p-5">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl {{ $tone }}"><x-ui-icon :name="$icon" class="size-5" /></span>
                <div class="min-w-0">
                    <dd class="font-display text-[22px] font-bold leading-tight tabular-nums text-ink-950 sm:text-[26px]">{{ $value }}</dd>
                    <dt class="text-[14px] text-ink-600">{{ __('affiliate.dashboard.stats.'.$key) }}</dt>
                </div>
            </div>
        @endforeach
    </dl>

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
                <div class="flex items-center gap-3 border-t border-ink-100 py-3 first-of-type:mt-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-gold-100 text-[13px] font-bold text-gold-700" aria-hidden="true">{{ $lead->initials() }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-ink-950">{{ $lead->name }}</p>
                        <p class="truncate text-[13px] text-ink-600">{{ __("affiliate.programmes.{$lead->programme}.short") }}</p>
                    </div>
                    @include('affiliate.dashboard.partials.status', ['status' => $lead->status, 'label' => __('affiliate.leads.statuses.'.$lead->status)])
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
</x-affiliate-dashboard>
