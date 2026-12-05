@props([
    'label' => 'site.actions.submit_idea',
    'icon' => null,
    'iconClass' => 'h-4 w-4',
    'iconFirst' => false,
    'compact' => false,
    'inverse' => false,
])

@php
    $guest = auth()->guest();
    $showRoles = $guest && ! $compact;
    $hintId = $showRoles ? uniqid('idea-action-roles-') : null;
@endphp

@if ($showRoles)
    <span class="inline-flex max-w-full flex-col items-start gap-1.5 text-start">
@endif

<a href="{{ route('ideas.create') }}" @if ($hintId) aria-describedby="{{ $hintId }}" @endif {{ $attributes->class(['max-w-full whitespace-normal' => $showRoles]) }}>
    @if ($icon && $iconFirst)
        <x-ui-icon :name="$icon" :class="$iconClass" />
    @endif
    <span class="relative">{{ __($guest ? ($compact ? 'site.actions.idea_sign_in' : 'site.actions.idea_sign_in_and_submit') : $label) }}</span>
    @if ($icon && ! $iconFirst)
        <x-ui-icon :name="$icon" :class="$iconClass" />
    @endif
</a>

@if ($showRoles)
        <small id="{{ $hintId }}" @class(['text-xs leading-snug font-normal', 'text-white/80' => $inverse, 'text-ink-600' => ! $inverse])>{{ __('site.actions.idea_sign_in_roles') }}</small>
    </span>
@endif
