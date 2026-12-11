@php
    use App\Models\Affiliate;
    $bag = $errors->getBag('withdraw');
    $provider = old('method', $lastMobile?->method ?? 'bkash');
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
                    {{ __('affiliate.wallet.limits', ['minimum' => Affiliate::money($minimum), 'mobile' => Affiliate::money($mobileMax)]) }}
                </p>

                <fieldset class="aff-mobile grid gap-4 rounded-xl border border-ink-200 p-4" @disabled($mobileOpen === false)>
                    <legend class="px-1 text-[14px] font-semibold">
                        {{ __('affiliate.wallet.mobile_section') }}
                        <span class="font-normal text-ink-600">{{ __('affiliate.wallet.mobile_range', ['minimum' => Affiliate::money($minimum), 'mobile' => Affiliate::money($mobileMax)]) }}</span>
                    </legend>
                    <div class="grid grid-cols-3 gap-1 rounded-xl bg-ink-100 p-1" role="radiogroup" aria-label="{{ __('affiliate.wallet.provider') }}">
                        @foreach (\App\Models\AffiliateWithdrawal::MOBILE as $option)
                            <label class="relative">
                                <input type="radio" name="method" value="{{ $option }}" class="peer absolute size-px opacity-0" @checked($provider === $option)>
                                <span class="flex min-h-11 cursor-pointer items-center justify-center rounded-lg text-[15px] font-semibold text-ink-600 peer-checked:bg-navy-800 peer-checked:text-gold-300 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600">{{ __('affiliate.wallet.'.$option) }}</span>
                            </label>
                        @endforeach
                    </div>
                    {!! $error('method') !!}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="grid gap-1.5 text-[14px] font-semibold">
                            {{ __('affiliate.wallet.number') }}
                            <input name="number" type="tel" inputmode="numeric" autocomplete="tel" placeholder="01XXXXXXXXX" value="{{ old('number', $lastMobile?->destination['number'] ?? auth()->user()->affiliate?->phone) }}" class="{{ $field }}" @if ($bag->has('number')) aria-invalid="true" @endif>
                            {!! $error('number') !!}
                        </label>
                        <label class="grid gap-1.5 text-[14px] font-semibold">
                            {{ __('affiliate.wallet.holder') }}
                            <input name="holder" type="text" autocomplete="name" value="{{ old('holder', $lastMobile?->destination['name'] ?? auth()->user()->name) }}" class="{{ $field }}" @if ($bag->has('holder')) aria-invalid="true" @endif>
                            {!! $error('holder') !!}
                        </label>
                    </div>
                </fieldset>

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

                <button type="submit" @disabled($balance < $minimum)
                    class="min-h-12 w-full cursor-pointer rounded-lg bg-gold-400 px-5 text-[15px] font-bold text-navy-900 hover:bg-gold-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:cursor-not-allowed disabled:opacity-55">{{ __('affiliate.wallet.request') }}</button>
            </form>
        </section>

        <section class="h-fit rounded-2xl border border-ink-200 bg-white p-5 sm:p-6" aria-labelledby="requests-title">
            <h2 id="requests-title" class="font-display text-[17px] font-bold">{{ __('affiliate.wallet.recent') }}</h2>
            @forelse ($withdrawals as $withdrawal)
                <div class="flex items-center gap-3 border-t border-ink-100 py-3 first-of-type:mt-3">
                    @include('affiliate.dashboard.partials.status-icon', ['key' => ['paid' => 'confirmed', 'rejected' => 'rejected'][$withdrawal->status] ?? 'pending', 'icon' => ['paid' => 'check', 'rejected' => 'x'][$withdrawal->status] ?? 'clock'])
                    <div class="min-w-0 flex-1">
                        <p class="font-display font-bold tabular-nums">{{ Affiliate::money($withdrawal->amount_minor) }}</p>
                        <p class="truncate text-[13px] text-ink-600">{{ __('affiliate.wallet.'.$withdrawal->method) }}, {{ $withdrawal->created_at->translatedFormat('j M') }}</p>
                        @if ($withdrawal->note)
                            <p class="text-[13px] text-ink-700">{{ $withdrawal->note }}</p>
                        @endif
                    </div>
                    @include('affiliate.dashboard.partials.status', ['status' => $withdrawal->status, 'label' => __('affiliate.wallet.statuses.'.$withdrawal->status)])
                </div>
            @empty
                <p class="mt-3 border-t border-ink-100 pt-4 text-[15px] text-ink-600">{{ __('affiliate.wallet.empty') }}</p>
            @endforelse
        </section>
    </div>

    <style>
        /* Once an amount is known, only the account section it allows is shown (and sent). */
        .aff-withdraw[data-mode="mobile"] .aff-bank, .aff-withdraw[data-mode="bank"] .aff-mobile { display: none; }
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
