@php
    $field = 'w-full min-h-11 rounded-lg border border-ink-300 bg-white px-3 text-[15px] text-ink-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-600 aria-invalid:border-rose-500 disabled:cursor-not-allowed disabled:bg-ink-50 disabled:text-ink-600';
    $profile = $errors->getBag('profile');
    $password = $errors->getBag('password');
@endphp

<x-affiliate-dashboard page="profile">
    <div class="grid grid-cols-[minmax(0,1fr)] gap-5 lg:grid-cols-2">
        <form method="POST" action="{{ route('affiliate.profile.update') }}" class="space-y-4 rounded-2xl border border-ink-200 bg-white p-5 sm:p-6">
            @csrf @method('PUT')
            <h2 class="font-display text-[17px] font-bold">{{ __('affiliate.profile.details') }}</h2>
            @foreach (['name' => [old('name', $user->name), 'text', 'name'], 'phone' => [old('phone', $affiliate->phone), 'tel', 'tel']] as $name => [$value, $type, $auto])
                <label class="grid gap-1.5 text-[14px] font-semibold">
                    {{ __('affiliate.profile.'.$name) }}
                    <input name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $auto }}" required value="{{ $value }}" class="{{ $field }}" @if ($profile->has($name)) aria-invalid="true" @endif>
                    @if ($profile->has($name))<span class="text-[13px] font-medium text-rose-700">{{ $profile->first($name) }}</span>@endif
                </label>
            @endforeach
            <label class="grid gap-1.5 text-[14px] font-semibold">
                {{ __('affiliate.profile.email') }}
                <input type="email" value="{{ $user->email }}" disabled class="{{ $field }}">
            </label>
            <label class="grid gap-1.5 text-[14px] font-semibold">
                {{ __('affiliate.profile.code') }}
                <input type="text" value="{{ $affiliate->code }}" disabled class="{{ $field }} font-mono">
            </label>
            <button type="submit" class="min-h-11 cursor-pointer rounded-lg bg-navy-800 px-5 text-[15px] font-bold text-white hover:bg-navy-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">{{ __('affiliate.profile.save') }}</button>
        </form>

        <div class="space-y-5">
            <form method="POST" action="{{ route('affiliate.profile.password') }}" class="space-y-4 rounded-2xl border border-ink-200 bg-white p-5 sm:p-6">
                @csrf @method('PUT')
                <h2 class="font-display text-[17px] font-bold">{{ __('affiliate.profile.password') }}</h2>
                @foreach (['current_password' => ['current', 'current-password'], 'password' => ['new', 'new-password'], 'password_confirmation' => ['confirm', 'new-password']] as $name => [$label, $auto])
                    <label class="grid gap-1.5 text-[14px] font-semibold">
                        {{ __('affiliate.profile.'.$label) }}
                        <input name="{{ $name }}" type="password" autocomplete="{{ $auto }}" required class="{{ $field }}" @if ($password->has($name)) aria-invalid="true" @endif>
                        @if ($password->has($name))<span class="text-[13px] font-medium text-rose-700">{{ $password->first($name) }}</span>@endif
                    </label>
                @endforeach
                <button type="submit" class="min-h-11 cursor-pointer rounded-lg border border-navy-700 px-5 text-[15px] font-bold text-navy-800 hover:bg-navy-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">{{ __('affiliate.profile.password_save') }}</button>
            </form>

            <form method="POST" action="{{ route('affiliate.logout') }}" class="lg:hidden">
                @csrf
                <button type="submit" class="flex min-h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-ink-300 bg-white px-5 text-[15px] font-semibold text-ink-700 hover:bg-ink-50">
                    <x-ui-icon name="arrow-left" class="size-4" /> {{ __('affiliate.dashboard.sign_out') }}
                </button>
            </form>
        </div>
    </div>

    <x-portal-access dropdown />
</x-affiliate-dashboard>
