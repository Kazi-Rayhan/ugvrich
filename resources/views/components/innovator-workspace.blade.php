@props(['user', 'section' => 'ideas', 'title' => null, 'home' => null, 'navigation' => null, 'profileUrl' => null, 'submitIdea' => null, 'notificationCount' => null])

@php
    $title ??= __('innovator.portal');
    $submitIdea ??= true;
    $home ??= route('innovator.dashboard');
    $profileUrl ??= route('innovator.profile');
    $navigation ??= [
        ['dashboard', route('innovator.dashboard'), 'chart', __('innovator.overview.heading')],
        ...($section === 'policies' ? [['policies', route('innovator.policies.show'), 'document', __('innovator.policy_review.title')]] : []),
        ['ideas', route('innovator.ideas.index'), 'lightbulb', __('innovator.ideas_title')],
        ['notifications', route('innovator.notifications'), 'bell', __('innovator.membership.notifications')],
        ['profile', route('innovator.profile'), 'users', __('innovator.workspace.profile')],
        ['security', route('innovator.security'), 'shield', __('innovator.workspace.security')],
    ];
    $location = $section === 'submit'
        ? __('site.actions.submit_idea')
        : (collect($navigation)->first(fn ($entry) => $entry[0] === $section)[3] ?? $title);
@endphp
<x-layouts.app :title="$title" workspace>
    <section class="innovator-workspace" x-data="{ menuOpen: false }" @keydown.escape.window="if (menuOpen) { menuOpen = false; $refs.mobileMenu.focus() }">
        <div class="innovator-frame">
            <aside id="innovator-sidebar" class="innovator-rail" :class="{ 'is-open': menuOpen }">
                <a href="{{ $home }}" class="innovator-identity">
                    <span class="innovator-avatar"><x-ui-icon name="lightbulb" class="size-5" /></span>
                    <div class="min-w-0">
                        <p class="truncate font-semibold !text-white">{{ $site->name() }}</p>
                        <p class="truncate text-xs text-white/65">{{ $title }}</p>
                    </div>
                </a>
                <nav aria-label="{{ $title }}" class="innovator-nav">
                    @foreach ($navigation as [$key, $url, $icon, $label])
                        <a href="{{ $url }}" @if($section === $key) aria-current="page" @endif @click="menuOpen = false"
                           class="innovator-nav-link">
                            <x-ui-icon :name="$icon" class="size-4" />{{ $label }}
                        </a>
                    @endforeach
                </nav>

                <form method="POST" action="{{ route('innovator.logout') }}" class="innovator-logout">
                    @csrf
                    <a href="{{ route('home') }}" class="innovator-nav-link"><x-ui-icon name="globe" class="size-4" />{{ __('innovator.back_to_site') }}</a>
                    <button class="innovator-nav-link w-full cursor-pointer">
                        <x-ui-icon name="arrow-left" class="size-4" />{{ __('innovator.logout') }}
                    </button>
                </form>
            </aside>

            <div class="innovator-main">
                <header class="innovator-topbar">
                    <p class="innovator-location"><span>{{ $title }}</span><span aria-hidden="true">/</span><strong>{{ $location }}</strong></p>
                    <div class="innovator-topbar-actions">
                        <x-language-switch class="innovator-language" />
                        @if ($notificationCount !== null)
                            <a class="innovator-notification-bell" href="{{ route('innovator.notifications') }}"
                               aria-label="{{ $notificationCount ? trans_choice('innovator.inbox.unread', $notificationCount) : __('innovator.membership.notifications') }}"
                               @if ($section === 'notifications') aria-current="page" @endif>
                                <x-ui-icon name="bell" class="size-5" />
                                @if ($notificationCount)
                                    <span aria-hidden="true">{{ $notificationCount > 99 ? '99+' : \App\Support\Numerals::localize((string) $notificationCount) }}</span>
                                @endif
                            </a>
                        @endif
                        @if ($submitIdea && $site->ideasOpen())
                            <a href="{{ route('innovator.ideas.create') }}" class="innovator-new-idea" @if ($section === 'submit') aria-current="page" @endif><x-ui-icon name="plus" class="size-4" />{{ __('innovator.submit_another') }}</a>
                        @endif
                        <x-portal-profile-menu :logout-url="route('innovator.logout')" :logout-label="__('innovator.logout')"
                    :profile-url="$profileUrl" :profile-label="__('innovator.workspace.profile')" class="innovator-account">
                            <span class="innovator-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            <span class="hidden truncate sm:block" style="max-width: 150px">{{ $user->name }}</span>
                        </x-portal-profile-menu>
                    </div>
                </header>
                <div @class(['innovator-content', 'innovator-content-submit' => $section === 'submit'])>
                @if (session('saved'))
                    <p role="status" class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800">{{ session('saved') }}</p>
                @endif
                @if ($errors->any())
                    <ul role="alert" class="list-disc rounded-xl border border-red-200 bg-red-50 py-3 pl-8 text-sm text-red-800">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
                {{ $slot }}
                </div>
            </div>
        </div>
        <nav class="innovator-bottom-nav" aria-label="{{ $title }}">
            @foreach (collect($navigation)->reject(fn ($entry) => $entry[0] === 'notifications')->take(3) as [$key, $url, $icon, $label])
                <a href="{{ $url }}" @if($section === $key) aria-current="page" @endif @click="menuOpen = false">
                    <x-ui-icon :name="$icon" class="size-5" /><span>{{ $label }}</span>
                </a>
            @endforeach
            <button type="button" x-ref="mobileMenu" aria-controls="innovator-sidebar" :aria-expanded="menuOpen" @click="menuOpen = !menuOpen; if (menuOpen) $nextTick(() => document.getElementById('innovator-sidebar').querySelector('a').focus())">
                <x-ui-icon name="grid" class="size-5" /><span>{{ __('innovator.workspace.menu') }}</span>
            </button>
        </nav>
    </section>
</x-layouts.app>
