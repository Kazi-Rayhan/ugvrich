@php
    use App\Models\Affiliate;
    $bag = $errors->getBag('withdraw');
    $method = old('method', 'bkash');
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

            <form method="POST" action="{{ route('affiliate.wallet.withdraw') }}" class="aff-withdraw space-y-4">
                @csrf
                <input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <fieldset>
                    <legend class="mb-2 text-[14px] font-semibold">{{ __('affiliate.wallet.withdraw_to') }}</legend>
                    <div class="grid grid-cols-2 gap-1 rounded-xl bg-ink-100 p-1">
                        @foreach (['bkash', 'bank'] as $option)
                            <label class="relative">
                                <input type="radio" name="method" value="{{ $option }}" id="method-{{ $option }}" class="peer absolute size-px opacity-0" @checked($method === $option)>
                                <span class="flex min-h-11 cursor-pointer items-center justify-center rounded-lg text-[15px] font-semibold text-ink-600 peer-checked:bg-navy-800 peer-checked:text-gold-300 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600">{{ __('affiliate.wallet.'.$option) }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="grid gap-1.5 text-[14px] font-semibold">
                        {{ __('affiliate.wallet.amount') }}
                        <input name="amount" type="number" inputmode="decimal" min="1" step="1" required value="{{ old('amount') }}" class="{{ $field }}" @if ($bag->has('amount')) aria-invalid="true" @endif>
                        {!! $error('amount') !!}
                    </label>
                    <label class="aff-bkash grid gap-1.5 text-[14px] font-semibold">
                        {{ __('affiliate.wallet.number') }}
                        <input name="number" type="tel" inputmode="numeric" autocomplete="tel" value="{{ old('number', auth()->user()->affiliate?->phone) }}" class="{{ $field }}" @if ($bag->has('number')) aria-invalid="true" @endif>
                        {!! $error('number') !!}
                    </label>
                    @foreach (['bank' => 'bank_name', 'account_name' => 'account_name', 'account_number' => 'account_number', 'branch' => 'branch'] as $name => $label)
                        <label class="aff-bank grid gap-1.5 text-[14px] font-semibold">
                            {{ __('affiliate.wallet.'.$label) }}
                            <input name="{{ $name }}" type="text" value="{{ old($name) }}" class="{{ $field }}" @if ($bag->has($name)) aria-invalid="true" @endif>
                            {!! $error($name) !!}
                        </label>
                    @endforeach
                </div>
                @if ($minimum > 0)<p class="text-[13px] text-ink-600">{{ __('affiliate.wallet.minimum', ['amount' => Affiliate::money($minimum)]) }}</p>@endif
                <button type="submit" @disabled($balance <= 0)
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
        /* Only the fields for the chosen payout method; with both hidden fields excluded server-side. */
        .aff-withdraw:has(#method-bkash:checked) .aff-bank { display: none; }
        .aff-withdraw:has(#method-bank:checked) .aff-bkash { display: none; }
    </style>
</x-affiliate-dashboard>
