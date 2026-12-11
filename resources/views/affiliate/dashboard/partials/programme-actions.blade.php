{{-- Join, or once joined: the badge and "Create lead". Used on the programme list and a programme's page. --}}
@if ($affiliate->hasJoined($key))
    <div @class(['flex gap-2', 'flex-col items-stretch sm:items-end' => ! ($wide ?? false), 'flex-col' => $wide ?? false])>
        <span class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-brand-100 px-4 py-2 text-[14px] font-semibold text-brand-800">
            <x-ui-icon name="check" class="size-4" /> {{ __('affiliate.dashboard.joined_badge') }}
        </span>
        <a href="{{ route('affiliate.leads.index', ['new' => $key]) }}" data-lead-programme="{{ $key }}"
           class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-gold-400 px-5 text-[15px] font-bold whitespace-nowrap text-navy-900 hover:bg-gold-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
            <x-ui-icon name="plus" class="size-4" /> {{ __('affiliate.dashboard.create_lead') }}
        </a>
    </div>
@else
    <form method="POST" action="{{ route('affiliate.programmes.join') }}">
        @csrf
        <input type="hidden" name="programme" value="{{ $key }}">
        <button type="submit" @class(['min-h-11 cursor-pointer rounded-lg bg-navy-800 px-5 text-[15px] font-bold whitespace-nowrap text-white hover:bg-navy-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600', 'w-full' => $wide ?? false])>
            {{ __('affiliate.dashboard.join') }}
        </button>
    </form>
@endif
