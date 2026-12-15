{{--
    Join, or once joined: a "Joined" chip and "Create lead". Used on the
    programme list and a programme's page. $wide fills the width (the side
    panel); $chip false leaves the chip out where the card already shows it;
    $name puts the programme's name on the button ("Join UGV").
--}}
@php
    $wide ??= false;
    $chip ??= true;
    $name ??= null;
@endphp
@if ($affiliate->hasJoined($key))
    <div @class(['flex gap-2', 'flex-col' => $wide, 'flex-col sm:flex-row sm:items-center' => ! $wide])>
        @if ($chip)
            <span @class(['inline-flex w-fit items-center gap-1 rounded-full bg-brand-50 px-3 py-1 text-[13px] font-semibold text-brand-800 ring-1 ring-inset ring-brand-200', 'self-center' => $wide])>
                <x-ui-icon name="check" class="size-3.5" /> {{ __('affiliate.dashboard.joined_badge') }}
            </span>
        @endif
        <a href="{{ route('affiliate.leads.index', ['new' => $key]) }}" data-lead-programme="{{ $key }}"
           @class(['inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-gold-400 px-5 text-[15px] font-bold whitespace-nowrap text-navy-900 shadow-sm hover:bg-gold-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600', 'w-full' => $wide, 'order-first' => $wide])>
            <x-ui-icon name="plus" class="size-4 shrink-0" /> {{ $name ? __('affiliate.dashboard.create_lead_named', ['name' => $name]) : __('affiliate.dashboard.create_lead') }}
        </a>
    </div>
@else
    @php($programmeName = $programme->title ?? $key)
    <form method="POST" action="{{ route('affiliate.programmes.join') }}"
          data-confirm-title="{{ __('affiliate.dashboard.join_confirm.title', ['programme' => $programmeName]) }}"
          data-confirm-text="{{ __('affiliate.dashboard.join_confirm.text') }}"
          data-confirm-yes="{{ __('affiliate.dashboard.join_confirm.yes') }}"
          data-confirm-no="{{ __('affiliate.dashboard.join_confirm.no') }}">
        @csrf
        <input type="hidden" name="programme" value="{{ $key }}">
        <button type="submit" @class(['inline-flex min-h-11 cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-navy-800 px-5 text-[15px] font-bold whitespace-nowrap text-white shadow-sm hover:bg-navy-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600', 'w-full' => $wide])>
            <x-ui-icon name="handshake" class="size-4 shrink-0" /> {{ $name ? __('affiliate.dashboard.join_named', ['name' => $name]) : __('affiliate.dashboard.join') }}
        </button>
    </form>
@endif
