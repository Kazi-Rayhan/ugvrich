@props(['profileUrl', 'profileLabel'])

<div class="relative z-20 shrink-0" x-data="{ profileOpen: false }" @click.outside="profileOpen = false"
     @keydown.escape="if (profileOpen) { profileOpen = false; $refs.profileButton.focus() }">
    <button type="button" x-ref="profileButton" @click="profileOpen = ! profileOpen" :aria-expanded="profileOpen"
        aria-label="{{ $profileLabel }}" {{ $attributes->class(['cursor-pointer']) }}>
        {{ $slot }}
        <x-ui-icon name="chevron-down" class="size-4 shrink-0" />
    </button>

    <div x-cloak x-show="profileOpen" class="absolute end-0 top-full mt-2 w-64 rounded-xl border border-ink-200 bg-white p-2 text-sm text-ink-700 shadow-lg">
        <a href="{{ $profileUrl }}" class="flex items-center gap-2 rounded-lg px-3 py-2 font-semibold hover:bg-ink-50">
            <x-ui-icon name="user" class="size-4" />{{ $profileLabel }}
        </a>
        <x-portal-access dropdown />
    </div>
</div>
