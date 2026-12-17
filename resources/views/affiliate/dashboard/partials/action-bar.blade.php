{{--
    A programme page's actions, floating at the bottom of the content while
    the page scrolls (above the bottom bar on phones). Place it last in the
    page. $title names the programme; $actions lists [programme, button name
    or null] pairs: one for a programme's page, one per institution on the
    Admission Ambassador group page. $joinedNote is the line shown once the
    PR has joined; $icon marks the programme.
--}}
@php
    $single = count($actions) === 1;
    $joinedNote ??= null;
    $icon ??= 'sparkles';
@endphp
<div @if (filled($id ?? null)) id="{{ $id }}" @endif class="sticky bottom-[calc(var(--aff-nav-height,0px)+0.75rem)] z-30 sm:bottom-[calc(var(--aff-nav-height,0px)+1.25rem)]">
    <div class="flex flex-col gap-3 rounded-2xl border border-ink-200 bg-white/95 p-3 shadow-[0_18px_40px_-16px_rgb(10_28_58/0.45)] backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:p-4 sm:pl-5">
        <div class="hidden min-w-0 items-center gap-3 sm:flex">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-navy-800 text-gold-300"><x-ui-icon :name="$icon" class="size-5" /></span>
            <div class="min-w-0">
                <p class="truncate font-display text-[15px] font-bold text-ink-950">{{ $title }}</p>
                @if ($single)
                    @php($only = $actions[0][0])
                    @if ($note = $affiliate->hasJoined($only->slug) ? $joinedNote : __('affiliate.programmes.join_member'))
                        <p class="text-[13px] text-ink-600">{{ $note }}</p>
                    @endif
                @else
                    <p class="text-[13px] text-ink-600">{{ __('affiliate.programmes.choose') }}</p>
                @endif
            </div>
        </div>
        <div @class(['grid shrink-0 gap-2', 'grid-cols-2' => ! $single, 'sm:flex' => ! $single])>
            @foreach ($actions as [$p, $name])
                @include('affiliate.dashboard.partials.programme-actions', ['key' => $p->slug, 'programme' => $p, 'wide' => true, 'chip' => false, 'name' => $name])
            @endforeach
        </div>
    </div>
</div>
