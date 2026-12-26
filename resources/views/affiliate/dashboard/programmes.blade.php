@php use App\Models\Affiliate; @endphp

<x-affiliate-dashboard page="programmes">
    <p class="text-[15px] text-ink-600">{{ __('affiliate.dashboard.programmes_lead') }}</p>

    <div class="space-y-4">
        @foreach ($programmes as $programme)
            @php($key = $programme->slug)
            <article @class(['grid items-center gap-5 rounded-2xl border bg-white p-4 sm:grid-cols-[11rem_minmax(0,1fr)_auto] sm:p-5',
                'border-2 border-gold-400' => $affiliate->hasJoined($key), 'border-ink-200' => ! $affiliate->hasJoined($key)])>
                <a href="{{ route('affiliate.programmes.show', $key) }}" class="block overflow-hidden rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600" tabindex="-1" aria-hidden="true">
                    @if ($thumb = $programme->thumbnailUrl())
                        <img src="{{ $thumb }}" alt="" width="1600" height="800" class="aspect-[16/10] w-full object-cover">
                    @endif
                </a>
                <div class="min-w-0">
                    <p class="text-[13px] font-semibold text-gold-700">{{ __('affiliate.categories.'.$programme->category) }}</p>
                    <h2 class="mt-0.5 font-display text-[19px] font-bold leading-snug text-ink-950">
                        <a href="{{ route('affiliate.programmes.show', $key) }}" class="underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600">{{ $programme->title }}</a>
                    </h2>
                    <p class="mt-1 text-[15px] text-ink-600">{{ $programme->summary }}</p>
                    @if ($programme->liveChildren->isEmpty())
                    <p class="mt-2 text-[14px] font-semibold text-brand-700">
                        {{ $programme->reward_minor ? __('affiliate.reward.amount', ['amount' => Affiliate::taka($programme->reward_minor)]) : __('affiliate.reward.schedule') }}
                    </p>
                    @endif
                </div>
                @if ($programme->liveChildren->isEmpty())
                    @include('affiliate.dashboard.partials.programme-actions', ['key' => $key])
                @else
                    <ul class="grid gap-3 sm:col-span-3" role="list">
                        @foreach ($programme->liveChildren as $child)
                            <li class="flex flex-col gap-3 rounded-xl border border-ink-200 bg-ink-50/60 p-4 sm:flex-row sm:items-center sm:justify-between">
                                <a href="{{ route('affiliate.programmes.show', $child->slug) }}" class="font-display text-[16px] font-bold text-ink-950 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600">{{ $child->title }}</a>
                                @include('affiliate.dashboard.partials.programme-actions', ['key' => $child->slug, 'programme' => $child])
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($key === \App\Models\AffiliateProgramme::CONSULTANCY)
                    <div class="min-w-0 border-t border-ink-200 pt-5 sm:col-span-3">
                        @include('affiliate.dashboard.partials.consultancy-services')
                    </div>
                @endif
            </article>
        @endforeach
    </div>

    @include('affiliate.dashboard.partials.lead-dialog')
</x-affiliate-dashboard>
