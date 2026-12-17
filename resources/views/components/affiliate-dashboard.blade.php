{{--
    The affiliate partner dashboard shell, built the same way as the expert
    dashboard (components/consultancy-dashboard): a sidebar on wide screens, a
    bottom bar on phones, the page title and language switch in the top bar.
--}}
@props(['page' => 'dashboard', 'title' => null, 'action' => null])

@php
    $links = [
        'dashboard' => ['affiliate.dashboard', 'grid'],
        'programmes' => ['affiliate.programmes.index', 'sparkles'],
        'leads' => ['affiliate.leads.index', 'users'],
        'wallet' => ['affiliate.wallet', 'wallet'],
        'profile' => ['affiliate.profile', 'user'],
    ];
    $user = auth()->user();
    $pageTitle = $title ?? __('affiliate.dashboard.nav.'.$page);
    $initials = mb_strtoupper(collect(preg_split('/\s+/u', trim($user->name)) ?: [])->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    $localPath = preg_replace('#^en/#', '', request()->path());
    $linkClasses = 'group flex items-center gap-2.5 rounded-lg px-3 py-2 text-[14px] font-medium text-ink-700 hover:bg-ink-50 focus-visible:outline-2 focus-visible:outline-brand-600 aria-[current=page]:bg-brand-50 aria-[current=page]:font-semibold aria-[current=page]:text-brand-800';
    $phone = $site->get('contact_phone');
    $email = $site->get('contact_email');
@endphp

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $pageTitle }} | UGV RICH</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png" sizes="64x64">
    {{ Vite::fonts(['plus-jakarta-sans', 'inter', 'noto-sans-bengali']) }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .aff-mobile-nav, .aff-mobile-mark { display: none; }
        @media (max-width: 63.999rem) {
            .aff-shell { --aff-nav-height: calc(4.5rem + env(safe-area-inset-bottom)); }
            .aff-sidebar { display: none; }
            .aff-main { padding-bottom: var(--aff-nav-height); }
            .aff-mobile-mark { display: block; width: 28px; height: 28px; object-fit: contain; }
            .aff-mobile-nav {
                display: grid; grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr); gap: 2px;
                position: fixed; z-index: 40; inset: auto 0 0; min-height: var(--aff-nav-height);
                padding: 5px max(8px, env(safe-area-inset-right)) calc(5px + env(safe-area-inset-bottom)) max(8px, env(safe-area-inset-left));
                background: #fff; border-top: 1px solid #dce5ec;
            }
            .aff-nav-item {
                min-height: 52px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px;
                padding: 3px 1px; border-radius: 9px; color: #46596d; font-size: .69rem; font-weight: 650; line-height: 1.15; text-align: center;
            }
            .aff-nav-item svg { display: block; width: 19px; height: 19px; }
            .aff-nav-icon { display: grid; place-items: center; width: 44px; height: 26px; border-radius: 20px; }
            .aff-nav-item:hover, .aff-nav-item[aria-current="page"] { color: #275727; }
            .aff-nav-item[aria-current="page"] .aff-nav-icon { background: #ddeeda; }
            .aff-nav-item:focus-visible { outline: 2px solid #316d31; outline-offset: 1px; }
        }
    </style>
</head>
<body class="portal-shell min-h-screen bg-[#f4f7fa] font-sans text-ink-900 antialiased">
    <div class="aff-shell grid min-h-screen lg:grid-cols-[15.5rem_minmax(0,1fr)] xl:grid-cols-[17rem_minmax(0,1fr)]">
        <aside class="aff-sidebar flex min-w-0 flex-col bg-navy-800 px-4 py-4 text-white lg:sticky lg:top-0 lg:h-svh lg:overflow-y-auto lg:px-5 lg:py-6">
            <a href="{{ route('affiliate.dashboard') }}" class="flex items-center gap-3 rounded-xl px-1.5 py-1 focus-visible:outline-2 focus-visible:outline-gold-300">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white p-2">
                    <img src="{{ asset('media/logo-mark.png') }}" alt="" width="256" height="249" class="size-full object-contain">
                </span>
                <span class="min-w-0">
                    <span class="block font-display text-[14.5px] font-bold leading-tight">UGV RICH</span>
                    <span class="mt-1 block text-[12px] leading-normal text-navy-200">{{ __('affiliate.dashboard.brand') }}</span>
                </span>
            </a>

            <nav class="mt-8 space-y-1" aria-label="{{ __('affiliate.dashboard.navigation') }}">
                @foreach ($links as $key => [$route, $icon])
                    <a href="{{ route($route) }}" @if ($page === $key) aria-current="page" @endif
                       class="group flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-[14px] font-medium text-navy-100 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-gold-300 aria-[current=page]:bg-white/12 aria-[current=page]:font-semibold aria-[current=page]:text-white">
                        <x-ui-icon :name="$icon" class="size-[18px] shrink-0 text-navy-200 group-aria-[current=page]:text-gold-300" />
                        {{ __('affiliate.dashboard.nav.'.$key) }}
                    </a>
                @endforeach
            </nav>

            <div class="mt-auto space-y-3 pt-6">
                <div class="rounded-xl bg-brand-800 p-4 text-[13.5px] leading-relaxed">
                    <p class="font-semibold">{{ __('affiliate.dashboard.help') }}</p>
                    <p class="mt-1 text-brand-100">{{ __('affiliate.dashboard.help_body') }}</p>
                    @if ($phone)
                        <a class="mt-1 block font-semibold underline-offset-4 hover:underline" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a>
                    @endif
                    @if ($email)
                        <a class="block break-all text-brand-100 underline-offset-4 hover:underline" href="mailto:{{ $email }}">{{ $email }}</a>
                    @endif
                </div>
                <form method="POST" action="{{ route('affiliate.logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full cursor-pointer items-center gap-2 rounded-xl px-3 py-2 text-[13.5px] font-medium text-navy-100 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-gold-300">
                        <x-ui-icon name="arrow-left" class="size-4" />
                        {{ __('affiliate.dashboard.sign_out') }}
                    </button>
                </form>
            </div>
        </aside>

        <main class="aff-main min-w-0">
            <header class="border-b border-ink-200 bg-white pt-[env(safe-area-inset-top)]">
                <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-5 py-4 sm:px-8 xl:px-10">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <img src="{{ asset('media/logo-mark.png') }}" alt="" width="28" height="28" class="aff-mobile-mark shrink-0">
                        <h1 class="truncate font-display text-[18px] font-bold text-ink-950 sm:text-[21px]">{{ $pageTitle }}</h1>
                    </div>
                    <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                        {{ $action }}
                        <a class="rounded-lg border border-ink-200 px-3 py-1.5 text-[13px] font-semibold text-ink-700 hover:bg-ink-50 focus-visible:outline-2 focus-visible:outline-brand-600"
                           lang="{{ app()->isLocale('bn') ? 'en' : 'bn' }}" href="{{ url((app()->isLocale('bn') ? '/en/' : '/').$localPath) }}">{{ __('affiliate.dashboard.language') }}</a>
                        <x-portal-profile-menu :profile-url="route('affiliate.profile')" :profile-label="__('affiliate.dashboard.nav.profile')"
                            :logout-url="route('affiliate.logout')" :logout-label="__('affiliate.dashboard.sign_out')">
                            <span class="account-initials bg-gold-300 text-navy-800">{{ $initials }}</span>
                        </x-portal-profile-menu>
                    </div>
                </div>
            </header>

            <div class="mx-auto max-w-7xl space-y-6 px-5 py-6 sm:px-8 sm:py-8 xl:px-10">
                @if (session('status'))
                    <p role="status" class="rounded-xl border border-brand-200 bg-brand-50 p-4 text-sm text-brand-900">{{ session('status') }}</p>
                @endif
                @if (session('error'))
                    <p role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-900">{{ session('error') }}</p>
                @endif
                @php($partner = auth()->user()?->affiliate)
                @if ($partner && $page !== 'profile' && ($reason = $partner->cannotSendReason()))
                    <div class="flex flex-col gap-3 rounded-2xl border border-gold-300 bg-gold-50 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                        <p class="flex items-start gap-3 text-[15px] text-ink-800">
                            <x-ui-icon name="user" class="mt-0.5 size-5 shrink-0 text-gold-700" /> {{ $reason }}
                        </p>
                        @unless ($partner->isBlocked())
                            <a href="{{ route('affiliate.profile') }}" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-navy-800 px-5 text-[15px] font-bold text-white hover:bg-navy-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">{{ __('affiliate.pr.complete') }}</a>
                        @endunless
                    </div>
                @endif
                {{ $slot }}
            </div>
        </main>

        <nav class="aff-mobile-nav" aria-label="{{ __('affiliate.dashboard.navigation') }}">
            @foreach ($links as $key => [$route, $icon])
                <a class="aff-nav-item" href="{{ route($route) }}" @if ($page === $key) aria-current="page" @endif>
                    <span class="aff-nav-icon"><x-ui-icon :name="$icon" /></span>
                    <span>{{ __('affiliate.dashboard.nav.'.$key) }}</span>
                </a>
            @endforeach
        </nav>
    </div>
</body>
</html>
