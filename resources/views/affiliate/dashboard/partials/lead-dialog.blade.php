{{--
    "Create lead", opened from any button carrying data-lead-programme.
    Without script those buttons are links to the leads page, where this same
    form shows inline ($inline). It reopens by itself after a failed submit.

    Name and phone are asked on every lead; each joined programme's own
    questions sit in a fieldset that is enabled only while that programme is
    chosen, so a hidden form's required fields never block the one in view.
--}}
@php
    $joined = \App\Models\AffiliateProgramme::joinable()->with('fields')->get()->filter(fn ($p) => $affiliate->hasJoined($p->slug))->keyBy('slug');
    $offered = config('rich.ugv_courses', []);
    $bag = $errors->getBag('lead');
    $selected = old('programme', $preselect ?? $joined->keys()->first());
    $inline ??= false;
    $field = 'w-full min-h-11 rounded-lg border border-ink-300 bg-white px-3 text-[15px] text-ink-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-600 aria-invalid:border-rose-500';
@endphp

@if ($joined->isNotEmpty())
    <{{ $inline ? 'section' : 'dialog' }} id="{{ $inline ? 'lead-form' : 'lead-dialog' }}" @if (! $inline && $bag->any()) data-reopen @endif
        @class(['aff-lead rounded-2xl border border-ink-200 bg-white p-0 text-ink-900',
            'm-auto w-[min(40rem,calc(100vw-2rem))] shadow-2xl backdrop:bg-navy-900/50' => ! $inline])>
        <form method="POST" action="{{ route('affiliate.leads.store') }}" enctype="multipart/form-data" class="space-y-5 p-6 sm:p-7" data-lead-form>
            @csrf
            <div class="flex items-start gap-3">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-gold-100 text-gold-700"><x-ui-icon name="document" class="size-6" /></span>
                <div>
                    <h2 class="font-display text-[20px] font-bold">{{ __('affiliate.leads.create_title') }}</h2>
                    <p class="mt-0.5 text-[14px] text-ink-600">{{ __('affiliate.leads.early') }}</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1.5 text-[14px] font-semibold sm:col-span-2">
                    {{ __('affiliate.leads.programme') }}
                    <select name="programme" class="{{ $field }}" data-lead-select>
                        @foreach ($joined as $key => $programme)
                            <option value="{{ $key }}" @selected($selected === $key) @if ($programme->asks_course) data-courses @endif>{{ $programme->title }}</option>
                        @endforeach
                    </select>
                    @if ($bag->has('programme'))<span class="text-[13px] font-medium text-rose-700">{{ $bag->first('programme') }}</span>@endif
                </label>
                @foreach (['name' => ['text', 'off'], 'phone' => ['tel', 'off']] as $name => [$type, $auto])
                    <label class="grid gap-1.5 text-[14px] font-semibold">
                        {{ __("affiliate.leads.$name") }}
                        <input name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $auto }}" required value="{{ old($name) }}" class="{{ $field }}" @if ($bag->has($name)) aria-invalid="true" @endif>
                        @if ($bag->has($name))<span class="text-[13px] font-medium text-rose-700">{{ $bag->first($name) }}</span>@endif
                    </label>
                @endforeach
                @foreach ($joined as $key => $programme)
                    @php($active = $selected === $key)
                    <fieldset data-lead-fields="{{ $key }}" class="grid gap-4 sm:col-span-2 sm:grid-cols-2" @unless ($active) hidden disabled @endunless>
                        <legend class="sr-only">{{ $programme->title }}</legend>
                        @if ($closedNote = $programme->leadWindowMessage())
                            <p class="flex items-start gap-2 rounded-xl border border-gold-300 bg-gold-50 p-3 text-[14px] font-medium text-ink-800 sm:col-span-2">
                                <x-ui-icon name="calendar" class="mt-0.5 size-4 shrink-0 text-gold-700" /> {{ $closedNote }}
                            </p>
                        @endif
                        @if ($programme->hasTiers() && count($programme->tiers()) === 1)
                            {{-- One rate for every admission: nothing to choose, so it is stated. --}}
                            @php($tier = collect($programme->tiers())->first())
                            <p class="flex items-start gap-2 rounded-xl border border-brand-200 bg-brand-50 p-3 text-[14px] font-medium text-ink-800 sm:col-span-2">
                                <x-ui-icon name="star" class="mt-0.5 size-4 shrink-0 text-brand-700" />
                                {{ __('affiliate.leads.single_rate', ['points' => \App\Models\Affiliate::digits(number_format($tier['points']))]) }}
                            </p>
                        @elseif ($programme->hasTiers())
                            <div class="grid gap-1.5 sm:col-span-2" role="radiogroup" aria-labelledby="level-{{ $key }}">
                                <span id="level-{{ $key }}" class="text-[14px] font-semibold">{{ __('affiliate.leads.level') }}</span>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach ($programme->tiers() as $tierKey => $tier)
                                        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-ink-300 bg-white px-3 py-2 text-[15px] has-checked:border-brand-600 has-checked:bg-brand-50 has-focus-visible:outline-2 has-focus-visible:outline-brand-600">
                                            <input type="radio" name="level" value="{{ $tierKey }}" required class="size-4 accent-brand-600" @checked($active && old('level') === $tierKey)>
                                            <span class="min-w-0">
                                                <span class="block font-semibold">{{ $tier['label'] }}</span>
                                                <span class="block text-[13px] text-ink-600">{{ __('affiliate.reward.points', ['points' => \App\Models\Affiliate::digits(number_format($tier['points']))]) }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @if ($active && $bag->has('level'))<span class="text-[13px] font-medium text-rose-700">{{ $bag->first('level') }}</span>@endif
                            </div>
                        @endif
                        @if ($programme->asks_course)
                            <label class="grid gap-1.5 text-[14px] font-semibold">
                                {{ __('affiliate.leads.course') }}
                                {{-- Grouped by level, so choosing a level leaves only its own programmes. --}}
                                @php($groups = collect($programme->tiers())->filter(fn ($tier, $level) => ! empty($offered[$level]))->map(fn ($tier, $level) => ['label' => $tier['label'], 'courses' => $offered[$level]])->whenEmpty(fn () => collect(['' => ['label' => null, 'courses' => array_merge(...array_values($offered))]])))
                                <select name="course" required data-course-select class="{{ $field }}" @if ($active && $bag->has('course')) aria-invalid="true" @endif>
                                    <option value="">{{ __('affiliate.leads.course_pick') }}</option>
                                    @foreach ($groups as $level => $group)
                                        @if ($group['label'])
                                            <optgroup label="{{ $group['label'] }}" data-level="{{ $level }}">
                                        @endif
                                        @foreach ($group['courses'] as $course)
                                            <option value="{{ $course }}" @selected($active && old('course') === $course)>{{ $course }}</option>
                                        @endforeach
                                        @if ($group['label'])
                                            </optgroup>
                                        @endif
                                    @endforeach
                                </select>
                                @if ($active && $bag->has('course'))<span class="text-[13px] font-medium text-rose-700">{{ $bag->first('course') }}</span>@endif
                            </label>
                        @endif
                        @foreach ($programme->fields as $input)
                            @include('affiliate.dashboard.partials.lead-field', ['input' => $input, 'error' => $active ? $bag->first($input->ruleKey()) : null, 'old' => $active ? old($input->ruleKey()) : null])
                        @endforeach
                    </fieldset>
                @endforeach
            </div>

            <div class="flex flex-wrap justify-end gap-3">
                @unless ($inline)
                    <button type="button" data-lead-close class="min-h-11 cursor-pointer rounded-lg border border-navy-700 px-5 text-[15px] font-semibold text-navy-700 hover:bg-navy-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">{{ __('affiliate.leads.cancel') }}</button>
                @endunless
                <button type="submit" class="min-h-11 cursor-pointer rounded-lg bg-gold-400 px-5 text-[15px] font-bold text-navy-900 hover:bg-gold-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">{{ __('affiliate.leads.submit') }}</button>
            </div>
        </form>
    </{{ $inline ? 'section' : 'dialog' }}>

    <script>
        // Show and enable only the chosen programme's questions, in the dialog and the inline form.
        document.querySelectorAll('[data-lead-form]:not([data-fields-ready])').forEach((form) => {
            form.dataset.fieldsReady = '1';
            const select = form.querySelector('[data-lead-select]');
            const sync = () => form.querySelectorAll('[data-lead-fields]').forEach((set) => {
                const on = set.dataset.leadFields === select.value;
                set.hidden = !on;
                set.disabled = !on;
            });
            select.addEventListener('change', sync);
            // A course list follows the level: undergraduate shows bachelor's programmes, master's its own.
            form.querySelectorAll('[data-course-select]').forEach((courses) => {
                const set = courses.closest('[data-lead-fields]') ?? form;
                const pick = () => {
                    const level = set.querySelector('[name=level]:checked')?.value;
                    courses.querySelectorAll('optgroup[data-level]').forEach((group) => {
                        const off = Boolean(level) && group.dataset.level !== level;
                        group.hidden = off;
                        group.disabled = off;
                    });
                    if (courses.selectedOptions[0]?.parentElement.disabled) courses.value = '';
                };
                set.querySelectorAll('[name=level]').forEach((radio) => radio.addEventListener('change', pick));
                pick();
            });
        });
        (() => {
            const dialog = document.getElementById('lead-dialog');
            if (!dialog || dialog.dataset.ready) return;
            dialog.dataset.ready = '1';
            if (dialog.hasAttribute('data-reopen')) dialog.showModal();
            document.querySelectorAll('[data-lead-programme]').forEach((trigger) => trigger.addEventListener('click', (event) => {
                event.preventDefault();
                const select = dialog.querySelector('[data-lead-select]');
                if (trigger.dataset.leadProgramme) select.value = trigger.dataset.leadProgramme;
                select.dispatchEvent(new Event('change'));
                dialog.showModal();
                dialog.querySelector('[name=name]').focus();
            }));
            dialog.querySelector('[data-lead-close]')?.addEventListener('click', () => dialog.close());
        })();
    </script>
@endif
