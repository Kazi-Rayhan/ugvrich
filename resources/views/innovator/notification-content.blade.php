@php
    $data = $notice->data;
    $ideaUrl = route('innovator.ideas.show', $data['idea_id']);
    $title = ['title' => $data['title']];
@endphp
@if ($notice->type === \App\Notifications\IdeaOwnerPortalMessage::class)
    <p class="innovator-notice-title">{{ $data['subject'] }}</p>
    <p>{{ __('innovator.inbox.owner_message', $title) }}</p>
    <a href="{{ $ideaUrl }}#messages">{{ __('innovator.workspace.messages') }}</a>
@elseif ($notice->type === \App\Notifications\IdeaApproved::class)
    @php($signed = $data['agreement_signed'] ?? false)
    <p class="innovator-notice-title">{{ __($signed ? 'innovator.timeline.agreement_signed_title' : 'innovator.timeline.approved_title') }}</p>
    <p>{{ __($signed ? 'innovator.timeline.agreement_notification' : 'innovator.timeline.notification', $title) }}</p>
    <a href="{{ $ideaUrl }}#project-timeline">{{ __($signed ? 'innovator.timeline.open' : 'innovator.timeline.check_agreement') }}</a>
@elseif ($notice->type === \App\Notifications\IdeaTimelineReviewed::class)
    @php($verified = $data['verified'] ?? false)
    <p class="innovator-notice-title">{{ __($verified ? 'innovator.timeline.verified_title' : 'innovator.timeline.revised_title') }}</p>
    <p>{{ __($verified ? 'innovator.timeline.verified_notification' : 'innovator.timeline.revised_notification', $title) }}</p>
    <a href="{{ $ideaUrl }}#project-timeline">{{ __('innovator.timeline.view_plan') }}</a>
@elseif ($notice->type === \App\Notifications\IdeaRequestedAmountChanged::class)
    @php($paisa = $data['amount_paisa'])
    <p class="innovator-notice-title">{{ __('innovator.inbox.budget_updated') }}</p>
    <p>{{ __(isset($data['item']) ? 'innovator.membership.budget_row_changed' : 'innovator.membership.amount_changed', $title + [
        'item' => $data['item'] ?? '',
        'amount' => __('innovator.workspace.currency').' '.\App\Support\Numerals::localize(number_format(intdiv($paisa, 100)).($paisa % 100 ? '.'.str_pad((string) ($paisa % 100), 2, '0', STR_PAD_LEFT) : '')),
    ]) }}</p>
    <a href="{{ $ideaUrl }}">{{ __('innovator.inbox.view_idea') }}</a>
@else
    <p class="innovator-notice-title">{{ __('innovator.inbox.team_assignment') }}</p>
    <p>{{ __('innovator.membership.assigned_notice', $title + ['role' => __('innovator.membership.roles.'.$data['role'])]) }}</p>
    <a href="{{ $ideaUrl }}">{{ __('innovator.inbox.view_idea') }}</a>
@endif
