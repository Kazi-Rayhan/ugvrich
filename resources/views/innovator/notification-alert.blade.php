@if ($latestTeamNotification)
    <section class="innovator-notification-alert" aria-label="{{ __('innovator.inbox.latest') }}">
        <span class="innovator-notice-icon"><x-ui-icon name="bell" class="size-5" /></span>
        <div class="innovator-notice-copy">
            @include('innovator.notification-content', ['notice' => $latestTeamNotification])
        </div>
        <a class="innovator-notification-all" href="{{ route('innovator.notifications') }}">{{ __('innovator.inbox.view_all') }}</a>
    </section>
@endif
