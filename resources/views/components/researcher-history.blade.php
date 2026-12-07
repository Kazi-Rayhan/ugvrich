@props(['group', 'heading', 'rows' => [], 'requireFields' => true])

@php
    $fields = \App\Support\RegistrationHistory::GROUPS[$group];
    $rows = is_array($rows) ? array_values($rows) : [];
@endphp

<div data-group="{{ $group }}" x-data="{
    index: {{ count($rows) }},
    count: {{ count($rows) }},
    addRow() {
        this.$refs.rows.insertAdjacentHTML('beforeend', this.$refs.rowTemplate.innerHTML.replaceAll('__index__', this.index++))
        this.count++
        const row = this.$refs.rows.lastElementChild
        row.querySelector('[data-remove]').hidden = false
        row.querySelector('input').focus()
    },
    removeRow(event) {
        const button = event.target.closest('[data-remove]')
        if (!button) return
        button.closest('fieldset').remove()
        this.count--
        this.$refs.add.focus()
    },
}" x-init="$refs.rows.querySelectorAll('[data-remove]').forEach(button => button.hidden = false)">
    <div class="space-y-3" x-ref="rows" @click="removeRow($event)">
        @foreach ($rows as $row)
            @include('consultancy.fields', ['index' => $loop->index, 'row' => $row])
        @endforeach
    </div>
    <template x-ref="rowTemplate">@include('consultancy.fields', ['index' => '__index__', 'row' => []])</template>
    <button type="button" x-cloak x-ref="add" @click="addRow()"
            :disabled="count >= 15" class="mt-3 rounded-xl border border-brand-200 px-4 py-2.5 text-sm font-semibold text-brand-700 hover:bg-brand-50 disabled:opacity-50">
        {{ __('researcher.auth.registration_add_entry') }}
    </button>
</div>
