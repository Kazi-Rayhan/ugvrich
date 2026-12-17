@php
    $tone = ['pending' => 'bg-gold-100 text-gold-700', 'review' => 'bg-navy-100 text-navy-700', 'admitted' => 'bg-navy-100 text-navy-700', 'not_confirmed' => 'bg-rose-100 text-rose-800', 'cancelled' => 'bg-rose-100 text-rose-800', 'confirmed' => 'bg-brand-100 text-brand-800', 'paid' => 'bg-navy-800 text-gold-300', 'rejected' => 'bg-rose-100 text-rose-800'][$key] ?? 'bg-ink-100 text-ink-700';
@endphp
<span class="grid size-11 shrink-0 place-items-center rounded-xl {{ $tone }}" aria-hidden="true"><x-ui-icon :name="$icon" class="size-5" /></span>
