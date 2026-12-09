{{-- One row of the lead form builder. $i is the row key; $question the row's values, empty for a blank row. --}}
@php
    $q = fn (string $key) => $question[$key] ?? null;
    $name = fn (string $key) => "questions[$i][$key]";
    $field = 'w-full min-h-10 rounded-lg border border-ink-300 bg-white px-3 text-[14px] font-normal text-ink-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600';
    $label = 'grid gap-1 text-[13px] font-semibold text-ink-700';
    $tool = 'grid size-9 cursor-pointer place-items-center rounded-lg border border-ink-200 text-ink-600 hover:bg-ink-50 focus-visible:outline-2 focus-visible:outline-teal-600';
@endphp
<li data-question class="grid gap-3 rounded-xl border border-ink-200 bg-ink-50/50 p-4">
    @if ($q('id'))<input type="hidden" name="{{ $name('id') }}" value="{{ $q('id') }}">@endif
    <div data-question-body class="grid gap-3 sm:grid-cols-[12rem_minmax(0,1fr)_minmax(0,1fr)]">
        <label class="{{ $label }}">
            {{ __('affiliate_manage.form.type') }}
            <select name="{{ $name('type') }}" class="{{ $field }}">
                @foreach (\App\Models\AffiliateProgrammeField::TYPES as $type)
                    <option value="{{ $type }}" @selected(($q('type') ?? 'text') === $type)>{{ __('affiliate_manage.form.types.'.$type) }}</option>
                @endforeach
            </select>
        </label>
        <label class="{{ $label }}">
            {{ __('affiliate_manage.form.question') }} ({{ __('affiliate_manage.form.english') }})
            <input type="text" name="{{ $name('label') }}" value="{{ $q('label') }}" maxlength="120" class="{{ $field }}">
        </label>
        <label class="{{ $label }}">
            {{ __('affiliate_manage.form.question') }} ({{ __('affiliate_manage.form.bangla') }})
            <input type="text" lang="bn" name="{{ $name('label_bn') }}" value="{{ $q('label_bn') }}" maxlength="120" class="{{ $field }}">
        </label>
        <span class="hidden sm:block" aria-hidden="true"></span>
        <label class="{{ $label }}">
            {{ __('affiliate_manage.form.help') }} ({{ __('affiliate_manage.form.english') }})
            <input type="text" name="{{ $name('help') }}" value="{{ $q('help') }}" maxlength="255" class="{{ $field }}">
        </label>
        <label class="{{ $label }}">
            {{ __('affiliate_manage.form.help') }} ({{ __('affiliate_manage.form.bangla') }})
            <input type="text" lang="bn" name="{{ $name('help_bn') }}" value="{{ $q('help_bn') }}" maxlength="255" class="{{ $field }}">
        </label>
    </div>
    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-[14px] font-semibold text-ink-800">
        <label class="inline-flex min-h-9 cursor-pointer items-center gap-2">
            <input type="checkbox" name="{{ $name('required') }}" value="1" @checked($q('required')) class="size-4 accent-teal-700"> {{ __('affiliate_manage.form.required') }}
        </label>
        @if ($q('id'))
            <label class="inline-flex min-h-9 cursor-pointer items-center gap-2 text-rose-700">
                <input type="checkbox" name="{{ $name('remove') }}" value="1" @checked($q('remove')) data-question-remove class="size-4 accent-rose-700"> {{ __('affiliate_manage.form.remove') }}
            </label>
        @else
            <button type="button" data-question-drop hidden class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-lg px-2 text-rose-700 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-teal-600">
                <x-ui-icon name="x" class="size-4" /> {{ __('affiliate_manage.form.remove') }}
            </button>
        @endif
        <span class="ml-auto flex gap-2">
            <button type="button" data-question-move="up" class="{{ $tool }}" aria-label="{{ __('affiliate_manage.form.up') }}"><x-ui-icon name="chevron-down" class="size-4 rotate-180" /></button>
            <button type="button" data-question-move="down" class="{{ $tool }}" aria-label="{{ __('affiliate_manage.form.down') }}"><x-ui-icon name="chevron-down" class="size-4" /></button>
        </span>
    </div>
</li>
