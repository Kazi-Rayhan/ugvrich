<x-filament-panels::page>
    <div class="idea-board"
         x-data="{
            busy: false,
            pending: null,
            refreshTimer: null,
            refreshing: false,
            init() {
                this.refreshTimer = setInterval(() => this.refresh(), 3000);
            },
            async refresh() {
                if (document.hidden || this.busy || this.refreshing) return;
                this.refreshing = true;
                try {
                    await this.$wire.$refresh();
                } finally {
                    this.refreshing = false;
                }
            },
            async advance(id, from, next, title, reference) {
                if (this.busy) return;
                this.busy = true;
                this.pending = { id, from, next, title, reference };
                try {
                    await this.$wire.advance(id, from, next);
                } finally {
                    this.pending = null;
                    this.busy = false;
                }
                this.$nextTick(() => {
                    const lane = this.$refs.board.querySelector('[data-stage=' + next + ']');
                    const card = lane?.querySelector('[data-idea-id=' + CSS.escape(String(id)) + ']');
                    card?.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
                });
            },
            destroy() {
                clearInterval(this.refreshTimer);
            },
         }">
        <div class="idea-board-toolbar">
            <p>Verify the project timeline in Project phases before recording the agreement.</p>
            <div class="idea-board-filters">
                <label class="idea-board-area">Area
                    <select wire:model.live="area">
                        <option value="">All areas</option>
                        @foreach ($areas as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select>
                </label>
                <label class="idea-board-late">
                    <input type="checkbox" wire:model.live="onlyLate">
                    <span>Only late</span>
                </label>
            </div>
        </div>

        <div class="idea-board-scroll" x-ref="board" tabindex="0" role="region" aria-label="Idea stages" :aria-busy="busy">
            @foreach ($stages as $key => $label)
                @php
                    $lane = $ideas->get($key, collect());
                    $next = $this->nextReviewStage($key);
                @endphp
                <section class="idea-board-lane" aria-labelledby="idea-lane-{{ $key }}"
                         data-stage="{{ $key }}"
                         wire:key="idea-lane-{{ $key }}">
                    <header class="idea-board-lane-heading">
                        <h2 id="idea-lane-{{ $key }}">{{ $loop->iteration }} · {{ $label }}</h2>
                        <span>{{ $lane->count() }}</span>
                    </header>
                    <div class="idea-board-card idea-board-pending" x-show="pending?.next === @js($key)" x-cloak role="status">
                        <span class="idea-board-reference" x-text="pending?.reference"></span>
                        <h3 x-text="pending?.title"></h3>
                        <p>Saving move…</p>
                    </div>
                    @forelse ($lane->take($cardsPerStage) as $idea)
                        @php
                            $canUpdate = auth()->user()->can('update', $idea);
                            $movable = $next && $this->canAdvance($idea) && $canUpdate;
                            $entered = $this->enteredStageAt($idea);
                            $agreementSigned = $idea->hasTimelineAccess();
                            $late = ! $agreementSigned && ! in_array($idea->status, ['declined', 'on_hold'], true) && $entered?->lte($cutoff);
                            $phase = $idea->currentPhase();
                        @endphp
                        <article class="idea-board-card" wire:key="idea-card-{{ $idea->id }}"
                                 data-idea-id="{{ $idea->id }}"
                                 x-show="pending?.id !== {{ $idea->id }} || pending?.from !== @js($key)">
                            <div class="idea-board-card-heading">
                                <h3><a href="{{ \App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource::getUrl('view', ['record' => $idea]) }}">{{ $idea->title }}</a></h3>
                            </div>
                            <p>{{ filled($idea->details['team_name'] ?? null) ? $idea->details['team_name'] : $idea->name }}</p>
                            @if ($idea->isApproved())
                                <div class="idea-board-progress">
                                    <strong>{{ $phase['title'] ?? ($idea->timelinePhases() ? 'All phases complete' : 'Waiting for project phases') }}</strong>
                                    @if ($idea->timelinePhases())
                                        <p>{{ $idea->completedPhaseCount() }} of {{ count($idea->timelinePhases()) }} complete</p>
                                    @endif
                                </div>
                            @endif
                            <footer>
                                @if ($entered)
                                    <span @class(['idea-board-age', 'is-late' => $late])>{{ (int) $entered->diffInDays(now()) }} days here</span>
                                @endif
                                @if (in_array($idea->status, ['declined', 'on_hold'], true))
                                    <span class="idea-board-age">{{ str($idea->status)->replace('_', ' ')->title() }}</span>
                                @endif
                                @if ($movable)
                                    <button type="button" class="idea-board-move"
                                            aria-label="Move {{ $idea->title }} to {{ $stages[$next] }}"
                                            @click="advance({{ $idea->id }}, @js($key), @js($next), @js($idea->title), @js($idea->reference))"
                                            :disabled="busy">
                                        Move to {{ $stages[$next] }}
                                    </button>
                                @endif
                                @if ($key === 'evaluation' && $canUpdate && in_array($idea->status, ['new', 'in_review'], true))
                                    <form method="POST" action="{{ route('admin.ideas.phases.move', $idea) }}">
                                        @csrf
                                        <button type="submit" class="idea-board-move">Move to Project phases</button>
                                    </form>
                                @elseif ($key === 'delivery' && $canUpdate && $idea->canVerifyTimeline())
                                    <form method="POST" action="{{ route('admin.ideas.timeline.verify', $idea) }}">
                                        @csrf
                                        <input type="hidden" name="version" value="{{ $idea->timelineVersion() }}">
                                        <input type="hidden" name="from_board" value="1">
                                        <button type="submit" class="idea-board-move">Verify and move to Agreement pending</button>
                                    </form>
                                @elseif ($key === 'deal_agreement')
                                    @if ($agreementSigned)
                                        <span class="idea-board-age">✓ Agreement signed</span>
                                    @endif
                                    @can('view', $idea)
                                        <a class="idea-board-move" href="{{ route('admin.ideas.agreement.print', $idea) }}">Print agreement</a>
                                    @endcan
                                @endif
                            </footer>
                            @if ($key === 'deal_agreement' && $canUpdate && ! $agreementSigned)
                                <form class="idea-board-sign" method="POST" action="{{ route('admin.ideas.agreement.signed', $idea) }}">
                                    @csrf
                                    <label><input type="checkbox" name="signed" value="1" required> Agreement signed</label>
                                    <button type="submit" class="idea-board-move">Record signed agreement</button>
                                </form>
                            @endif
                        </article>
                    @empty
                        <p class="idea-board-empty" x-show="pending?.next !== @js($key)">Nothing yet</p>
                    @endforelse
                    @if ($lane->count() > $cardsPerStage)
                        <button class="idea-board-more" type="button" wire:click="showMore">Show more ({{ $lane->count() - $cardsPerStage }})</button>
                    @endif
                </section>
            @endforeach
        </div>
        <p class="idea-board-note">Open stages are marked late after 14 days.</p>
    </div>

    <style>
        .idea-board {
            --board-text: #071426;
            --board-muted: #4d5668;
            --board-border: #dce3eb;
            --board-lane: #f4f7fa;
            --board-card: #fff;
            --board-brand: #316d31;
            --board-accent: #f1f8f0;
            --board-late: #875400;
            --board-late-bg: #fff2d5;
            color: var(--board-text);
            min-width: 0;
        }
        .dark .idea-board {
            --board-text: #f2f7ff;
            --board-muted: #b2bed0;
            --board-border: #232d40;
            --board-lane: #111724;
            --board-card: #121826;
            --board-brand: #9bd595;
            --board-accent: #21382e;
            --board-late: #ffda8b;
            --board-late-bg: #493715;
        }
        .idea-board-toolbar, .idea-board-filters, .idea-board-lane-heading, .idea-board-card footer { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .idea-board-toolbar { flex-wrap: wrap; margin-bottom: 18px; }
        .idea-board-toolbar p, .idea-board-note { color: var(--board-muted); font-size: .875rem; }
        .idea-board-filters { flex-wrap: wrap; }
        .idea-board-area, .idea-board-late { display: inline-flex; align-items: center; gap: 8px; font-size: .8125rem; font-weight: 600; }
        .idea-board-area select, .idea-board-late {
            max-width: min(58vw, 260px);
            min-height: 39px;
            padding: 6px 10px;
            border: 1px solid var(--board-border);
            border-radius: 8px;
            background: var(--board-card);
            color: var(--board-text);
        }
        .idea-board-late input { accent-color: var(--board-brand); }
        .idea-board-scroll { display: grid; grid-auto-flow: column; grid-auto-columns: min(276px, 82vw); gap: 14px; overflow-x: auto; padding: 2px 2px 13px; align-items: stretch; }
        .idea-board-lane { display: flex; flex-direction: column; gap: 10px; min-height: 324px; padding: 13px; border-radius: 14px; border: 1px solid var(--board-border); background: var(--board-lane); }
        .idea-board-lane-heading { padding: 1px 3px 7px; font-size: .875rem; font-weight: 700; }
        .idea-board-lane-heading h2 span, .idea-board-lane-heading > span { color: var(--board-muted); font-variant-numeric: tabular-nums; }
        .idea-board-card { padding: 11px 13px; border: 1px solid var(--board-border); border-radius: 11px; background: var(--board-card); overflow-wrap: anywhere; }
        .idea-board-card-heading { display: flex; justify-content: space-between; align-items: center; gap: 6px; }
        .idea-board [x-cloak] { display: none !important; }
        .idea-board-pending { border-style: dashed; border-color: var(--board-brand); }
        .idea-board-card h3 { font-size: .875rem; font-weight: 750; line-height: 1.35; }
        .idea-board-card h3 a:hover { text-decoration: underline; }
        .idea-board-reference, .idea-board-card p { color: var(--board-muted); font-size: .8125rem; }
        .idea-board-card footer { flex-wrap: wrap; margin-top: 8px; }
        .idea-board-sign { display: grid; justify-items: start; gap: .4rem; margin-top: .65rem; padding-top: .65rem; border-top: 1px solid var(--board-border); }
        .idea-board-sign label { display: flex; align-items: center; gap: .4rem; font-size: .8125rem; }
        .idea-board-sign input { accent-color: var(--board-brand); }
        .idea-board-progress { margin-top: 10px; padding: 8px; border-radius: 6px; background: var(--board-accent); font-size: .8125rem; }
        .idea-board-age { border-radius: 5px; padding: 2px 6px; background: var(--board-accent); color: var(--board-brand); font-size: .6875rem; font-weight: 650; }
        .idea-board-age.is-late { color: var(--board-late); background: var(--board-late-bg); }
        .idea-board-move, .idea-board-more { color: var(--board-brand); font-size: .75rem; font-weight: 650; cursor: pointer; }
        .idea-board-move { min-height: 32px; max-width: 100%; margin-inline-start: auto; padding: 4px 10px; border: 1px solid var(--board-border); border-radius: 6px; background: var(--board-card); }
        .idea-board-move:disabled { opacity: .5; cursor: wait; }
        .idea-board-move:hover { border-color: var(--board-brand); }
        .idea-board-more:hover { text-decoration: underline; }
        .idea-board-empty { padding: 18px 10px; text-align: center; font-size: .875rem; color: var(--board-muted); }
        .idea-board-note { margin-top: 12px; }
        .idea-board :focus-visible { outline: 2px solid var(--board-brand); outline-offset: 2px; }
    </style>
</x-filament-panels::page>
