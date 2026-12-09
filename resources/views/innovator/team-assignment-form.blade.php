<form method="POST" action="{{ $action }}" class="mt-4" x-data="ideaTeamScanner"
      @keydown.escape="stop()" @pagehide.window="stop()"
      data-camera-unavailable="{{ __('innovator.membership.camera_unavailable') }}"
      data-camera-error="{{ __('innovator.membership.camera_error') }}"
      data-camera-prompt="{{ __('innovator.membership.camera_prompt') }}"
      data-invalid-qr="{{ __('innovator.membership.invalid_qr') }}"
      data-id-scanned="{{ __('innovator.membership.id_scanned') }}">
    @csrf
    <p class="mb-3 text-sm text-ink-600">{{ $hint }}</p>
    <div class="grid gap-3 sm:grid-cols-2">
        @foreach ($fields as $field => $scanLabel)
            <label class="grid gap-1 text-sm font-semibold text-ink-700">
                {{ $labelOverrides[$field] ?? __('innovator.membership.'.($fieldLabels[$field] ?? $field)) }}
                <textarea name="{{ $field }}" rows="2" maxlength="800" spellcheck="false" class="rounded-lg border border-ink-300 p-2 font-mono text-xs" placeholder="INV-…" @required(in_array($field, $requiredFields ?? (isset($fieldLabels) ? ['supervisor_ids'] : []), true))>{{ old($field, $selectedIds[$field] ?? null) }}</textarea>
                @error($field)
                    <span class="text-sm text-red-700">{{ $message }}</span>
                @enderror
            </label>
        @endforeach
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-3" x-cloak>
        @foreach ($fields as $field => $scanLabel)
            <button type="button" class="btn-ghost" @click="start('{{ $field }}')" :disabled="scanning">{{ $scanLabelOverrides[$field] ?? __('innovator.membership.'.$scanLabel) }}</button>
        @endforeach
        <button type="button" class="btn-ghost" x-show="scanning" @click="stop()">{{ __('innovator.membership.stop_scan') }}</button>
    </div>
    <video x-ref="video" x-show="scanning" x-cloak autoplay playsinline muted class="mt-3 max-h-80 w-full max-w-md rounded-lg bg-navy-900"></video>
    <p x-show="message" x-cloak x-text="message" aria-live="polite" class="mt-2 text-sm text-ink-700"></p>
    <button type="submit" class="btn-primary mt-3" @if ($accountForm ?? false) formnovalidate @endif>{{ $button }}</button>
    @if ($accountForm ?? false)
        @include('pages.partials.admin-idea-team-account')
    @endif
</form>
