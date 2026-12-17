@php
    $field = 'w-full min-h-11 rounded-lg border border-ink-300 bg-white px-3 text-[15px] text-ink-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-600 aria-invalid:border-rose-500';
    $password = $errors->getBag('password');
@endphp

<x-affiliate-dashboard page="profile" :title="__('affiliate.profile.password')">
    <a href="{{ route('affiliate.profile') }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-brand-700 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
        <x-ui-icon name="arrow-left" class="size-4" /> {{ __('affiliate.profile.back') }}
    </a>

    <form method="POST" action="{{ route('affiliate.profile.password') }}" class="max-w-xl space-y-4 rounded-2xl border border-ink-200 bg-white p-5 sm:p-6">
        @csrf @method('PUT')
        <div class="flex items-center gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-navy-50 text-navy-800"><x-ui-icon name="key" class="size-5" /></span>
            <div class="min-w-0">
                <h2 class="font-display text-[17px] font-bold">{{ __('affiliate.profile.password') }}</h2>
                <p class="text-[13px] text-ink-600">{{ __('affiliate.profile.security_lede') }}</p>
            </div>
        </div>
        <input type="text" name="username" value="{{ $user->email }}" autocomplete="username" class="sr-only" tabindex="-1" aria-hidden="true" readonly>
        @foreach (['current_password' => ['current', 'current-password'], 'password' => ['new', 'new-password'], 'password_confirmation' => ['confirm', 'new-password']] as $name => [$text, $auto])
            <label class="grid gap-1.5 text-[14px] font-semibold text-ink-900">
                {{ __('affiliate.profile.'.$text) }}
                <input name="{{ $name }}" type="password" autocomplete="{{ $auto }}" required class="{{ $field }}" @if ($password->has($name)) aria-invalid="true" @endif>
                @if ($password->has($name))<span class="text-[13px] font-medium text-rose-700">{{ $password->first($name) }}</span>@endif
            </label>
        @endforeach
        <button type="submit" class="min-h-11 cursor-pointer rounded-lg bg-navy-800 px-6 text-[15px] font-bold text-white shadow-sm hover:bg-navy-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">{{ __('affiliate.profile.password_save') }}</button>
    </form>
</x-affiliate-dashboard>
