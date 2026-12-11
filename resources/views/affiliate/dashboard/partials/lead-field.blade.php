{{-- One of a programme's own lead questions. $input is the field, $error its message, $old the value sent back. --}}
@php
    $id = 'lead-f'.$input->id;
    $class = 'w-full min-h-11 rounded-lg border border-ink-300 bg-white px-3 text-[15px] text-ink-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-600 aria-invalid:border-rose-500';
    $upload = 'w-full rounded-lg border border-dashed border-ink-300 bg-white p-2 text-[14px] text-ink-700 file:mr-3 file:min-h-9 file:cursor-pointer file:rounded-md file:border-0 file:bg-navy-50 file:px-3 file:font-semibold file:text-navy-800 hover:file:bg-navy-100 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-600 aria-invalid:border-rose-500';
    $describedBy = trim(($input->help ? $id.'-help ' : '').($error ? $id.'-error' : ''));
@endphp
<div @class(['grid content-start gap-1.5', 'sm:col-span-2' => in_array($input->type, ['textarea', 'file', 'image'], true)])>
    <label for="{{ $id }}" class="text-[14px] font-semibold">
        {{ $input->label }}
        @unless ($input->is_required)<span class="font-normal text-ink-500">({{ __('affiliate.leads.optional') }})</span>@endunless
    </label>
    @switch($input->type)
        @case('textarea')
            <textarea id="{{ $id }}" name="{{ $input->inputName() }}" rows="3" maxlength="5000" @required($input->is_required)
                      class="{{ $class }} py-2" @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>{{ $old }}</textarea>
            @break
        @case('number')
            <input id="{{ $id }}" name="{{ $input->inputName() }}" type="text" inputmode="decimal" value="{{ $old }}" @required($input->is_required)
                   class="{{ $class }}" @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
            @break
        @case('date')
            <input id="{{ $id }}" name="{{ $input->inputName() }}" type="date" value="{{ $old }}" @required($input->is_required)
                   class="{{ $class }}" @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
            @break
        @case('file')
        @case('image')
            <input id="{{ $id }}" name="{{ $input->inputName() }}" type="file" accept="{{ $input->accept() }}" @required($input->is_required)
                   class="{{ $upload }}" @if ($error) aria-invalid="true" @endif aria-describedby="{{ trim($id.'-limit '.$describedBy) }}">
            <span id="{{ $id }}-limit" class="text-[13px] text-ink-500">
                {{ __($input->type === 'image' ? 'affiliate.leads.image_limit' : 'affiliate.leads.file_limit', ['size' => \App\Models\Affiliate::taka(intdiv($input->type === 'image' ? \App\Models\AffiliateProgrammeField::IMAGE_MAX_KB : \App\Models\AffiliateProgrammeField::FILE_MAX_KB, 1024) * 100)]) }}
            </span>
            @break
        @default
            <input id="{{ $id }}" name="{{ $input->inputName() }}" type="text" maxlength="255" value="{{ $old }}" @required($input->is_required)
                   class="{{ $class }}" @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
    @endswitch
    @if ($input->help)<span id="{{ $id }}-help" class="text-[13px] text-ink-600">{{ $input->help }}</span>@endif
    @if ($error)<span id="{{ $id }}-error" class="text-[13px] font-medium text-rose-700">{{ $error }}</span>@endif
</div>
