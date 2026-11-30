<div x-data="{ files: '' }">
    <label class="expert-proof-upload">
        <span><strong>{{ $label }}</strong> <span>{{ $hint }}</span></span>
        <span class="expert-proof-action" x-text="files || '{{ $field === 'photo' ? 'Choose file' : 'Upload' }}'">Upload</span>
        <input type="file" class="sr-only" name="{{ $field }}{{ $limit > 1 ? '[]' : '' }}" accept="{{ $accept }}" x-ref="{{ $field }}"
               @if ($limit > 1) multiple @endif @if ($required ?? false) required @endif
               @change="files = checkFiles($event.target, {{ $max }}, {{ $limit }})">
    </label>
    <button type="button" class="expert-file-clear" x-show="files" x-cloak @click="$refs.{{ $field }}.value = ''; $refs.{{ $field }}.setCustomValidity(''); files = ''">Remove files</button>
</div>
