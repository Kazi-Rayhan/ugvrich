@php
    use App\Models\Affiliate;
    $bag = $errors->getBag('withdraw');
    // Which account section is open: decided by the amount sent back after an error, else both until one is typed.
    $oldAmount = is_numeric(old('amount')) ? (int) round(old('amount') * 100) : null;
    $mobileOpen = $oldAmount === null ? null : \App\Models\AffiliateWithdrawal::isMobileAmount($oldAmount);
    $field = 'w-full min-h-11 rounded-lg border border-ink-300 bg-white px-3 text-[15px] text-ink-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-600 aria-invalid:border-rose-500 disabled:cursor-not-allowed disabled:bg-ink-50';
    $error = fn ($name) => $bag->has($name) ? '<span class="text-[13px] font-medium text-rose-700">'.e($bag->first($name)).'</span>' : '';
@endphp

<x-affiliate-dashboard page="wallet">
    <div class="grid grid-cols-[minmax(0,1fr)] gap-5 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
        <section class="space-y-5 rounded-2xl border border-ink-200 bg-white p-5 sm:p-6">
            <div class="flex items-center justify-between gap-4 rounded-2xl bg-navy-800 p-5 text-white sm:p-6">
                <div>
                    <p class="text-[14px] text-navy-100">{{ __('affiliate.wallet.available') }}</p>
                    <p class="mt-1 font-display text-[28px] font-bold tabular-nums text-gold-300 sm:text-[32px]">{{ Affiliate::money($balance) }}</p>
                </div>
                <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-white/10 text-gold-300"><x-ui-icon name="wallet" class="size-7" /></span>
            </div>

            @if ($balance <= 0)
                <p class="text-[15px] text-ink-600">{{ __('affiliate.wallet.nothing') }}</p>
            @endif

            <form method="POST" action="{{ route('affiliate.wallet.withdraw') }}" class="aff-withdraw space-y-5" data-withdraw data-mobile-max="{{ $mobileMax / 100 }}"
                  @if ($mobileOpen !== null) data-mode="{{ $mobileOpen ? 'mobile' : 'bank' }}" @endif>
                @csrf
                <input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                <label class="grid gap-1.5 text-[14px] font-semibold">
                    {{ __('affiliate.wallet.amount') }}
                    <input name="amount" type="number" inputmode="decimal" min="{{ $minimum / 100 }}" step="1" required value="{{ old('amount') }}" class="{{ $field }}"
                           aria-describedby="withdraw-limits" @if ($bag->has('amount')) aria-invalid="true" @endif>
                    {!! $error('amount') !!}
                </label>
                <p id="withdraw-limits" class="-mt-2 text-[13px] text-ink-600">
                    {{ __($affiliate->mayUseBank() ? 'affiliate.wallet.limits' : 'affiliate.wallet.limits_mobile', ['minimum' => Affiliate::money($minimum), 'mobile' => Affiliate::money($mobileMax)]) }}
                </p>

                <fieldset class="aff-mobile grid gap-4 rounded-xl border border-ink-200 p-4" @disabled($mobileOpen === false)>
                    <legend class="px-1 text-[14px] font-semibold">
                        {{ __('affiliate.wallet.mobile_section') }}
                        <span class="font-normal text-ink-600">{{ __('affiliate.wallet.mobile_range', ['minimum' => Affiliate::money($minimum), 'mobile' => Affiliate::money($mobileMax)]) }}</span>
                    </legend>
                    {{-- Payouts go only to the wallet registered in the PR's own name (proposal 6.4). --}}
                    @if ($affiliate->payout_number)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-ink-50 px-4 py-3">
                            <p class="text-[15px]">
                                <span class="block text-[13px] text-ink-600">{{ __('affiliate.wallet.registered') }}</span>
                                <span class="font-semibold">{{ __('affiliate.wallet.'.$affiliate->payout_method) }} {{ Affiliate::digits($affiliate->payout_number) }}</span>
                            </p>
                            <a href="{{ route('affiliate.profile') }}" class="text-[14px] font-semibold text-brand-700 underline underline-offset-2">{{ __('affiliate.wallet.change_wallet') }}</a>
                        </div>
                    @else
                        <p class="text-[14px] text-ink-700">{{ __('affiliate.pr.incomplete') }} <a href="{{ route('affiliate.profile') }}" class="font-semibold text-brand-700 underline underline-offset-2">{{ __('affiliate.pr.complete') }}</a></p>
                    @endif
                </fieldset>

                @unless ($affiliate->mayUseBank())
                    <p class="aff-bank aff-bank-note rounded-xl border border-gold-300 bg-gold-50 p-4 text-[14px] text-ink-800">{{ __('affiliate.wallet.mobile_only', ['amount' => Affiliate::money($mobileMax)]) }}</p>
                @else
                <fieldset class="aff-bank grid gap-4 rounded-xl border border-ink-200 p-4 sm:grid-cols-2" @disabled($mobileOpen === true)>
                    <legend class="px-1 text-[14px] font-semibold">
                        {{ __('affiliate.wallet.bank_section') }}
                        <span class="font-normal text-ink-600">{{ __('affiliate.wallet.bank_range', ['mobile' => Affiliate::money($mobileMax)]) }}</span>
                    </legend>
                    @foreach (['bank' => ['bank_name', 'text', 'off'], 'account_name' => ['account_name', 'text', 'name'], 'account_number' => ['account_number', 'text', 'off'], 'branch' => ['branch', 'text', 'off'], 'routing_number' => ['routing_number', 'text', 'off']] as $name => [$label, $type, $auto])
                        <label class="grid gap-1.5 text-[14px] font-semibold">
                            {{ __('affiliate.wallet.'.$label) }}
                            <input name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $auto }}" @if (in_array($name, ['account_number', 'routing_number'], true)) inputmode="numeric" @endif
                                   value="{{ old($name, $lastBank?->destination[$name] ?? null) }}" class="{{ $field }}" @if ($bag->has($name)) aria-invalid="true" @endif>
                            @if ($name === 'routing_number')<span class="text-[13px] font-normal text-ink-600">{{ __('affiliate.wallet.routing_hint') }}</span>@endif
                            {!! $error($name) !!}
                        </label>
                    @endforeach
                </fieldset>
                @endunless

                <button type="submit" @disabled($balance < $minimum)
                    class="min-h-12 w-full cursor-pointer rounded-lg bg-gold-400 px-5 text-[15px] font-bold text-navy-900 hover:bg-gold-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:cursor-not-allowed disabled:opacity-55">{{ __('affiliate.wallet.request') }}</button>
            </form>
        </section>

        <section class="h-fit rounded-2xl border border-ink-200 bg-white p-5 sm:p-6" aria-labelledby="requests-title">
            <h2 id="requests-title" class="font-display text-[17px] font-bold">{{ __('affiliate.wallet.recent') }}</h2>
            @forelse ($withdrawals as $withdrawal)
                @include('affiliate.dashboard.partials.redemption')
            @empty
                <p class="mt-3 border-t border-ink-100 pt-4 text-[15px] text-ink-600">{{ __('affiliate.wallet.empty') }}</p>
            @endforelse
        </section>
    </div>

    <style>
        /* Once an amount is known, only the account section it allows is shown (and sent). */
        .aff-withdraw[data-mode="mobile"] .aff-bank, .aff-withdraw[data-mode="bank"] .aff-mobile { display: none; }
        /* The mobile-only notice matters only once the amount is over the mobile limit. */
        .aff-withdraw:not([data-mode="bank"]) .aff-bank-note { display: none; }
    </style>
    <script>
        (() => {
            const form = document.querySelector('[data-withdraw]');
            if (!form) return;
            const amount = form.querySelector('[name=amount]');
            const max = Number(form.dataset.mobileMax);
            const sync = () => {
                const value = Number(amount.value);
                const mode = amount.value === '' || Number.isNaN(value) ? null : (value <= max ? 'mobile' : 'bank');
                if (mode) form.dataset.mode = mode; else delete form.dataset.mode;
                form.querySelector('.aff-mobile').disabled = mode === 'bank';
                form.querySelector('.aff-bank').disabled = mode === 'mobile';
            };
            amount.addEventListener('input', sync);
            sync();
        })();
    </script>
</x-affiliate-dashboard>
