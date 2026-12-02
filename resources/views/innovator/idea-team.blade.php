<section id="idea-team" class="innovator-panel scroll-mt-20">
    <div class="innovator-roster-heading">
        <h2><x-ui-icon name="users" class="size-5 text-brand-700" />{{ __('innovator.membership.idea_team') }}</h2>
        @if (! ($showAssignmentForm ?? false) && $ownsIdea && $user->canLeadInnovatorIdea())
            <a href="{{ route('innovator.ideas.team.show', $idea) }}" class="innovator-roster-action">
                <x-ui-icon name="plus" class="size-4" />{{ __('innovator.membership.manage_team') }}
            </a>
        @endif
    </div>
    <ul class="innovator-roster">
        @foreach (collect([$idea->user])->filter()->concat($team) as $teammate)
            @php($role = $teammate->pivot?->team_role ?? 'leader')
            <li class="innovator-roster-row" data-role="{{ $role }}">
                <span class="innovator-roster-avatar">
                    <x-ui-icon :name="$role === 'supervisor' ? 'shield' : 'user'" class="size-5" />
                </span>
                <span class="innovator-roster-name">{{ $teammate->name }}</span>
                <span class="innovator-roster-role">{{ __('innovator.membership.roles.'.$role) }}</span>
            </li>
        @endforeach
    </ul>
    @if ($showAssignmentForm ?? false)
        <form method="POST" action="{{ route('innovator.ideas.team', $idea) }}" class="mt-4" x-data="ideaTeamScanner"
              @keydown.escape="stop()" @pagehide.window="stop()"
              data-camera-unavailable="{{ __('innovator.membership.camera_unavailable') }}"
              data-camera-error="{{ __('innovator.membership.camera_error') }}"
              data-invalid-qr="{{ __('innovator.membership.invalid_qr') }}"
              data-id-scanned="{{ __('innovator.membership.id_scanned') }}">
            @csrf
            <p class="mb-3 text-sm text-ink-600">{{ __('innovator.membership.ids_hint') }}</p>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach (['team_member_ids', 'supervisor_ids'] as $field)
                    <label class="grid gap-1 text-sm font-semibold text-ink-700">
                        {{ __('innovator.membership.'.$field) }}
                        <textarea name="{{ $field }}" rows="2" maxlength="800" spellcheck="false" class="rounded-lg border border-ink-300 p-2 font-mono text-xs" placeholder="INV-…">{{ old($field) }}</textarea>
                        @error($field)
                            <span class="text-sm text-red-700">{{ $message }}</span>
                        @enderror
                    </label>
                @endforeach
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-3" x-cloak>
                <button type="button" class="btn-ghost" @click="start('team_member_ids')" :disabled="scanning">{{ __('innovator.membership.scan_member') }}</button>
                <button type="button" class="btn-ghost" @click="start('supervisor_ids')" :disabled="scanning">{{ __('innovator.membership.scan_supervisor') }}</button>
                <button type="button" class="btn-ghost" x-show="scanning" @click="stop()">{{ __('innovator.membership.stop_scan') }}</button>
                <button type="button" class="btn-ghost" x-show="photoAvailable" @click="$refs.photo.click()">{{ __('innovator.membership.scan_photo') }}</button>
            </div>
            <input type="file" x-ref="photo" accept="image/*" capture="environment" hidden @change="readPhoto($el)">
            <video x-ref="video" x-show="scanning" x-cloak autoplay playsinline muted class="mt-3 max-h-80 w-full max-w-md rounded-lg bg-navy-900"></video>
            <p x-show="message" x-cloak x-text="message" aria-live="polite" class="mt-2 text-sm text-ink-700"></p>
            <button type="submit" class="btn-primary mt-3">{{ __('innovator.membership.add_team') }}</button>
        </form>
    @endif
</section>
