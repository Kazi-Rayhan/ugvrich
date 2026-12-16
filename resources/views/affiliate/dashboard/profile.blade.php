@php
    use App\Models\Affiliate;
    use App\Models\AffiliateWithdrawal;

    $field = 'w-full min-h-11 rounded-lg border border-ink-300 bg-white px-3 text-[15px] text-ink-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-600 aria-invalid:border-rose-500 disabled:cursor-not-allowed disabled:bg-ink-50 disabled:text-ink-600';
    $label = 'grid content-start gap-1.5 text-[14px] font-semibold text-ink-900';
    $error = 'text-[13px] font-medium text-rose-700';
    $card = 'rounded-2xl border border-ink-200 bg-white p-5 sm:p-6';
    $tile = 'flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border border-ink-300 bg-white px-3.5 text-[15px] font-medium text-ink-800 hover:border-ink-400 has-checked:border-brand-600 has-checked:bg-brand-50 has-checked:text-ink-950 has-checked:ring-1 has-checked:ring-brand-600 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand-600';
    $profile = $errors->getBag('profile');

    $initials = collect(preg_split('/\s+/u', trim((string) $user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $state = match (true) {
        $affiliate->isBlocked() => 'blocked',
        $affiliate->isVerified() => 'verified',
        default => 'waiting',
    };
    $wallet = $affiliate->payout_number
        ? (AffiliateWithdrawal::LABELS[$affiliate->payout_method] ?? $affiliate->payout_method).' ••'.Affiliate::digits(substr($affiliate->payout_number, -4))
        : null;
    $type = old('participant_type', $affiliate->participant_type);
    $method = old('payout_method', $affiliate->payout_method);
    $typeIcons = ['student' => 'academic', 'staff' => 'briefcase', 'outsider' => 'users'];
@endphp

<x-affiliate-dashboard page="profile">
    {{-- Details missing: the rest of the dashboard waits for them (EnsurePrDetails). --}}
    @unless ($affiliate->isComplete())
        <div @class(['flex items-start gap-3 rounded-2xl border p-4 sm:p-5', 'border-gold-400 bg-gold-100' => session('pr_required'), 'border-gold-300 bg-gold-100/60' => ! session('pr_required')]) role="{{ session('pr_required') ? 'alert' : 'status' }}">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-gold-400 text-navy-900"><x-ui-icon name="user" class="size-5" /></span>
            <div class="min-w-0">
                @if (($joinedHow = session('affiliate_joined')) && trans()->has('affiliate.dashboard.welcome_new.'.$joinedHow))
                    <p class="mb-1 text-[14px] font-semibold text-brand-800">{{ __('affiliate.dashboard.welcome_new.'.$joinedHow) }}</p>
                @endif
                <p class="font-display text-[16px] font-bold text-ink-950">{{ __('affiliate.profile.required_title') }}</p>
                <p class="mt-0.5 text-[14px] text-ink-700">{{ __('affiliate.profile.required') }}</p>
            </div>
        </div>
    @endunless

    {{-- Who the PR is at a glance: name, PR ID to share, standing and wallet. --}}
    <section class="relative overflow-hidden rounded-2xl bg-navy-900 p-5 text-white sm:p-6" aria-labelledby="profile-name">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            <span class="grid size-16 shrink-0 place-items-center rounded-2xl bg-gold-400 font-display text-[22px] font-bold text-navy-900" aria-hidden="true">{{ $initials }}</span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="profile-name" class="font-display text-[22px] font-bold leading-tight text-white">{{ $user->name }}</h2>
                    <span @class(['inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[12px] font-semibold',
                        'bg-brand-100 text-brand-800' => $state === 'verified',
                        'bg-rose-100 text-rose-800' => $state === 'blocked',
                        'bg-gold-100 text-gold-700' => $state === 'waiting'])>
                        <x-ui-icon :name="$state === 'verified' ? 'check' : ($state === 'blocked' ? 'x' : 'clock')" class="size-3.5" />
                        {{ $affiliate->verificationLabel() }}
                    </span>
                </div>
                <p class="mt-1 truncate text-[14px] text-navy-200">{{ $user->email }}</p>
                <p class="mt-0.5 text-[13px] text-navy-300">{{ __('affiliate.profile.since', ['date' => Affiliate::date($affiliate->created_at)]) }}</p>
            </div>
            <dl class="grid shrink-0 gap-3 min-[30rem]:grid-cols-2">
                <div class="rounded-xl bg-white/10 px-4 py-3">
                    <dt class="text-[12px] text-navy-200">{{ __('affiliate.pr.id') }}</dt>
                    <dd class="mt-0.5 flex items-center justify-between gap-3">
                        <span class="font-mono text-[15px] font-bold whitespace-nowrap" data-copy-source>{{ $affiliate->code }}</span>
                        <button type="button" data-copy data-copied="{{ __('affiliate.profile.copied') }}"
                                class="cursor-pointer rounded-md bg-white/15 px-2 py-0.5 text-[12px] font-semibold text-white hover:bg-white/25 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-300">{{ __('affiliate.profile.copy') }}</button>
                    </dd>
                </div>
                <div class="rounded-xl bg-white/10 px-4 py-3">
                    <dt class="text-[12px] text-navy-200">{{ __('affiliate.profile.payout_heading') }}</dt>
                    <dd class="mt-0.5 text-[15px] font-bold whitespace-nowrap">{{ $wallet ?? '—' }}</dd>
                </div>
            </dl>
        </div>
    </section>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(18rem,1fr)]">
        <form method="POST" action="{{ route('affiliate.profile.update') }}" class="space-y-5">
            @csrf @method('PUT')

            {{-- How RICH reaches the PR. --}}
            <section class="{{ $card }} space-y-4" aria-labelledby="details-title">
                <div>
                    <h3 id="details-title" class="font-display text-[17px] font-bold">{{ __('affiliate.profile.details') }}</h3>
                    <p class="mt-0.5 text-[14px] text-ink-600">{{ __('affiliate.profile.personal_lede') }}</p>
                </div>
                <label class="{{ $label }}">
                    {{ __('affiliate.profile.name') }}
                    <input name="name" type="text" autocomplete="name" required value="{{ old('name', $user->name) }}" class="{{ $field }}" @if ($profile->has('name')) aria-invalid="true" @endif>
                    @if ($profile->has('name'))<span class="{{ $error }}">{{ $profile->first('name') }}</span>@endif
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="{{ $label }}">
                        {{ __('affiliate.profile.phone') }}
                        <input name="phone" type="tel" autocomplete="tel" required value="{{ old('phone', $affiliate->phone) }}" class="{{ $field }}" @if ($profile->has('phone')) aria-invalid="true" @endif>
                        @if ($profile->has('phone'))<span class="{{ $error }}">{{ $profile->first('phone') }}</span>@endif
                    </label>
                    <label class="{{ $label }}">
                        {{ __('affiliate.profile.email') }}
                        <input type="email" value="{{ $user->email }}" disabled class="{{ $field }}">
                    </label>
                </div>
            </section>

            {{-- PR details (proposal 6.1): who they are and the ID that proves it. --}}
            <section class="{{ $card }} space-y-4" aria-labelledby="identity-title" data-pr-details>
                <div>
                    <h3 id="identity-title" class="font-display text-[17px] font-bold">{{ __('affiliate.profile.identity_heading') }}</h3>
                    <p class="mt-0.5 text-[14px] text-ink-600">{{ __('affiliate.profile.identity_lede') }}</p>
                </div>
                <fieldset>
                    <legend class="mb-1.5 text-[14px] font-semibold text-ink-900">{{ __('affiliate.pr.type') }}</legend>
                    <div class="grid gap-2 sm:grid-cols-3">
                        @foreach (Affiliate::TYPES as $option)
                            <label class="{{ $tile }}">
                                <input type="radio" name="participant_type" value="{{ $option }}" required class="peer sr-only" @checked($type === $option)
                                       data-identity-label="{{ __('affiliate.pr.identity.'.$option) }}">
                                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-ink-100 text-ink-600 peer-checked:bg-brand-600 peer-checked:text-white"><x-ui-icon :name="$typeIcons[$option] ?? 'user'" class="size-4" /></span>
                                <span class="leading-snug">{{ __('affiliate.pr.types.'.$option) }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if ($profile->has('participant_type'))<span class="{{ $error }}">{{ $profile->first('participant_type') }}</span>@endif
                </fieldset>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="{{ $label }}">
                        <span data-identity-text>{{ $type ? __('affiliate.pr.identity.'.$type) : __('affiliate.pr.identity_any') }}</span>
                        <input name="identity_number" type="text" autocomplete="off" required maxlength="40" value="{{ old('identity_number', $affiliate->identity_number) }}" class="{{ $field }}" @if ($profile->has('identity_number')) aria-invalid="true" @endif>
                        @if ($profile->has('identity_number'))<span class="{{ $error }}">{{ $profile->first('identity_number') }}</span>@endif
                    </label>
                    <label class="{{ $label }}">
                        {{ __('affiliate.pr.date_of_birth') }}
                        <input name="date_of_birth" type="date" autocomplete="bday" required max="{{ now()->subYears(Affiliate::MINIMUM_AGE)->toDateString() }}" value="{{ old('date_of_birth', $affiliate->date_of_birth?->toDateString()) }}" class="{{ $field }}" @if ($profile->has('date_of_birth')) aria-invalid="true" @endif>
                        @if ($profile->has('date_of_birth'))<span class="{{ $error }}">{{ $profile->first('date_of_birth') }}</span>@endif
                    </label>
                </div>
                <label class="{{ $label }}">
                    {{ __('affiliate.pr.address') }}
                    <textarea name="address" rows="2" autocomplete="street-address" required maxlength="255" class="{{ $field }} py-2" @if ($profile->has('address')) aria-invalid="true" @endif>{{ old('address', $affiliate->address) }}</textarea>
                    @if ($profile->has('address'))<span class="{{ $error }}">{{ $profile->first('address') }}</span>@endif
                </label>
            </section>

            {{-- Where the money goes: bKash or Nagad only. --}}
            <section class="{{ $card }} space-y-4" aria-labelledby="payout-title">
                <div>
                    <h3 id="payout-title" class="font-display text-[17px] font-bold">{{ __('affiliate.profile.payout_heading') }}</h3>
                    <p class="mt-0.5 text-[14px] text-ink-600">{{ __('affiliate.profile.payout_lede') }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)]">
                    <fieldset>
                        <legend class="mb-1.5 text-[14px] font-semibold text-ink-900">{{ __('affiliate.pr.payout_method') }}</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (Affiliate::PAYOUT_METHODS as $option)
                                <label class="{{ $tile }}">
                                    <input type="radio" name="payout_method" value="{{ $option }}" required class="peer sr-only" @checked($method === $option)>
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-ink-100 text-ink-600 peer-checked:bg-brand-600 peer-checked:text-white"><x-ui-icon name="wallet" class="size-4" /></span>
                                    {{ AffiliateWithdrawal::LABELS[$option] ?? $option }}
                                </label>
                            @endforeach
                        </div>
                        @if ($profile->has('payout_method'))<span class="{{ $error }}">{{ $profile->first('payout_method') }}</span>@endif
                    </fieldset>
                    <label class="{{ $label }}">
                        {{ __('affiliate.pr.payout_number') }}
                        <input name="payout_number" type="tel" inputmode="numeric" autocomplete="tel" required value="{{ old('payout_number', $affiliate->payout_number) }}" class="{{ $field }}" @if ($profile->has('payout_number')) aria-invalid="true" @endif>
                        <span class="text-[13px] font-normal text-ink-600">{{ __('affiliate.pr.payout_hint') }}</span>
                        @if ($profile->has('payout_number'))<span class="{{ $error }}">{{ $profile->first('payout_number') }}</span>@endif
                    </label>
                </div>
            </section>

            {{-- The terms once, then save. --}}
            <div class="{{ $card }} space-y-4">
                @if ($affiliate->agreed_at)
                    <p class="flex items-center gap-2 text-[14px] text-ink-600"><x-ui-icon name="check" class="size-4 text-brand-700" /> {{ __('affiliate.pr.agreed_on', ['date' => Affiliate::date($affiliate->agreed_at)]) }}</p>
                @else
                    <label class="flex items-start gap-3 rounded-xl border border-gold-300 bg-gold-100/60 p-3.5 text-[14px] text-ink-800">
                        <input type="checkbox" name="agree" value="1" required class="mt-0.5 size-4 shrink-0 accent-brand-600" @checked(old('agree'))>
                        <span>{{ __('affiliate.pr.agree') }} <a href="{{ route('affiliate.programmes.show', 'admission-ambassador') }}#conduct" target="_blank" class="font-semibold text-brand-700 underline underline-offset-2">{{ __('affiliate.pr.read_terms') }}</a></span>
                    </label>
                    @if ($profile->has('agree'))<span class="{{ $error }}">{{ $profile->first('agree') }}</span>@endif
                @endif
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-[13px] text-ink-600">{{ __('affiliate.profile.save_note') }}</p>
                    <button type="submit" class="inline-flex min-h-11 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-navy-800 px-6 text-[15px] font-bold text-white shadow-sm hover:bg-navy-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                        <x-ui-icon name="check" class="size-4" /> {{ __('affiliate.profile.save') }}
                    </button>
                </div>
            </div>
        </form>

        <div class="h-fit space-y-5 lg:sticky lg:top-6">
            {{-- Where the PR stands with RICH. --}}
            <section class="{{ $card }}" aria-labelledby="status-title">
                <div class="flex items-center gap-3">
                    <span @class(['grid size-10 shrink-0 place-items-center rounded-xl',
                        'bg-brand-100 text-brand-800' => $state === 'verified',
                        'bg-rose-100 text-rose-800' => $state === 'blocked',
                        'bg-gold-100 text-gold-700' => $state === 'waiting'])><x-ui-icon name="shield" class="size-5" /></span>
                    <div class="min-w-0">
                        <h3 id="status-title" class="font-display text-[16px] font-bold">{{ __('affiliate.profile.status_heading') }}</h3>
                        <p class="text-[14px] font-semibold text-ink-700">{{ $affiliate->verificationLabel() }}</p>
                    </div>
                </div>
                <p class="mt-3 text-[14px] text-ink-600">{{ match (true) {
                    $state === 'blocked' => __('affiliate.pr.blocked'),
                    ! $affiliate->isComplete() => __('affiliate.pr.incomplete'),
                    default => __('affiliate.profile.status_note.'.$state),
                } }}</p>
            </section>

            {{-- The password has its own screen. --}}
            <section class="{{ $card }}" aria-labelledby="security-title">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-navy-50 text-navy-800"><x-ui-icon name="key" class="size-5" /></span>
                    <div class="min-w-0">
                        <h3 id="security-title" class="font-display text-[16px] font-bold">{{ __('affiliate.profile.security') }}</h3>
                        <p class="text-[13px] text-ink-600">{{ __('affiliate.profile.security_lede') }}</p>
                    </div>
                </div>
                <a href="{{ route('affiliate.password') }}" class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-navy-700 px-5 text-[15px] font-bold text-navy-800 hover:bg-navy-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                    {{ __('affiliate.profile.security_change') }} <x-ui-icon name="arrow-right" class="size-4" />
                </a>
            </section>

            <form method="POST" action="{{ route('affiliate.logout') }}" class="lg:hidden">
                @csrf
                <button type="submit" class="flex min-h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-ink-300 bg-white px-5 text-[15px] font-semibold text-ink-700 hover:bg-ink-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                    <x-ui-icon name="arrow-left" class="size-4" /> {{ __('affiliate.dashboard.sign_out') }}
                </button>
            </form>
        </div>
    </div>

    <script>
        // The ID field is named for the participant type: student ID, employee ID, or NID.
        document.querySelectorAll('[data-pr-details]').forEach((box) => {
            const text = box.querySelector('[data-identity-text]');
            box.querySelectorAll('[data-identity-label]').forEach((radio) => radio.addEventListener('change', () => { text.textContent = radio.dataset.identityLabel; }));
        });
        // Copy the PR ID, and say so on the button for a moment.
        document.querySelectorAll('[data-copy]').forEach((button) => button.addEventListener('click', async () => {
            const code = button.closest('dd').querySelector('[data-copy-source]').textContent.trim();
            try { await navigator.clipboard.writeText(code); } catch { return; }
            const label = button.textContent;
            button.textContent = button.dataset.copied;
            setTimeout(() => { button.textContent = label; }, 1600);
        }));
    </script>

    <x-portal-access dropdown />
</x-affiliate-dashboard>
