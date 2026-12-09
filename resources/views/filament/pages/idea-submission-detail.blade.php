<x-filament-panels::page>
    @php
        $idea = $this->getRecord();
        $details = $idea->details ?? [];
        $items = $details['items'] ?? [];
        $budgetUrl = \App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource::getUrl('view', ['record' => $idea]);
        $phaseValue = function (string $field, mixed $saved) use ($errors) {
            $value = $errors->getBag('timelinePhase')->any() ? old($field, $saved) : $saved;

            return is_scalar($value) ? (string) $value : '';
        };
        $total = $idea->requestedAmountInPaisa();
        $money = fn (int $paisa) => number_format(intdiv($paisa, 100)).($paisa % 100 === 0 ? '' : '.'.str_pad((string) ($paisa % 100), 2, '0', STR_PAD_LEFT));
        $canHandle = auth()->user()->can('update', $idea);
        $owner = $idea->user;
        $leader = $idea->team_leader_id && $idea->team_leader_id !== $idea->user_id
            ? \App\Models\User::find($idea->team_leader_id)
            : $owner;
        $team = $idea->team;
        $ownerEmail = $owner?->email ?: $idea->email;
        $canEmailOwner = filter_var($ownerEmail, FILTER_VALIDATE_EMAIL);
        $canMessageOwner = $owner?->isInnovator();
        $ownerShare = $idea->ownerSharePercentage();
        $phone = preg_replace('/[^0-9+]/', '', $idea->phone ?? '');
        $whatsapp = str_starts_with($phone, '01') ? '88'.$phone : ltrim($phone, '+');
        $templates = [
            'thanks' => ['Thanks, we received your idea', 'Thank you for submitting your idea. The Innovation Wing will review it and contact you about the next step.'],
            'more' => ['More information about your idea', 'Could you share more detail about your idea so we can continue our review?'],
            'meeting' => ['Meeting about your idea', 'We would like to meet with you to learn more about your idea. Please let us know if the time below works for you.'],
            'approved' => ['Your idea was approved', 'Your idea was approved. Open the Innovator Dashboard to plan the project phases for RICH to verify.'],
            'declined' => ['Update on your idea submission', 'Thank you for sharing your idea with us. We are unable to take it forward at this time.'],
        ];
    @endphp

    <div class="idea-detail" x-data="{
        template: @js(old('template', '')), noteKind: 'note', templates: @js($templates), owner: @js($idea->name),
        choose(key) {
            if (!this.$refs.subject || !this.$refs.message) return;
            const [subject, body] = this.templates[key];
            this.template = key;
            this.$refs.subject.value = subject;
            this.$refs.message.value = 'Dear ' + this.owner + ',\n\n' + body;
            if (key !== 'meeting') {
                this.$refs.meetingDate.value = '';
                this.$refs.meetingTime.value = '';
                this.$refs.meetingPlace.value = '';
            }
        },
        logCall() {
            this.noteKind = 'call';
            this.$refs.note?.focus();
        }
    }" @idea-contact-template.window="choose($event.detail.template); $refs.contact?.scrollIntoView({ block: 'nearest' })">
        <div class="idea-detail-badges">
            <span class="idea-detail-badge current">{{ $idea->stage_label }}</span>
            @if ($area = $details['area_name'] ?? $idea->category_name)<span class="idea-detail-badge">{{ $area }}</span>@endif
            @if (filled($details['progress'] ?? null))<span class="idea-detail-badge">{{ $details['progress'] }}</span>@endif
            <span class="idea-detail-badge">{{ in_array($idea->status, ['primary_selected', 'accepted'], true) ? 'Approved' : str($idea->status)->replace('_', ' ')->title() }}</span>
        </div>

        <div class="idea-detail-columns">
            <div class="idea-detail-stack">
                <section class="idea-detail-card">
                    <h2>The idea</h2>
                    <dl class="idea-detail-facts">
                        <div><dt>Problem</dt><dd>{{ $idea->problem ?: '—' }}</dd></div>
                        <div><dt>Solution</dt><dd>{{ $idea->solution ?: '—' }}</dd></div>
                        @if (filled($details['novelty'] ?? null))<div><dt>What is new</dt><dd>{{ $details['novelty'] }}</dd></div>@endif
                    </dl>
                    <dl class="idea-detail-facts idea-detail-inline-facts">
                        <div><dt>Who will use it</dt><dd>{{ $idea->beneficiaries ?: '—' }}</dd></div>
                        <div><dt>Time needed</dt><dd>{{ $details['build_time'] ?? '—' }}</dd></div>
                        <div><dt>Help needed</dt><dd>{{ $idea->resources_needed ?: '—' }}</dd></div>
                    </dl>
                    <p class="idea-detail-caption">Photos &amp; files</p>
                    <div class="idea-detail-files">
                        @foreach ($details['attachments'] ?? [] as $index => $file)
                            <a href="{{ route('admin.ideas.attachment', [$idea, $index]) }}">{{ $file['name'] }}</a>
                        @endforeach
                        @if ($idea->document)<a href="{{ Storage::disk('public')->url($idea->document) }}" target="_blank" rel="noopener">Original submission</a>@endif
                        @if (isset($details['signed_letter']))<a href="{{ route('admin.ideas.attachment', [$idea, 'letter']) }}">Signed proposal letter</a>@endif
                        @if (!empty($details['letter_text']))
                            <details><summary>Proposal letter</summary><p>{{ $details['letter_text'] }}</p></details>
                        @endif
                        @if (!empty($details['video_url']))<a href="{{ $details['video_url'] }}" target="_blank" rel="noopener">Video</a>@endif
                        @if (empty($details['attachments']) && !$idea->document && empty($details['signed_letter']) && empty($details['letter_text']) && empty($details['video_url']))
                            <span class="idea-detail-muted">No files attached.</span>
                        @endif
                    </div>
                </section>

                <section class="idea-detail-card">
                    <h2>Idea journey</h2>
                    @php($stages = config('rich.idea_stages'))
                    @php($stageIndex = array_search($idea->boardStage(), array_keys($stages), true))
                    <ol class="idea-detail-steps">
                        @foreach ($stages as $label)
                            <li @if ($loop->index === $stageIndex) aria-current="step" @endif>
                                <span class="idea-detail-step-marker" aria-hidden="true">{{ $loop->index < $stageIndex ? '✓' : $loop->iteration }}</span>
                                <div class="idea-detail-step-content">
                                    <strong>{{ $label }}</strong>
                                    @if ($loop->index === $stageIndex)<div class="idea-detail-muted">Current stage</div>@endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>

                <section id="money-asked" class="idea-detail-card">
                    <div class="idea-detail-card-heading"><h2>Money asked</h2><strong>{{ $total === null ? '—' : 'Tk '.$money($total) }}</strong></div>
                    @if ($canHandle && $this->editingRequestedAmount)
                        <form wire:submit="saveRequestedAmount" class="idea-detail-compose">
                            <label for="requested-amount" class="idea-detail-caption">Requested amount (Tk)</label>
                            <input id="requested-amount" type="text" inputmode="decimal" wire:model="requestedAmount" value="{{ $this->requestedAmount }}"
                                   required maxlength="19" @if ($errors->has('requestedAmount')) aria-describedby="requested-amount-error" aria-invalid="true" @endif>
                            @error('requestedAmount')<p id="requested-amount-error" class="idea-detail-error">{{ $message }}</p>@enderror
                            <div class="idea-detail-tools">
                                <button type="submit" wire:loading.attr="disabled" wire:target="saveRequestedAmount">Save amount</button>
                                <button type="button" wire:click="cancelRequestedAmount">Cancel</button>
                            </div>
                        </form>
                    @elseif ($canHandle)
                        <div class="idea-detail-tools">
                            <button type="button" wire:click="editRequestedAmount" wire:loading.attr="disabled" wire:target="editRequestedAmount">Edit money asked</button>
                        </div>
                    @endif
                    @if ($items)
                        @if (isset($details['requested_amount_paisa']))
                            <p class="idea-detail-caption">Itemized budget</p>
                        @endif
                        <table class="idea-detail-budget">
                            <thead class="idea-detail-sr"><tr><th scope="col">Item</th><th scope="col">Amount (Tk)</th>@if ($canHandle)<th scope="col">Actions</th>@endif</tr></thead>
                            <tbody>
                                @foreach ($items as $index => $item)
                                    @php($unitPrice = \App\Support\Money::toMinor($item['price']))
                                    <tr wire:key="budget-row-{{ $index }}">
                                        <td>
                                            {{ $item['name'] }}
                                            <small class="idea-detail-budget-breakdown">{{ $item['quantity'] }} × Tk {{ $money($unitPrice) }}</small>
                                        </td>
                                        <td class="idea-detail-budget-amount">{{ $money((int) $item['quantity'] * $unitPrice) }}</td>
                                        @if ($canHandle)
                                            <td class="idea-detail-budget-action">
                                                <a href="{{ $budgetUrl }}?edit_budget_row={{ $index }}#money-asked" aria-label="Edit {{ $item['name'] }}">Edit</a>
                                            </td>
                                        @endif
                                    </tr>
                                    @if ($canHandle && $this->editingBudgetRow === $index)
                                        @php($rowVersion = \App\Services\IdeaBudget::rowVersion($item))
                                        <tr wire:key="budget-editor-{{ $index }}-{{ $rowVersion }}">
                                            <td colspan="3">
                                                <form method="POST" action="{{ route('admin.ideas.budget.update', [$idea, $index]) }}" class="idea-detail-compose"
                                                      @submit.prevent="const { _token, ...row } = Object.fromEntries(new FormData($el)); $wire.saveBudgetRow(row)">
                                                    @csrf
                                                    <input type="hidden" name="version" value="{{ $rowVersion }}">
                                                    <div class="idea-detail-budget-fields">
                                                        <label>Item name<input name="name" value="{{ old('name', $item['name']) }}" required maxlength="150"></label>
                                                        <label>Quantity<input type="number" name="quantity" value="{{ old('quantity', $item['quantity']) }}" required min="1" max="99999"></label>
                                                        <label>Unit price (Tk)<input name="price" inputmode="decimal" value="{{ old('price', \App\Support\Money::fromMinor($unitPrice)) }}" required maxlength="12"></label>
                                                    </div>
                                                    @foreach (['name', 'quantity', 'price', 'version'] as $field)
                                                        @error($field, 'budgetRow')<p class="idea-detail-error">{{ $message }}</p>@enderror
                                                        @error('budgetRow.'.$field)<p class="idea-detail-error">{{ $message }}</p>@enderror
                                                    @endforeach
                                                    @if (isset($details['requested_amount_paisa']))
                                                        <p class="idea-detail-muted">Saving a row change recalculates Money asked from the itemized budget.</p>
                                                    @endif
                                                    <div class="idea-detail-tools">
                                                        <button type="submit" wire:loading.attr="disabled" wire:target="saveBudgetRow">Save row</button>
                                                        <a href="{{ $budgetUrl }}#money-asked">Cancel</a>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="idea-detail-muted">No itemized budget submitted.</p>
                    @endif
                </section>

                @if ($idea->isApproved() || $idea->timelinePhases())
                    <section id="project-timeline" class="idea-detail-card">
                        @php($review = $idea->timelineReviewStatus())
                        @php($editingTimelinePhase = request()->integer('edit_timeline_phase', -1))
                        <div class="idea-detail-card-heading">
                            <h2>Project timeline</h2>
                            @if ($canHandle && $idea->canVerifyTimeline())
                                <details class="idea-detail-verify">
                                    <summary>Verify timeline</summary>
                                    <form method="POST" action="{{ route('admin.ideas.timeline.verify', $idea) }}" class="idea-detail-compose">
                                        @csrf
                                        <input type="hidden" name="version" value="{{ $idea->timelineVersion() }}">
                                        <p>Final verification locks team edits. Any later admin change requires team verification again.</p>
                                        <x-filament::button type="submit" color="success" size="sm">Verify and lock timeline</x-filament::button>
                                    </form>
                                </details>
                            @endif
                        </div>
                        @if ($review === 'verified')
                            <p class="idea-detail-badge">Verified · Team editing locked</p>
                        @elseif ($review === 'awaiting_team')
                            <p class="idea-detail-badge">Waiting for one team member to verify the changes</p>
                        @elseif ($review === 'team_confirmed')
                            <p class="idea-detail-badge">Team verified the changes · Ready for admin verification</p>
                        @endif
                        @if ($review === 'verified' && ! $idea->hasTimelineAccess())
                            <p class="idea-detail-muted">Record the signed agreement on the Idea Board to start completing phases.</p>
                        @endif
                        <ol class="idea-detail-steps">
                        @foreach ($idea->timelinePhases() as $phase)
                            @php($complete = $loop->index < $idea->completedPhaseCount())
                            @php($current = $idea->hasTimelineAccess() && $loop->index === $idea->completedPhaseCount())
                            @php($canEditPhase = $canHandle && $idea->isApproved())
                            <li @if ($current) aria-current="step" @endif>
                            <span class="idea-detail-step-marker" aria-hidden="true">{{ $complete ? '✓' : $loop->iteration }}</span>
                            <div class="idea-detail-step-content">
                                <div class="idea-detail-card-heading">
                                <strong>{{ $phase['title'] }}</strong>
                                @if ($canEditPhase && $editingTimelinePhase !== $loop->index)
                                    <x-filament::button tag="a" color="gray" size="sm"
                                        :href="$budgetUrl.'?edit_timeline_phase='.$loop->index.'#project-timeline'">Edit phase</x-filament::button>
                                @endif
                                </div>
                                @if ($complete)
                                    <p class="idea-detail-muted">Complete</p>
                                @elseif ($current)
                                    <p class="idea-detail-muted">Current phase</p>
                                @endif
                                <p class="idea-detail-muted">{{ $phase['start_date'] }} – {{ $phase['end_date'] }}</p>
                                @if (filled($phase['milestone'] ?? null))<p>{{ $phase['milestone'] }}</p>@endif
                                @if (isset($phase['amount']))
                                    <p><strong>Planned amount</strong> {{ \App\Support\Money::format($phase['amount']) }}</p>
                                @endif
                                @if (filled($phase['amount_description'] ?? null))
                                    <p><strong>What the amount covers</strong> {{ $phase['amount_description'] }}</p>
                                @endif
                                @if ($canEditPhase && $editingTimelinePhase === $loop->index)
                                    <form class="idea-detail-compose" method="POST" action="{{ route('admin.ideas.timeline.update', [$idea, $loop->index]) }}">
                                        @csrf
                                        <input type="hidden" name="version" value="{{ $phaseValue('version', $idea->timelineVersion()) }}">
                                        <label>Phase name<input type="text" name="title" value="{{ $phaseValue('title', $phase['title']) }}" required maxlength="100"></label>
                                        <div class="idea-detail-budget-fields">
                                            <label>Start date<input type="date" name="start_date" value="{{ $phaseValue('start_date', $phase['start_date']) }}" required></label>
                                            <label>End date<input type="date" name="end_date" value="{{ $phaseValue('end_date', $phase['end_date']) }}" required></label>
                                        </div>
                                        <label>Expected outcome<textarea name="milestone" rows="2" maxlength="500">{{ $phaseValue('milestone', $phase['milestone'] ?? null) }}</textarea></label>
                                        <label>Planned amount (Tk)<input type="text" inputmode="decimal" name="amount" value="{{ $phaseValue('amount', $phase['amount'] ?? null) }}" maxlength="15"></label>
                                        <label>What the amount covers<textarea name="amount_description" rows="2" maxlength="500">{{ $phaseValue('amount_description', $phase['amount_description'] ?? null) }}</textarea></label>
                                        @foreach (['title', 'start_date', 'end_date', 'milestone', 'amount', 'amount_description', 'version'] as $field)
                                            @error($field, 'timelinePhase')<p class="idea-detail-error" role="alert">{{ $message }}</p>@enderror
                                        @endforeach
                                        <div class="idea-detail-tools">
                                            <x-filament::button type="submit" size="sm">Save phase</x-filament::button>
                                            <x-filament::button tag="a" color="gray" size="sm" :href="$budgetUrl.'#project-timeline'">Cancel</x-filament::button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                            </li>
                        @endforeach
                        </ol>
                        @if ($idea->isApproved() && ! $idea->timelinePhases())
                            <p class="idea-detail-muted">Waiting for the innovator to submit the project timeline.</p>
                        @endif
                    </section>
                @endif

                <section class="idea-detail-card">
                    <h2>History</h2>
                    <ol class="idea-detail-history">
                        <li><strong>Idea received</strong><small>{{ $idea->created_at->timezone('Asia/Dhaka')->format('j M Y, g:i A') }} · System</small></li>
                        @if ($idea->admin_notes)
                            <li><strong>Internal notes</strong><p>{{ $idea->admin_notes }}</p></li>
                        @endif
                        @foreach ($idea->messages()->oldest()->orderBy('id')->get() as $entry)
                            <li wire:key="idea-history-{{ $entry->id }}">
                                <strong>{{ $entry->subject ?? match ($entry->kind) {
                                    'note' => 'Internal note',
                                    'call' => 'Phone call',
                                    'decision' => 'Decision',
                                    default => $entry->from_team ? 'Message to owner' : 'Reply from owner',
                                } }}</strong>
                                <small>{{ $entry->created_at->timezone('Asia/Dhaka')->format('j M, g:i A') }}@if ($entry->channel) · {{ ['email' => 'Email', 'portal' => 'My Ideas', 'email_failed' => 'Email failed'][$entry->channel] ?? $entry->channel }}@endif</small>
                                <p>{{ $entry->body }}</p>
                            </li>
                        @endforeach
                    </ol>
                    @if ($canHandle)
                        <form class="idea-detail-note" @submit.prevent="$wire.saveNote(noteKind).then(() => { if (!$wire.note) noteKind = 'note' })">
                            <input x-ref="note" wire:model="note" maxlength="3000" required aria-label="Internal note or phone call" :placeholder="noteKind === 'call' ? 'Log a phone call…' : 'Add an internal note (owner cannot see)'" />
                            <button type="submit" x-text="noteKind === 'call' ? 'Save call' : 'Save note'">Save note</button>
                        </form>
                        @error('note')<p class="idea-detail-error">{{ $message }}</p>@enderror
                    @endif
                </section>
            </div>

            <aside class="idea-detail-stack" aria-label="Owner and contact">
                <section class="idea-detail-card">
                    <h2>Idea owner</h2>
                    <p class="idea-detail-owner"><strong>{{ $idea->name }}</strong></p>
                    <p class="idea-detail-muted">{{ collect([config('rich.idea_roles.'.$idea->role, $idea->role), $idea->department, $details['team_name'] ?? null])->filter()->join(' · ') }}</p>
                    @if ($idea->phone)<p>{{ $idea->phone }}</p>@endif
                    <p>
                        @if ($canEmailOwner)
                            <a href="mailto:{{ $ownerEmail }}" class="underline">{{ $ownerEmail }}</a>
                        @else
                            {{ $ownerEmail ?: 'No email on file' }}
                        @endif
                    </p>
                    <div class="idea-detail-tools">
                        @if ($phone)
                            <a href="tel:{{ $phone }}">Call</a>
                            <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">WhatsApp</a>
                        @endif
                        @if ($canHandle)<button type="button" @click="logCall()">Log a phone call</button>@endif
                    </div>
                </section>

                @if ($leader || $team->isNotEmpty())
                    <section class="idea-detail-card">
                        <h2>Idea team</h2>
                        @if ($leader)
                            <p><strong>Team leader</strong> {{ $leader->name }}</p>
                        @endif
                        @foreach ($team as $person)
                            <p><strong>{{ $person->pivot->team_role === 'supervisor' ? 'Supervisor' : 'Team member' }}</strong> {{ $person->name }}</p>
                        @endforeach
                    </section>
                @endif

                <section id="owner-share" class="idea-detail-card">
                    <div class="idea-detail-card-heading">
                        <h2>Idea owner profit share</h2>
                        <strong>{{ $ownerShare === null ? 'Unassigned' : $ownerShare.'%' }}</strong>
                    </div>
                    @if ($canHandle)
                        <form method="POST" action="{{ route('admin.ideas.owner-share.update', $idea) }}" class="idea-detail-compose">
                            @csrf
                            @method('PUT')
                            <label for="owner-share-percentage">Owner share (%)</label>
                            <input id="owner-share-percentage" name="owner_share" type="number" inputmode="decimal" min="0" max="100" step="0.01"
                                value="{{ old('owner_share', $ownerShare) }}" required>
                            @error('owner_share', 'ownerShare')<p class="idea-detail-error" role="alert">{{ $message }}</p>@enderror
                            @if (session('owner_share_status'))<p role="status">{{ session('owner_share_status') }}</p>@endif
                            <button class="idea-detail-send" type="submit">Save owner share</button>
                        </form>
                    @endif
                </section>

                @if ($canHandle)
                    <section id="contact-owner" class="idea-detail-card idea-detail-contact" x-ref="contact">
                        <h2>Contact the owner</h2>
                        @if (session('owner_contact_status'))<p role="status">{{ session('owner_contact_status') }}</p>@endif
                        @if (session('owner_contact_error'))<p class="idea-detail-error" role="alert">{{ session('owner_contact_error') }}</p>@endif
                        @if ($canEmailOwner || $canMessageOwner)
                        <p class="idea-detail-caption">1 · Pick what you want to say</p>
                        <div class="idea-detail-tools presets">
                            @foreach (['thanks' => 'Thanks, we got it', 'more' => 'Need more info', 'meeting' => 'Invite to meeting', 'approved' => 'Approved', 'declined' => 'Not selected'] as $key => $label)
                                <button type="button" @click="choose(@js($key))" :aria-pressed="template === @js($key)">{{ $label }}</button>
                            @endforeach
                        </div>
                        <form method="POST" action="{{ route('admin.ideas.contact', $idea) }}" class="idea-detail-compose" @submit="$refs.sendOwnerMessage.disabled = true">
                            @csrf
                            <input type="hidden" name="template" :value="template">
                            <p class="idea-detail-caption">2 · Check the message</p>
                            <input type="text" name="subject" x-ref="subject" value="{{ old('subject') }}" maxlength="200" required aria-label="Subject" placeholder="Subject">
                            <textarea name="message" x-ref="message" rows="6" maxlength="3000" required aria-label="Message to the owner" placeholder="Write a message…">{{ old('message') }}</textarea>
                            <div x-show="template === 'meeting'" x-cloak class="idea-detail-meeting">
                                <label>Date<input type="date" name="meetingDate" x-ref="meetingDate" value="{{ old('meetingDate') }}" :disabled="template !== 'meeting'" :required="template === 'meeting'"></label>
                                <label>Time (Dhaka)<input type="time" name="meetingTime" x-ref="meetingTime" value="{{ old('meetingTime') }}" :disabled="template !== 'meeting'" :required="template === 'meeting'"></label>
                                <label>Place or meeting link<input name="meetingPlace" x-ref="meetingPlace" value="{{ old('meetingPlace') }}" maxlength="200" :disabled="template !== 'meeting'" :required="template === 'meeting'"></label>
                            </div>
                            <fieldset>
                                <legend class="idea-detail-caption">3 · Send by</legend>
                                <div class="idea-detail-channel">
                                    @php($channel = old('channel', $canEmailOwner ? 'email' : 'portal'))
                                    @if ($canEmailOwner)<label><input type="radio" name="channel" value="email" @checked($channel === 'email') required> Email</label>@endif
                                    @if ($canMessageOwner)<label><input type="radio" name="channel" value="portal" @checked($channel === 'portal') required> Only in My Ideas</label>@endif
                                </div>
                            </fieldset>
                            @foreach (['subject', 'message', 'channel', 'meetingDate', 'meetingTime', 'meetingPlace'] as $field)
                                @error($field, 'ownerContact')<p class="idea-detail-error" role="alert">{{ $message }}</p>@enderror
                            @endforeach
                            <button class="idea-detail-send" type="submit" x-ref="sendOwnerMessage">Send to {{ str($idea->name)->explode(' ')->first() }}</button>
                            <small class="idea-detail-muted">Sent messages appear in History.</small>
                        </form>
                        @else
                            <p class="idea-detail-muted">The owner has no valid email address or linked Innovator account.</p>
                        @endif
                    </section>
                @endif
            </aside>
        </div>
    </div>
    @include('filament.pages.partials.idea-submission-detail-styles')
</x-filament-panels::page>
