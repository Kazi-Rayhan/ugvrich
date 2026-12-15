{{-- One redemption request: amount, stage, and what happens next or what happened (proposal 6.4). --}}
@php
    use App\Models\Affiliate;
    $stage = $withdrawal->stage();
@endphp
<div class="flex items-start gap-3 border-t border-ink-100 py-3 first-of-type:mt-3">
    <div class="min-w-0 flex-1">
        <p class="font-display font-bold tabular-nums">{{ Affiliate::money($withdrawal->amount_minor) }}</p>
        <p class="truncate text-[13px] text-ink-600">{{ $withdrawal->destinationLabel() }}, {{ Affiliate::date($withdrawal->created_at) }}</p>
        <p class="mt-0.5 text-[13px] text-ink-700">
            @switch ($stage)
                @case('requested') {{ __('affiliate.wallet.stage_notes.requested') }} @break
                @case('certified') {{ __('affiliate.wallet.stage_notes.certified', ['date' => Affiliate::date($withdrawal->payBy())]) }} @break
                @case('paid')
                    {{ __('affiliate.wallet.stage_notes.paid', ['date' => Affiliate::date($withdrawal->paid_at ?? $withdrawal->updated_at)]) }}
                    @if ($withdrawal->note)<span class="block font-semibold text-ink-900">{{ __('affiliate.wallet.transaction', ['id' => $withdrawal->note]) }}</span>@endif
                    @break
                @default {{ $withdrawal->note }}
            @endswitch
        </p>
    </div>
    @include('affiliate.dashboard.partials.status', ['status' => $stage, 'label' => __('affiliate.wallet.stages.'.$stage)])
</div>
