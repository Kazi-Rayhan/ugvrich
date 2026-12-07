@php
    $phases = $idea->timelinePhases();
    $completed = $idea->completedPhaseCount();
    $review = $idea->timelineReviewStatus();
    $timelineErrors = $errors->getBag('timeline');
    $draft = $timelineErrors->any() ? old('phases', []) : $phases;
    $blankPhase = ['title' => '', 'start_date' => '', 'end_date' => '', 'milestone' => '', 'amount' => '', 'amount_description' => ''];
    $draft = collect(is_array($draft) ? $draft : [])->take(12)->map(fn ($phase) => array_map(
        fn ($value) => is_string($value) ? $value : '',
        array_replace($blankPhase, array_intersect_key(is_array($phase) ? $phase : [], $blankPhase)),
    ))->values()->all();
    foreach (array_slice($phases, 0, $completed) as $index => $phase) {
        $draft[$index] = array_replace($blankPhase, $phase);
    }
@endphp
<section id="project-timeline" class="innovator-panel innovator-project-timeline" aria-labelledby="project-timeline-heading">
    <div class="innovator-panel-heading">
        <h2 id="project-timeline-heading">{{ __('innovator.timeline.heading') }}</h2>
        <x-ui-icon name="chart" class="size-5 text-brand-700" />
    </div>
    @if (session('timeline_saved'))
        <p role="status" class="innovator-phase-intro">{{ __('innovator.timeline.saved') }}</p>
    @endif
    @if (session('timeline_conflict'))
        <p role="alert" class="innovator-phase-errors">{{ __('innovator.timeline.conflict') }}</p>
    @endif
    @if ($review === 'verified')
        <p class="innovator-phase-intro">{{ __('innovator.timeline.review_verified') }}</p>
    @elseif ($review === 'team_confirmed')
        <p class="innovator-phase-intro">{{ __('innovator.timeline.review_confirmed') }}</p>
    @elseif ($review === 'awaiting_team' && $idea->isApproved())
        <p class="innovator-phase-intro">{{ __('innovator.timeline.review_pending') }}</p>
    @endif
    @if (session('phase_completion_message'))
        <p role="status" class="innovator-phase-intro">{{ __(session('phase_completion_message')) }}</p>
    @endif
    @if ($review === 'verified' && $idea->isApproved() && ! $idea->hasTimelineAccess())
        <p class="innovator-phase-intro">{{ __('innovator.timeline.agreement_pending') }}</p>
    @endif
    @if ($phases)
        <ol class="innovator-phase-list">
            @foreach ($phases as $phase)
                @php($current = $idea->hasTimelineAccess() && $loop->index === $completed)
                <li @if ($current) aria-current="step" @endif @class(['is-complete' => $loop->index < $completed])>
                    <span class="innovator-stage-number" aria-hidden="true">
                        @if ($loop->index < $completed)<x-ui-icon name="check" class="size-3.5" />@else{{ $loop->iteration }}@endif
                    </span>
                    <div>
                        <h3>{{ $phase['title'] }}</h3>
                        <p class="innovator-phase-status">{{ __('innovator.timeline.'.($loop->index < $completed ? 'complete' : ($current ? 'in_progress' : 'up_next'))) }}</p>
                        <p class="innovator-phase-dates">
                            <time datetime="{{ $phase['start_date'] }}">{{ \Illuminate\Support\Carbon::parse($phase['start_date'])->translatedFormat('j M Y') }}</time>
                            <span aria-hidden="true">–</span>
                            <time datetime="{{ $phase['end_date'] }}">{{ \Illuminate\Support\Carbon::parse($phase['end_date'])->translatedFormat('j M Y') }}</time>
                        </p>
                        @if (filled($phase['milestone'] ?? null))
                            <p>{{ $phase['milestone'] }}</p>
                        @endif
                        @if (isset($phase['amount']))
                            <p><strong>{{ __('innovator.timeline.amount') }}</strong> {{ \App\Support\Numerals::localize(\App\Support\Money::format($phase['amount'])) }}</p>
                        @endif
                        @if (filled($phase['amount_description'] ?? null))
                            <p><strong>{{ __('innovator.timeline.amount_description') }}</strong> {{ $phase['amount_description'] }}</p>
                        @endif
                        @if ($current && $leadsIdea)
                            <form class="flex justify-end" method="POST" action="{{ route('innovator.ideas.timeline.complete', [$idea, $loop->index]) }}">
                                @csrf
                                <input type="hidden" name="version" value="{{ $idea->currentPhaseVersion() }}">
                                <button type="submit" class="innovator-hero-button">{{ __('innovator.timeline.mark_complete') }}</button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    @elseif ($idea->isApproved())
        <p class="innovator-phase-intro">{{ __('innovator.timeline.prompt') }}</p>
    @endif
    @if ($review === 'awaiting_team' && $idea->isApproved())
        <form class="flex justify-end" method="POST" action="{{ route('innovator.ideas.timeline.confirm', $idea) }}">
            @csrf
            <input type="hidden" name="version" value="{{ $idea->timelineVersion() }}">
            <button type="submit" class="innovator-hero-button">{{ __('innovator.timeline.confirm_revision') }}</button>
        </form>
    @endif
    @if ($idea->canEditTimelineAsTeam())
        <details class="innovator-phase-editor" @if (! $phases || $timelineErrors->any()) open @endif>
            <summary>{{ __($phases ? 'innovator.timeline.edit' : 'innovator.timeline.create') }}</summary>
            <form method="POST" action="{{ route('innovator.ideas.timeline', $idea) }}"
                  x-data="{
                      phases: @js($draft ?: [$blankPhase]).map((phase, key) => ({ ...phase, key })),
                      nextKey: {{ count($draft ?: [$blankPhase]) }},
                      addPhase() {
                          const key = this.nextKey++;
                          this.phases.push({ ...@js($blankPhase), key });
                          this.$nextTick(() => document.getElementById('phase-title-' + key)?.focus());
                      },
                      removePhase(index) {
                          this.phases.splice(index, 1);
                          const key = (this.phases[index] || this.phases[index - 1]).key;
                          this.$nextTick(() => document.getElementById('phase-title-' + key)?.focus());
                      },
                  }">
                @csrf
                @method('PUT')
                <input type="hidden" name="timeline_version" value="{{ is_string(old('timeline_version')) && $timelineErrors->any() ? old('timeline_version') : $idea->timelineVersion() }}">
                @if ($timelineErrors->any())
                    <ul role="alert" class="innovator-phase-errors">
                        @foreach ($timelineErrors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif
                <template x-for="(phase, index) in phases" :key="phase.key">
                    <fieldset>
                        <legend>{{ __('innovator.timeline.phase') }} <span x-text="index + 1"></span></legend>
                        <label>
                            {{ __('innovator.timeline.title') }}
                            <input :id="'phase-title-' + phase.key" :name="'phases[' + index + '][title]'" x-model="phase.title"
                                   :readonly="index < {{ $completed }}" placeholder="{{ __('innovator.timeline.title_example') }}" required maxlength="100">
                        </label>
                        <div class="innovator-phase-date-fields">
                            <label>
                                {{ __('innovator.timeline.start') }}
                                <input type="date" :name="'phases[' + index + '][start_date]'" x-model="phase.start_date" :readonly="index < {{ $completed }}" required>
                            </label>
                            <label>
                                {{ __('innovator.timeline.end') }}
                                <input type="date" :name="'phases[' + index + '][end_date]'" x-model="phase.end_date" :readonly="index < {{ $completed }}" :min="phase.start_date || null" required>
                            </label>
                        </div>
                        <label>
                            {{ __('innovator.timeline.milestone') }}
                            <textarea :name="'phases[' + index + '][milestone]'" x-model="phase.milestone" :readonly="index < {{ $completed }}" rows="2" maxlength="500"></textarea>
                        </label>
                        <label>
                            {{ __('innovator.timeline.amount') }}
                            <input inputmode="decimal" :name="'phases[' + index + '][amount]'" x-model="phase.amount"
                                   :readonly="index < {{ $completed }}" placeholder="0.00" maxlength="15" pattern="[0-9]{1,12}(\.[0-9]{1,2})?">
                        </label>
                        <label>
                            {{ __('innovator.timeline.amount_description') }}
                            <textarea :name="'phases[' + index + '][amount_description]'" x-model="phase.amount_description"
                                      :readonly="index < {{ $completed }}" rows="2" maxlength="500"></textarea>
                        </label>
                        <button type="button" class="innovator-phase-remove" x-show="phases.length > 1 && index &gt;= {{ $completed }}" @click="removePhase(index)">{{ __('innovator.timeline.remove') }}</button>
                    </fieldset>
                </template>
                <div class="innovator-phase-actions">
                    <button type="button" class="innovator-hero-button" @click="addPhase()" :disabled="phases.length >= 12">
                        <x-ui-icon name="plus" class="size-4" />{{ __('innovator.timeline.add') }}
                    </button>
                    <button type="submit" class="btn-primary">{{ __('innovator.timeline.save') }}</button>
                </div>
            </form>
        </details>
    @endif
</section>
