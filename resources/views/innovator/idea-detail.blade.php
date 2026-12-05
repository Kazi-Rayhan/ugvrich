<x-innovator-workspace :user="$user" :notification-count="$unreadTeamNotifications">
    <a class="innovator-detail-back" href="{{ route('innovator.ideas.index') }}">
        <x-ui-icon name="arrow-left" class="size-4" />{{ __('innovator.overview.back_to_ideas') }}
    </a>
    @include('innovator.notification-alert')

    @php
        $details = $idea->details ?? [];
        $status = $idea->status === 'new' && $idea->boardStage() !== 'idea' ? 'in_review' : $idea->status;
        $statusLabel = __('innovator.status.'.$status);
        $stageIndex = max(0, (int) array_search($idea->boardStage(), array_keys($stages), true));
        $requested = $idea->requestedAmountInPaisa();
        $letter = $details['letter_text'] ?? null;
        $hasPaper = $letter || isset($details['signed_letter']) || $idea->document;
    @endphp
    <article x-data class="innovator-detail">
        <header class="innovator-hero">
            <div class="innovator-hero-art" aria-hidden="true">@include('innovator.trajectory-art')</div>
            <div class="innovator-hero-copy">
                <p class="mb-2 flex flex-wrap gap-x-2 text-xs font-semibold text-ink-600">
                    <span>{{ $idea->reference }}</span>
                    @if ($area = $details['area_name'] ?? $idea->category_name)<span>· {{ $area }}</span>@endif
                    <span>· {{ $idea->created_at->timezone('Asia/Dhaka')->translatedFormat('j M Y') }}</span>
                </p>
                <h1>{{ $idea->title }}</h1>
            @if ($letter)
                <button type="button" @click="$refs.proposal.showModal()" class="innovator-hero-button"><x-ui-icon name="document" class="size-4" />{{ __('innovator.workspace.view_proposal') }}</button>
            @elseif (isset($details['signed_letter']))
                <a href="{{ route('innovator.ideas.paper', [$idea, 'letter']) }}" class="innovator-hero-button"><x-ui-icon name="document" class="size-4" />{{ __('innovator.workspace.signed_letter') }}</a>
            @endif
            </div>
        </header>

        <section class="innovator-panel innovator-journey">
            <div class="innovator-panel-heading">
                <h2>{{ __('innovator.workspace.where') }}</h2>
                <span class="innovator-status">{{ $statusLabel }}</span>
            </div>
            <ol class="innovator-timeline">
                @foreach ($stages as $label)
                    <li @if($stageIndex === $loop->index) aria-current="step" @endif @class(['innovator-stage', 'is-complete' => $loop->index < $stageIndex])>
                        <span class="innovator-stage-number" aria-hidden="true">@if($loop->index < $stageIndex)<x-ui-icon name="check" class="size-3.5" />@else{{ $loop->iteration }}@endif</span>
                        <div class="innovator-stage-copy">
                            <span>{{ $label }}</span>
                            @if ($stageIndex === $loop->index)
                                <span class="innovator-current-stage">{{ __('innovator.timeline.current_stage') }}</span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        @if ($idea->isApproved() || $idea->timelinePhases())
            @include('innovator.timeline')
        @endif

        <div class="innovator-detail-grid">
            <div class="innovator-detail-aside">
                @include('innovator.idea-team')
                @if ($ownsIdea)
                <section id="messages" class="innovator-panel scroll-mt-32">
                    <div class="innovator-panel-heading"><h2>{{ __('innovator.workspace.messages') }}</h2><x-ui-icon name="mail" class="size-5 text-brand-700" /></div>
                    <div class="my-4 grid max-h-96 gap-3 overflow-y-auto" aria-label="{{ __('innovator.workspace.messages') }}">
                        <div class="me-auto max-w-[92%] rounded-xl bg-ink-50 px-3 py-2 text-sm">
                            <p class="text-xs font-medium text-ink-500">RICH · {{ $idea->created_at->timezone('Asia/Dhaka')->translatedFormat('j M Y, g:i A') }}</p>
                            <p class="mt-1">{{ __('innovator.workspace.received') }}</p>
                        </div>
                        @foreach ($messages as $message)
                            <div @class(['max-w-[92%] rounded-xl px-3 py-2 text-sm', 'me-auto bg-ink-50' => $message->from_team, 'ms-auto bg-brand-50' => ! $message->from_team])>
                                <p class="text-xs font-medium text-ink-500">{{ $message->from_team ? 'RICH' : __('innovator.workspace.you') }} · {{ $message->created_at->timezone('Asia/Dhaka')->translatedFormat('j M Y, g:i A') }}</p>
                                @if ($message->subject)<p class="mt-1 font-semibold">{{ $message->subject }}</p>@endif
                                <p class="mt-1 whitespace-pre-wrap break-words">{{ $message->body }}</p>
                            </div>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('innovator.ideas.message', $idea) }}" class="flex items-end gap-2">
                        @csrf
                        <label class="min-w-0 flex-1">
                            <span class="sr-only">{{ __('innovator.workspace.reply') }}</span>
                            <textarea name="body" rows="2" maxlength="3000" required placeholder="{{ __('innovator.workspace.reply') }}" class="block w-full rounded-lg border border-ink-300 p-2.5 text-sm">{{ old('body') }}</textarea>
                        </label>
                        <button class="btn-primary !rounded-lg !px-4 !py-2">{{ __('innovator.workspace.send') }}</button>
                    </form>
                </section>

                @else
                    <section class="innovator-panel">
                        <div class="innovator-panel-heading"><h2>{{ __('innovator.membership.shared_idea') }}</h2></div>
                        <p class="mt-3 whitespace-pre-wrap text-sm text-ink-700">{{ $idea->problem }}</p>
                        <p class="mt-3 whitespace-pre-wrap text-sm text-ink-700">{{ $idea->solution }}</p>
                    </section>
                @endif
            </div>
            <div class="innovator-detail-aside">
                <section class="innovator-panel innovator-finance">
                    <div class="innovator-panel-heading"><h2>{{ __('innovator.workspace.money') }}</h2><x-ui-icon name="chart" class="size-5 text-brand-700" /></div>
                    <p class="innovator-amount">{{ $requested === null ? '—' : __('innovator.workspace.currency').' '.\App\Support\Numerals::localize(number_format(intdiv($requested, 100)).($requested % 100 ? '.'.str_pad((string) ($requested % 100), 2, '0', STR_PAD_LEFT) : '')) }}</p>
                    <p class="text-xs text-ink-600">{{ __('innovator.workspace.requested') }}</p>
                    <dl class="mt-3 grid grid-cols-[1fr_auto] gap-x-2 gap-y-2 text-sm">
                        <dt class="text-ink-600">{{ __('innovator.workspace.approved') }}</dt><dd>—</dd>
                        @if ($ownsIdea)
                            <dt class="text-ink-600">{{ __('innovator.workspace.profit_share') }}</dt>
                            <dd>{{ $idea->ownerSharePercentage() === null ? '—' : \App\Support\Numerals::localize($idea->ownerSharePercentage()).'%' }}</dd>
                        @endif
                    </dl>
                </section>
                <section id="papers" class="innovator-panel scroll-mt-32">
                    <div class="innovator-panel-heading"><h2>{{ __('innovator.workspace.papers') }}</h2><x-ui-icon name="document" class="size-5 text-brand-700" /></div>
                    <ul class="mt-3 grid gap-2 text-sm">
                        @if ($letter)
                            <li><button type="button" class="cursor-pointer font-semibold text-brand-700 underline" @click="$refs.proposal.showModal()">{{ __('innovator.workspace.view_proposal') }}</button></li>
                        @endif
                        @if (isset($details['signed_letter']))
                            <li><a class="font-semibold text-brand-700 underline" href="{{ route('innovator.ideas.paper', [$idea, 'letter']) }}">{{ __('innovator.workspace.signed_letter') }}</a></li>
                        @endif
                        @if ($idea->document)
                            <li><a class="font-semibold text-brand-700 underline" href="{{ route('innovator.ideas.paper', [$idea, 'original']) }}">{{ __('innovator.download') }}</a></li>
                        @endif
                        @foreach ($details['attachments'] ?? [] as $index => $attachment)
                            <li><a class="break-all text-brand-700 underline" href="{{ route('innovator.ideas.paper', [$idea, $index]) }}">{{ $attachment['name'] }}</a></li>
                        @endforeach
                        @if (!$hasPaper && empty($details['attachments']))
                            <li class="text-ink-500">{{ __('innovator.workspace.no_papers') }}</li>
                        @endif
                    </ul>
                </section>
            </div>
        </div>

        @if ($letter)
            <dialog x-ref="proposal" aria-label="{{ __('innovator.workspace.view_proposal') }}" class="m-auto max-h-[90vh] w-[calc(100%_-_24px)] max-w-[680px] overflow-y-auto rounded-xl border border-ink-200 bg-white p-6 backdrop:bg-navy-900/60 sm:p-9">
                <div class="mb-5 flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold text-ink-500">{{ $idea->reference }}</p>
                    <button type="button" class="cursor-pointer rounded-lg border border-ink-200 px-3 py-1 text-sm" @click="$refs.proposal.close()">{{ __('innovator.workspace.close') }}</button>
                </div>
                <div class="whitespace-pre-wrap break-words font-serif leading-relaxed">{{ $letter }}</div>
                @if (!empty($details['items']))
                    <table class="mt-4 w-full text-left text-sm">
                        <thead><tr><th scope="col">{{ __('innovator.workspace.money') }}</th><th scope="col">{{ __('innovator.workspace.quantity') }}</th><th scope="col">{{ __('innovator.workspace.currency') }}</th></tr></thead>
                        <tbody>
                            @foreach ($details['items'] as $item)
                                <tr class="border-t border-ink-200"><td class="py-1">{{ $item['name'] }}</td><td>{{ $item['quantity'] }}</td><td>{{ number_format($item['quantity'] * $item['price'], 2) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
                <p class="mt-5 font-serif">{{ __('innovator.workspace.sincerely') }}<br>{{ $idea->name }}</p>
            </dialog>
        @endif
    </article>
</x-innovator-workspace>
