{{--
    Where a lead stands: submitted, then admission (or deal) confirmed, then
    verified with the reward added. A lead that stopped shows its status alone.
    $admission: whether it belongs to an Admission Ambassador programme.
--}}
@php
    $at = $lead->stageIndex();
    $steps = __('affiliate.leads.track.'.($admission ? 'admission' : 'other'));
@endphp
@if ($at !== null)
    <ol class="mt-2 flex items-start gap-1" aria-label="{{ __('affiliate.leads.track_label') }}">
        @foreach ($steps as $i => $step)
            <li class="flex min-w-0 flex-1 flex-col gap-1" @if ($i === $at) aria-current="step" @endif>
                <span @class(['h-1.5 rounded-full', 'bg-brand-600' => $i <= $at, 'bg-ink-200' => $i > $at])></span>
                <span @class(['text-[12px] leading-snug', 'font-semibold text-ink-900' => $i === $at, 'text-ink-600' => $i < $at, 'text-ink-500' => $i > $at])>
                    {{ $step }}@if ($i < $at)<span class="sr-only"> ✓</span>@endif
                </span>
            </li>
        @endforeach
    </ol>
@endif
