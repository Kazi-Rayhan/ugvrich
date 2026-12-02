<x-innovator-workspace :user="$user" section="notifications" :notification-count="$unreadTeamNotifications">
    <section class="innovator-panel innovator-inbox" aria-labelledby="notifications-heading">
        <header class="innovator-inbox-heading">
            <div>
                <a href="{{ route('innovator.ideas.index') }}" class="innovator-inbox-back">
                    <x-ui-icon name="arrow-left" class="size-4" />{{ __('innovator.inbox.back') }}
                </a>
                <h1 id="notifications-heading">{{ __('innovator.membership.notifications') }}</h1>
            </div>
            @if ($unreadTeamNotifications)
                <form method="POST" action="{{ route('innovator.notifications.read') }}">
                    @csrf
                    <button type="submit" class="innovator-hero-button">{{ __('innovator.inbox.mark_all_read') }}</button>
                </form>
            @endif
        </header>

        @if ($notifications->isNotEmpty())
            <ul class="innovator-notice-list">
                @foreach ($notifications as $notice)
                    <li @class(['innovator-notice-row', 'is-unread' => ! $notice->read_at])>
                        <span class="innovator-notice-icon"><x-ui-icon name="bell" class="size-5" /></span>
                        <div class="innovator-notice-copy">
                            @include('innovator.notification-content')
                        </div>
                        <div class="innovator-notice-meta">
                            @unless ($notice->read_at)<span>{{ __('innovator.inbox.new') }}</span>@endunless
                            <time datetime="{{ $notice->created_at->toAtomString() }}">{{ $notice->created_at->timezone('Asia/Dhaka')->translatedFormat('j M Y, g:i A') }}</time>
                        </div>
                    </li>
                @endforeach
            </ul>
            {{ $notifications->links() }}
        @else
            <div class="innovator-inbox-empty">
                <span class="innovator-notice-icon"><x-ui-icon name="bell" class="size-5" /></span>
                <p>{{ __('innovator.inbox.empty') }}</p>
            </div>
        @endif
    </section>
</x-innovator-workspace>
