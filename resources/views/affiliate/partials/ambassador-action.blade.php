{{--
    The one action for a university's or school's programme, for this reader.
    Public page: a link (sign up, open it in the dashboard, or send a lead).
    Dashboard: "Send a lead" opens the lead dialog once joined; before that,
    a join form that asks for confirmation first.
--}}
@php
    $isMember = in_array($p->slug, $joined, true);
    $size = ($large ?? false) ? 'earn-btn earn-btn--lg' : 'earn-btn';
@endphp
@if (! $dashboard)
    @php
        [$href, $label] = match (true) {
            ! $affiliate => [route('affiliate.join', ['programme' => $p->slug]), __('affiliate.ambassador.join_here')],
            $isMember => [route('affiliate.programmes.show', $p->slug), __('affiliate.ambassador.send_lead')],
            default => [route('affiliate.programmes.show', $p->slug), __('affiliate.ambassador.join_member')],
        };
    @endphp
    <a class="{{ $size }}" href="{{ $href }}">{{ $label }}</a>
@elseif ($isMember)
    <a class="{{ $size }}" href="{{ route('affiliate.leads.index', ['new' => $p->slug]) }}" data-lead-programme="{{ $p->slug }}">
        <x-ui-icon name="plus" width="18" height="18" /> {{ __('affiliate.ambassador.send_lead') }}
    </a>
@else
    <form method="POST" action="{{ route('affiliate.programmes.join') }}"
          data-confirm-title="{{ __('affiliate.dashboard.join_confirm.title', ['programme' => $p->title]) }}"
          data-confirm-text="{{ __('affiliate.dashboard.join_confirm.text') }}"
          data-confirm-yes="{{ __('affiliate.dashboard.join_confirm.yes') }}"
          data-confirm-no="{{ __('affiliate.dashboard.join_confirm.no') }}">
        @csrf
        <input type="hidden" name="programme" value="{{ $p->slug }}">
        <button type="submit" class="{{ $size }}">{{ __('affiliate.ambassador.join_member') }}<span class="visually-hidden">: {{ $p->title }}</span></button>
    </form>
@endif
