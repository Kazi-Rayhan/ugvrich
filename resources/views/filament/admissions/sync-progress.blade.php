{{-- One synchronization run, as its queue job last saved it (SyncProgress widget). --}}
@php
    use App\Filament\Resources\AdmissionSyncRuns\AdmissionSyncRunResource;
    use App\Models\UgvosSyncLog;
@endphp
<x-filament-widgets::widget>
    <div @if ($run?->isActive()) wire:poll.1s.keep-alive="poll" @elseif ($latest) wire:poll.20s="poll" @endif>
        @if ($run)
            @php
                $active = $run->isActive();
                $percent = $run->percent();
                $tone = match ($run->status) { UgvosSyncLog::COMPLETED => 'done', UgvosSyncLog::FAILED => 'failed', default => 'current' };
                $total = $run->total_records;
            @endphp
            <section class="sync-run" data-tone="{{ $tone }}" aria-label="Synchronization {{ $run->reference() }}">
                <header>
                    <div>
                        <h2>
                            @if ($active)<x-filament::loading-indicator class="h-5 w-5" />@endif
                            {{ match ($run->status) {
                                UgvosSyncLog::PENDING => 'Waiting to start',
                                UgvosSyncLog::FETCHING => 'Asking UGVOS for candidates',
                                UgvosSyncLog::PROCESSING => 'Processing candidates',
                                UgvosSyncLog::MATCHING => $run->stage === UgvosSyncLog::LINKED ? 'Rechecking linked admissions' : 'Matching PR leads',
                                UgvosSyncLog::COMPLETED => 'Synchronization completed',
                                default => 'Synchronization failed',
                            } }}
                        </h2>
                        <p>
                            @if ($latest)<a href="{{ AdmissionSyncRunResource::getUrl('view', ['record' => $run]) }}">{{ $run->reference() }}: details</a>@else{{ $run->reference() }}@endif
                            · {{ ucfirst($run->sync_type) }}
                            @if ($run->started_at) · Started {{ $run->started_at->timezone('Asia/Dhaka')->format('j M, g:i a') }}@endif
                            @if ($run->duration()) · {{ $run->duration() }}@endif
                        </p>
                    </div>
                    <strong class="sync-percent">{{ $percent }}%</strong>
                </header>

                <div class="sync-bar" role="progressbar" aria-label="Overall progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                    <span style="width: {{ $percent }}%"></span>
                </div>

                @if ($run->error_summary)
                    <p class="sync-note" role="alert">{{ $run->error_summary }}@if ($active) It will be tried again by itself.@endif</p>
                @elseif ($active && $works)
                    <p class="sync-note">Keep this page open until it is finished. If you close it, it goes on when you open it again.</p>
                @elseif ($run->isStalled())
                    <p class="sync-note">Paused. It goes on when someone who may synchronize opens this page.</p>
                @endif

                @if ($active && $run->current_lead_date && $run->stage !== UgvosSyncLog::LINKED)
                    <p class="sync-date">
                        Current lead date: <b>{{ $run->current_lead_date->format('j M Y') }}</b>
                        · {{ number_format($run->current_date_processed) }} / {{ number_format($run->current_date_leads) }} leads
                    </p>
                @endif

                <ol class="sync-stages">
                    @foreach ($run->stages() as $stage)
                        <li data-state="{{ $stage['state'] }}">
                            <span class="sync-mark" aria-hidden="true">{{ ['done' => '✓', 'current' => '•', 'failed' => '!', 'waiting' => ''][$stage['state']] }}</span>
                            <span>{{ $stage['label'] }}</span>
                            <b>{{ $stage['detail'] }}</b>
                        </li>
                    @endforeach
                </ol>

                <dl class="sync-counts">
                    @foreach ([
                        ['Leads processed', $total === null ? '—' : number_format($run->records_processed).' / '.number_format($total)],
                        ['Lead dates left', $total === null ? '—' : number_format($run->lead_dates_left).' / '.number_format($run->lead_dates)],
                        ['Candidates from UGVOS', number_format($run->records_fetched)],
                        ['Matched', number_format($run->records_matched)],
                        ['Needs review', number_format($run->needReview())],
                        ['Unmatched', number_format($run->records_unmatched)],
                        ['Failed', number_format($run->records_failed)],
                        ['Skipped (no valid phone)', number_format($run->records_skipped)],
                    ] as [$label, $value])
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif
    </div>

    <style>
        .sync-run { --tone: #2563eb; padding: 1.25rem; border: 1px solid rgb(0 0 0 / .08); border-radius: .75rem; background: #fff; color: #111827; }
        .sync-run[data-tone="done"] { --tone: #15803d; }
        .sync-run[data-tone="failed"] { --tone: #b91c1c; }
        .sync-run header { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
        .sync-run h2 { display: flex; align-items: center; gap: .5rem; font-size: 1rem; font-weight: 600; }
        .sync-run header p { margin-top: .25rem; font-size: .875rem; color: #4b5563; }
        .sync-run header a { text-decoration: underline; text-underline-offset: 3px; }
        .sync-percent { font-size: 1.5rem; line-height: 1.2; color: var(--tone); font-variant-numeric: tabular-nums; }
        .sync-bar { height: .625rem; margin-top: 1rem; border-radius: 99px; background: #e5e7eb; overflow: hidden; }
        .sync-bar span { display: block; height: 100%; border-radius: inherit; background: var(--tone); transition: width .4s ease; }
        .sync-note { margin-top: .875rem; padding: .625rem .875rem; border-radius: .5rem; background: #fef3c7; color: #78350f; font-size: .875rem; }
        .sync-run[data-tone="failed"] .sync-note { background: #fee2e2; color: #7f1d1d; }
        .sync-date { margin-top: .875rem; font-size: .9375rem; }
        .sync-stages { display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: .75rem 1.5rem; margin-top: 1rem; font-size: .875rem; }
        .sync-stages li { display: grid; grid-template-columns: 1.25rem 1fr; gap: 0 .5rem; align-items: center; }
        .sync-stages b { grid-column: 2; font-weight: 500; color: #4b5563; font-variant-numeric: tabular-nums; }
        .sync-mark { display: grid; place-items: center; width: 1.25rem; height: 1.25rem; border: 1px solid #9ca3af; border-radius: 99px; font-size: .75rem; font-weight: 700; }
        .sync-stages [data-state="done"] .sync-mark { border-color: #15803d; background: #15803d; color: #fff; }
        .sync-stages [data-state="current"] .sync-mark { border-color: #2563eb; color: #2563eb; }
        .sync-stages [data-state="failed"] .sync-mark { border-color: #b91c1c; background: #b91c1c; color: #fff; }
        .sync-counts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgb(0 0 0 / .08); }
        @media (min-width: 48rem) { .sync-counts { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        .sync-counts dt { font-size: .8125rem; color: #4b5563; }
        .sync-counts dd { font-size: 1.125rem; font-weight: 600; font-variant-numeric: tabular-nums; }
        .dark .sync-run { --tone: #60a5fa; border-color: rgb(255 255 255 / .1); background: #18181b; color: #f4f4f5; }
        .dark .sync-run[data-tone="done"] { --tone: #4ade80; }
        .dark .sync-run[data-tone="failed"] { --tone: #f87171; }
        .dark .sync-run :is(header p, .sync-stages b, .sync-counts dt) { color: #a1a1aa; }
        .dark .sync-bar { background: #3f3f46; }
        .dark .sync-counts { border-color: rgb(255 255 255 / .1); }
        @media (prefers-reduced-motion: reduce) { .sync-bar span { transition: none; } }
    </style>
</x-filament-widgets::widget>
