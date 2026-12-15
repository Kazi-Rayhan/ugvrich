@props(['profileUrl', 'profileLabel', 'logoutUrl', 'logoutLabel'])

<div class="account-menu relative z-20 shrink-0" @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) profileOpen = false" x-data="{ profileOpen: false }" @click.outside="profileOpen = false"
     @keydown.escape="if (profileOpen) { profileOpen = false; $refs.profileButton.focus() }">
    <button type="button" x-ref="profileButton" @click="profileOpen = ! profileOpen" :aria-expanded="profileOpen"
        aria-label="{{ $profileLabel }}" {{ $attributes->class(['account-trigger cursor-pointer']) }}>
        {{ $slot }}
        <x-ui-icon name="chevron-down" class="size-4 shrink-0" />
    </button>

    <div x-cloak x-show="profileOpen" x-transition.opacity.duration.150ms class="account-popover">
        <div class="account-identity">
            <strong>{{ auth()->user()->name }}</strong>
            <span>{{ auth()->user()->email }}</span>
        </div>
        <a href="{{ $profileUrl }}" class="account-row">
            <x-ui-icon name="user" class="size-4" />{{ $profileLabel }}
        </a>
        <x-portal-access dropdown />
        <form method="POST" action="{{ $logoutUrl }}" class="account-exit">
            @csrf
            <button type="submit" class="account-row">
                <x-ui-icon name="arrow-left" class="size-4" />{{ $logoutLabel }}
            </button>
        </form>
    </div>
</div>
