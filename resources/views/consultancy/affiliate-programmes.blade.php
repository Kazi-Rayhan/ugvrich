@php
    use App\Models\AffiliateProgramme;
    $badge = [
        AffiliateProgramme::DRAFT => 'bg-ink-100 text-ink-700',
        AffiliateProgramme::PENDING => 'bg-amber-50 text-amber-800',
        AffiliateProgramme::LIVE => 'bg-teal-50 text-teal-800',
        AffiliateProgramme::CLOSED => 'bg-rose-50 text-rose-800',
    ];
    $button = 'inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg px-4 text-[14px] font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600';
@endphp

<x-consultancy-dashboard :application="$application" page="referral_programmes">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <p class="max-w-[60ch] text-[15px] text-ink-600">{{ __('affiliate_manage.programme.intro') }}</p>
        <a href="{{ route('expert.affiliate.programmes.create') }}" class="{{ $button }} bg-teal-700 text-white hover:bg-teal-800">
            <x-ui-icon name="plus" class="size-4" /> {{ __('affiliate_manage.programme.new') }}
        </a>
    </div>

    @if ($programmes->isEmpty())
        <p class="rounded-2xl border border-dashed border-ink-300 bg-white p-8 text-center text-[15px] text-ink-600">{{ __('affiliate_manage.programme.empty') }}</p>
    @else
        <ul class="grid gap-4" role="list">
            @foreach ($programmes as $programme)
                <li class="grid gap-4 rounded-2xl border border-ink-200 bg-white p-4 sm:grid-cols-[9rem_minmax(0,1fr)_auto] sm:items-center sm:p-5">
                    <div class="aspect-[16/10] overflow-hidden rounded-xl bg-ink-100">
                        @if ($thumb = $programme->thumbnailUrl())
                            <img src="{{ $thumb }}" alt="" width="1600" height="800" loading="lazy" class="h-full w-full object-cover">
                        @endif
                    </div>
                    <div class="min-w-0">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[12.5px] font-semibold {{ $badge[$programme->status] ?? '' }}">{{ __('affiliate_manage.statuses.'.$programme->status) }}</span>
                        <h2 class="mt-1.5 font-display text-[18px] font-bold leading-snug break-words text-ink-950">{{ $programme->title }}</h2>
                        <p class="mt-0.5 text-[14px] text-ink-600">{{ $programme->summary }}</p>
                        <p class="mt-2 text-[13.5px] text-ink-600">
                            {{ __('affiliate_manage.programme.leads', ['count' => $programme->leads_count]) }}@if ($programme->waiting_count), <strong class="font-semibold text-amber-800">{{ __('affiliate_manage.programme.waiting', ['count' => $programme->waiting_count]) }}</strong>@endif
                        </p>
                        @if ($programme->review_note && $programme->status === AffiliateProgramme::DRAFT)
                            <p class="mt-2 rounded-lg bg-amber-50 p-3 text-[13.5px] text-amber-900"><strong>{{ __('affiliate_manage.programme.note') }}:</strong> {{ $programme->review_note }}</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2 sm:flex-col sm:items-stretch">
                        @if ($programme->isEditable())
                            <a href="{{ route('expert.affiliate.programmes.edit', $programme) }}" class="{{ $button }} border border-ink-300 text-ink-800 hover:bg-ink-50">{{ __('affiliate_manage.programme.edit') }}</a>
                        @endif
                        @if ($programme->leads_count)
                            <a href="{{ route('expert.affiliate.leads.index', ['programme' => $programme->slug]) }}" class="{{ $button }} border border-ink-300 text-ink-800 hover:bg-ink-50">{{ __('affiliate_manage.programme.view_leads') }}</a>
                        @endif
                        @if ($programme->isLive())
                            <a href="{{ route('affiliate.programme', $programme) }}" target="_blank" rel="noopener" class="{{ $button }} text-teal-800 underline underline-offset-4 hover:text-teal-900">{{ __('affiliate_manage.programme.view') }}</a>
                        @endif
                        @if ($programme->status === AffiliateProgramme::DRAFT)
                            <form method="POST" action="{{ route('expert.affiliate.programmes.submit', $programme) }}">
                                @csrf
                                <button type="submit" class="{{ $button }} w-full cursor-pointer bg-teal-700 text-white hover:bg-teal-800">{{ __('affiliate_manage.programme.send') }}</button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-consultancy-dashboard>
