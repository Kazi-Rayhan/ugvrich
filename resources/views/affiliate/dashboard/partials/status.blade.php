@php
    $tone = [
        'pending' => 'bg-gold-100 text-gold-700',
        'review' => 'bg-navy-100 text-navy-700',
        'admitted' => 'bg-navy-100 text-navy-700',
        'cancelled' => 'bg-rose-100 text-rose-800',
        'requested' => 'bg-gold-100 text-gold-700',
        'certified' => 'bg-navy-100 text-navy-700',
        'confirmed' => 'bg-brand-100 text-brand-800',
        'paid' => 'bg-navy-800 text-gold-300',
        'not_confirmed' => 'bg-rose-100 text-rose-800',
        'processing' => 'bg-navy-100 text-navy-700',
        'rejected' => 'bg-rose-100 text-rose-800',
    ][$status] ?? 'bg-ink-100 text-ink-700';
@endphp
<span class="inline-flex items-center whitespace-nowrap rounded-full px-3 py-1 text-[13px] font-semibold {{ $tone }}">{{ $label }}</span>
