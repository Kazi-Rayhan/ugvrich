<x-filament-panels::page>
    @php
        $idea = $this->getRecord();
        $details = $idea->details ?? [];
        $items = $details['items'] ?? [];
        $total = collect($items)->sum(fn ($item) => (int) $item['quantity'] * (int) round((float) $item['price'] * 100));
        $money = fn (int $paisa) => number_format($paisa / 100, $paisa % 100 === 0 ? 0 : 2);
        $canHandle = auth()->user()->can('update', $idea);
        $phone = preg_replace('/[^0-9+]/', '', $idea->phone ?? '');
        $whatsapp = str_starts_with($phone, '01') ? '88'.$phone : ltrim($phone, '+');
        $templates = [
            'thanks' => ['Thanks, we received your idea', 'Thank you for submitting your idea. The Innovation Wing will review it and contact you about the next step.'],
            'more' => ['More information about your idea', 'Could you share more detail about your idea so we can continue our review?'],
            'meeting' => ['Meeting about your idea', 'We would like to meet with you to learn more about your idea. Please let us know if the time below works for you.'],
            'shortlisted' => ['Your idea was shortlisted', 'Your idea has been shortlisted for further review. We will contact you about the next step.'],
            'declined' => ['Update on your idea submission', 'Thank you for sharing your idea with us. We are unable to take it forward at this time.'],
        ];
    @endphp

    <div class="idea-detail" x-data="{
        template: '', noteKind: 'note', templates: @js($templates), owner: @js($idea->name),
        choose(key) {
            const [subject, body] = this.templates[key];
            this.template = key;
            this.$wire.subject = subject;
            this.$wire.message = 'Dear ' + this.owner + ',\n\n' + body;
            if (key !== 'meeting') {
                this.$wire.meetingDate = null;
                this.$wire.meetingTime = null;
                this.$wire.meetingPlace = null;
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
            <span class="idea-detail-badge">{{ str($idea->status)->replace('_', ' ')->title() }}</span>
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
                    <div class="idea-detail-card-heading"><h2>Money asked</h2><strong>{{ $items ? 'Tk '.$money($total) : '—' }}</strong></div>
                    @if ($items)
                        <table class="idea-detail-budget">
                            <thead class="idea-detail-sr"><tr><th scope="col">Item</th><th scope="col">Amount (Tk)</th></tr></thead>
                            <tbody>
                                @foreach ($items as $item)
                                    <tr><td>{{ $item['name'] }} @if ((int) $item['quantity'] !== 1) × {{ $item['quantity'] }} @endif</td><td>{{ $money((int) $item['quantity'] * (int) round((float) $item['price'] * 100)) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="idea-detail-muted">No itemized budget submitted.</p>
                    @endif
                </section>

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
                    <p>{{ $idea->email }}</p>
                    <div class="idea-detail-tools">
                        @if ($phone)
                            <a href="tel:{{ $phone }}">Call</a>
                            <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">WhatsApp</a>
                        @endif
                        @if ($canHandle)<button type="button" @click="logCall()">Log a phone call</button>@endif
                    </div>
                </section>

                @if ($canHandle)
                    <section class="idea-detail-card idea-detail-contact" x-ref="contact">
                        <h2>Contact the owner</h2>
                        <p class="idea-detail-caption">1 · Pick what you want to say</p>
                        <div class="idea-detail-tools presets">
                            @foreach (['thanks' => 'Thanks, we got it', 'more' => 'Need more info', 'meeting' => 'Invite to meeting', 'shortlisted' => 'Shortlisted', 'declined' => 'Not selected'] as $key => $label)
                                <button type="button" @click="choose(@js($key))" :aria-pressed="template === @js($key)">{{ $label }}</button>
                            @endforeach
                        </div>
                        <form wire:submit="sendOwnerMessage" class="idea-detail-compose">
                            <p class="idea-detail-caption">2 · Check the message</p>
                            <input type="text" wire:model="subject" maxlength="200" required aria-label="Subject" placeholder="Subject">
                            <textarea wire:model="message" rows="6" maxlength="3000" required aria-label="Message to the owner" placeholder="Write a message…"></textarea>
                            <div x-show="template === 'meeting'" x-cloak class="idea-detail-meeting">
                                <label>Date<input type="date" wire:model="meetingDate" :required="template === 'meeting'"></label>
                                <label>Time (Dhaka)<input type="time" wire:model="meetingTime" :required="template === 'meeting'"></label>
                                <label>Place or meeting link<input wire:model="meetingPlace" maxlength="200" :required="template === 'meeting'"></label>
                            </div>
                            <fieldset>
                                <legend class="idea-detail-caption">3 · Send by</legend>
                                <div class="idea-detail-channel">
                                    <label><input type="radio" wire:model="channel" value="email"> Email</label>
                                    @if ($idea->user_id)<label><input type="radio" wire:model="channel" value="portal"> Only in My Ideas</label>@endif
                                </div>
                            </fieldset>
                            @foreach (['subject', 'message', 'channel', 'meetingDate', 'meetingTime', 'meetingPlace'] as $field)
                                @error($field)<p class="idea-detail-error">{{ $message }}</p>@enderror
                            @endforeach
                            <button class="idea-detail-send" type="submit" wire:loading.attr="disabled" wire:target="sendOwnerMessage">Send to {{ str($idea->name)->explode(' ')->first() }}</button>
                            <small class="idea-detail-muted">Sent messages appear in History.</small>
                        </form>
                    </section>
                @endif
            </aside>
        </div>
    </div>
    @include('filament.pages.partials.idea-submission-detail-styles')
</x-filament-panels::page>
