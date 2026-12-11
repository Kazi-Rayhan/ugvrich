@php
    use App\Models\Affiliate;
    use App\Models\AffiliateLead;
    $programme = $lead->programmeRecord;
    $open = in_array($lead->status, [AffiliateLead::PENDING, AffiliateLead::REVIEW], true);
    $answers = $lead->answerList();
    $card = 'rounded-2xl border border-ink-200 bg-white p-5 sm:p-6';
    $input = 'w-full min-h-11 rounded-lg border border-ink-300 bg-white px-3 text-[15px] text-ink-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 aria-invalid:border-rose-500';
    $button = 'inline-flex min-h-11 cursor-pointer items-center justify-center rounded-lg px-5 text-[15px] font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600';
    $confirmErrors = $errors->getBag('confirm');
    $rejectErrors = $errors->getBag('reject');
@endphp

<x-consultancy-dashboard :application="$application" page="referral_lead">
    <a href="{{ route('expert.affiliate.leads.index') }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-teal-800 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-teal-600">
        <x-ui-icon name="arrow-left" class="size-4" /> {{ __('affiliate_manage.lead.back') }}
    </a>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1.5fr)_minmax(18rem,1fr)]">
        <div class="grid content-start gap-5">
            <section class="{{ $card }}" aria-labelledby="lead-name">
                <p class="text-[13.5px] font-semibold text-teal-800">{{ $lead->programmeName() }}</p>
                <h2 id="lead-name" class="mt-1 font-display text-[22px] font-bold break-words text-ink-950">{{ $lead->name }}</h2>
                <dl class="mt-4 grid gap-4 text-[15px] sm:grid-cols-2">
                    <div>
                        <dt class="text-[13px] text-ink-600">{{ __('affiliate_manage.lead.contact') }}</dt>
                        <dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', strtr($lead->phone, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9'])) }}" class="font-semibold text-ink-900 underline-offset-4 hover:underline">{{ $lead->phone }}</a></dd>
                    </div>
                    <div>
                        <dt class="text-[13px] text-ink-600">{{ __('affiliate_manage.lead.partner') }}</dt>
                        <dd class="text-ink-900">{{ $lead->affiliate?->user?->name }} <span class="text-ink-500">({{ $lead->affiliate?->code }})</span></dd>
                    </div>
                    <div>
                        <dt class="text-[13px] text-ink-600">{{ __('affiliate_manage.lead.sent') }}</dt>
                        <dd class="text-ink-900">{{ $lead->created_at->translatedFormat('j M Y, g:i a') }}</dd>
                    </div>
                    <div>
                        <dt class="text-[13px] text-ink-600">{{ __('affiliate_manage.lead.status') }}</dt>
                        <dd class="font-semibold text-ink-900">{{ __('affiliate.leads.statuses.'.$lead->status) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="{{ $card }}" aria-labelledby="lead-answers">
                <h2 id="lead-answers" class="font-display text-[17px] font-bold text-ink-950">{{ __('affiliate_manage.lead.answers') }}</h2>
                @if ($answers || $lead->interest || $lead->expected_on)
                    <dl class="mt-4 grid gap-4 text-[15px] sm:grid-cols-2">
                        @if ($lead->interest)
                            <div>
                                <dt class="text-[13px] text-ink-600">{{ $programme?->asks_course ? __('affiliate_manage.lead.department') : __('affiliate_manage.lead.legacy_interest') }}</dt>
                                <dd class="text-ink-900">{{ $lead->interest }}</dd>
                            </div>
                        @endif
                        @if ($lead->expected_on)
                            <div>
                                <dt class="text-[13px] text-ink-600">{{ __('affiliate_manage.lead.legacy_expected') }}</dt>
                                <dd class="text-ink-900">{{ $lead->expected_on->translatedFormat('j M Y') }}</dd>
                            </div>
                        @endif
                        @foreach ($answers as $answer)
                            <div @class(['sm:col-span-2' => $answer['type'] === 'textarea'])>
                                <dt class="text-[13px] text-ink-600">{{ $answer['label'] }}</dt>
                                <dd class="break-words text-ink-900">
                                    @if ($answer['url'])
                                        <a href="{{ $answer['url'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 font-semibold text-teal-800 underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-teal-600">
                                            <x-ui-icon name="document" class="size-4" /> {{ $answer['text'] }}
                                        </a>
                                    @else
                                        <span class="whitespace-pre-line">{{ $answer['text'] }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="mt-2 text-[15px] text-ink-600">{{ __('affiliate_manage.lead.no_answers') }}</p>
                @endif
            </section>
        </div>

        <aside class="grid content-start gap-4" aria-labelledby="lead-decide">
            <h2 id="lead-decide" class="sr-only">{{ __('affiliate_manage.lead.decide') }}</h2>
            @if ($open)
                <form method="POST" action="{{ route('expert.affiliate.leads.confirm', $lead) }}" class="{{ $card }} grid gap-4">
                    @csrf
                    <h3 class="font-display text-[17px] font-bold text-ink-950">{{ __('affiliate_manage.lead.confirm') }}</h3>
                    <label class="grid gap-1.5 text-[14px] font-semibold text-ink-800">
                        {{ $programme->confirmLabel() }}
                        <input name="confirmed_on" type="date" required value="{{ old('confirmed_on') }}" max="{{ now()->addYear()->toDateString() }}" class="{{ $input }}" @if ($confirmErrors->has('confirmed_on')) aria-invalid="true" @endif>
                        @if ($confirmErrors->has('confirmed_on'))<span class="text-[13px] font-medium text-rose-700">{{ $confirmErrors->first('confirmed_on') }}</span>@endif
                    </label>
                    @if ($programme->reward_minor === null)
                        <label class="grid gap-1.5 text-[14px] font-semibold text-ink-800">
                            {{ __('affiliate_manage.lead.reward') }}
                            <input name="reward" type="number" min="1" step="0.01" inputmode="decimal" required value="{{ old('reward') }}" class="{{ $input }}" @if ($confirmErrors->has('reward')) aria-invalid="true" @endif>
                            @if ($confirmErrors->has('reward'))<span class="text-[13px] font-medium text-rose-700">{{ $confirmErrors->first('reward') }}</span>@endif
                        </label>
                    @else
                        <p class="text-[15px] font-semibold text-ink-900">{{ __('affiliate_manage.lead.fixed_reward', ['amount' => Affiliate::money($programme->reward_minor)]) }}</p>
                    @endif
                    <p class="text-[13px] text-ink-600">{{ __('affiliate_manage.lead.confirm_hint') }}</p>
                    <button type="submit" class="{{ $button }} bg-teal-700 text-white hover:bg-teal-800">{{ __('affiliate_manage.lead.confirm') }}</button>
                </form>

                <form method="POST" action="{{ route('expert.affiliate.leads.reject', $lead) }}" class="{{ $card }} grid gap-4">
                    @csrf
                    <h3 class="font-display text-[17px] font-bold text-ink-950">{{ __('affiliate_manage.lead.reject') }}</h3>
                    <label class="grid gap-1.5 text-[14px] font-semibold text-ink-800">
                        {{ __('affiliate_manage.lead.reason') }}
                        <input name="reason" type="text" maxlength="255" required value="{{ old('reason') }}" class="{{ $input }}" @if ($rejectErrors->has('reason')) aria-invalid="true" @endif>
                        @if ($rejectErrors->has('reason'))<span class="text-[13px] font-medium text-rose-700">{{ $rejectErrors->first('reason') }}</span>@endif
                    </label>
                    <button type="submit" class="{{ $button }} border border-rose-300 text-rose-800 hover:bg-rose-50">{{ __('affiliate_manage.lead.reject') }}</button>
                </form>

                @if ($lead->status === AffiliateLead::PENDING)
                    <form method="POST" action="{{ route('expert.affiliate.leads.review', $lead) }}">
                        @csrf
                        <button type="submit" class="{{ $button }} w-full border border-ink-300 text-ink-800 hover:bg-ink-50">{{ __('affiliate_manage.lead.start_review') }}</button>
                    </form>
                @endif
            @else
                <div class="{{ $card }} grid gap-2 text-[15px]">
                    <h3 class="font-display text-[17px] font-bold text-ink-950">{{ __('affiliate_manage.lead.decided') }}</h3>
                    <p class="font-semibold text-ink-900">{{ __('affiliate.leads.statuses.'.$lead->status) }}</p>
                    @if ($lead->confirmed_on)<p class="text-ink-700">{{ $programme?->confirmLabel() }}: {{ $lead->confirmed_on->translatedFormat('j M Y') }}</p>@endif
                    @if ($lead->reward_minor)<p class="text-ink-700">{{ __('affiliate_manage.lead.reward_paid') }}: {{ Affiliate::money($lead->reward_minor) }}</p>@endif
                    @if ($lead->reason)<p class="text-ink-700">{{ $lead->reason }}</p>@endif
                </div>
            @endif
        </aside>
    </div>
</x-consultancy-dashboard>
