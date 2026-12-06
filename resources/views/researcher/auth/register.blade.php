@php
    $affiliation = old('affiliation', match ($category) {
        'faculty', 'student' => 'ugv',
        'external' => 'external',
        'partner', 'institutional' => 'partner',
        default => $savedProfile['affiliation'] ?? '',
    });
    $memberType = old('member_type', in_array($category, ['faculty', 'student'], true) ? $category : ($savedProfile['member_type'] ?? ''));
    $department = old('department', $savedProfile['department'] ?? null);
    $profileLinks = [
        'google_scholar' => 'Google Scholar',
        'orcid' => 'ORCID',
        'researchgate' => 'ResearchGate',
        'profile_website' => __('researcher.auth.registration_other_profile'),
    ];
    $historyGroups = \App\Support\RegistrationHistory::GROUPS;
    $personalHeading = __('researcher.auth.registration_personal');
    $historyHeadings = [
        'education' => __('researcher.auth.registration_education'),
        'occupations' => __('researcher.auth.registration_occupation'),
        'experience' => __('researcher.auth.registration_experience'),
    ];
@endphp

<x-researcher-auth :wide="true" :title="__('researcher.auth.register_title')" :lead="__('researcher.auth.register_lead')">
    <x-slot:sidebar>
        <aside class="relative isolate hidden min-h-full overflow-hidden rounded-l-[calc(var(--radius-3xl)-1px)] bg-auth-panel px-9 py-10 text-white lg:flex lg:flex-col xl:px-11 xl:py-12">
            <h2 class="font-display text-4xl font-bold leading-tight tracking-tight !text-auth-heading">{{ __('researcher.portal') }}</h2>
            <img src="{{ asset('media/auth/portal-atlas.svg') }}" alt="" width="448" height="190" class="mx-auto my-9 h-auto w-full max-w-90">
        </aside>
    </x-slot:sidebar>

    <x-slot:header>
        <header class="px-4 pt-7 sm:px-9 sm:pt-10 xl:px-12">
            <div class="mb-4 flex justify-end"><x-language-switch /></div>
            <a class="mb-4 inline-flex items-center gap-2 text-sm font-semibold text-brand-700" href="{{ route('researcher.register.account', ['choose' => 1]) }}">
                <span aria-hidden="true">←</span>{{ __('researcher.auth.registration_change_path') }}
            </a>
            <h1 class="font-display text-3xl font-bold leading-tight tracking-tight text-ink-950 sm:text-[2.25rem]">{{ __('researcher.auth.register_title') }}</h1>
            <p class="mt-2 text-sm leading-relaxed text-ink-600 sm:text-base">{{ __('researcher.auth.register_lead') }}</p>
        </header>
    </x-slot:header>

    <form id="researcher-registration" method="POST" action="{{ route('researcher.register.store') }}" class="space-y-6 px-4 pt-6 pb-7 sm:px-9 sm:pb-9 xl:px-12"
        x-data="{ affiliation: @js($affiliation), memberType: @js($memberType) }">
        @csrf

        <div class="hidden" aria-hidden="true">
            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>

        <div hidden data-progress class="border-b border-ink-100 pb-5">
            <p class="mb-2 text-xs font-semibold text-brand-800 sm:sr-only" aria-live="polite" data-progress-label></p>
            <ol class="grid grid-cols-4 gap-2" aria-label="{{ __('researcher.auth.registration_steps') }}">
                @foreach ([$personalHeading, ...array_values($historyHeadings)] as $label)
                    <li data-step-marker class="group min-w-0 text-ink-600 aria-[current=step]:text-brand-800 data-[complete]:text-brand-800">
                        <span aria-hidden="true" class="block h-1 rounded-full bg-ink-100 group-data-[complete]:bg-brand-300 group-aria-[current=step]:bg-brand-600"></span>
                        <span class="sr-only text-xs font-semibold leading-tight sm:not-sr-only sm:mt-2 sm:block">{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        </div>

        <section class="space-y-5" data-step="{{ $personalHeading }}"
            data-invalid="{{ $errors->hasAny(['name', 'email', 'password', 'affiliation', 'member_type', 'designation', 'student_id', 'department', 'organization', ...array_keys($profileLinks)]) ? 'yes' : 'no' }}">
            <h2 class="font-display text-xl font-bold tracking-tight sm:text-2xl" tabindex="-1">{{ $personalHeading }}</h2>
            @auth
                <p>{{ __('portals.using_account', ['email' => auth()->user()->email]) }}</p>
            @else
            <div>
                <label for="name" class="field-label">{{ __('researcher.auth.name') }}</label>
                <input id="name" name="name" type="text" required autofocus value="{{ old('name') }}" autocomplete="name" class="field-input mt-2">
            </div>

            <div>
                <label for="email" class="field-label">{{ __('researcher.auth.email') }}</label>
                <input id="email" name="email" type="email" required value="{{ old('email') }}" autocomplete="email" class="field-input mt-2">
            </div>
            @endauth

            <div>
                <label for="affiliation" class="field-label">{{ __('researcher.auth.registration_affiliation') }}</label>
                <select id="affiliation" name="affiliation" class="field-input mt-2" x-model="affiliation" required>
                    <option value="">{{ __('researcher.auth.registration_choose') }}</option>
                    <option value="ugv" @selected($affiliation === 'ugv')>{{ __('researcher.auth.registration_ugv') }}</option>
                    <option value="external" @selected($affiliation === 'external')>{{ __('researcher.auth.registration_external') }}</option>
                    <option value="partner" @selected($affiliation === 'partner')>{{ __('researcher.auth.registration_partner') }}</option>
                </select>
            </div>

            <div x-show="affiliation === 'ugv'" x-cloak>
                <label for="member_type" class="field-label">{{ __('researcher.auth.registration_member_type') }}</label>
                <select id="member_type" name="member_type" class="field-input mt-2" x-model="memberType"
                    :required="affiliation === 'ugv'" :disabled="affiliation !== 'ugv'">
                    <option value="">{{ __('researcher.auth.registration_choose') }}</option>
                    <option value="faculty" @selected($memberType === 'faculty')>{{ __('researcher.auth.registration_faculty') }}</option>
                    <option value="student" @selected($memberType === 'student')>{{ __('researcher.auth.registration_student') }}</option>
                </select>
            </div>

            <div x-show="affiliation === 'ugv' && memberType === 'faculty'" x-cloak>
                <label for="designation" class="field-label">{{ __('consultancy_engagement.designation') }}</label>
                <input id="designation" name="designation" value="{{ old('designation', $savedProfile['designation'] ?? null) }}" class="field-input mt-2"
                    maxlength="150" autocomplete="organization-title"
                    :required="affiliation === 'ugv' && memberType === 'faculty'"
                    :disabled="affiliation !== 'ugv' || memberType !== 'faculty'">
            </div>

            <div x-show="affiliation === 'ugv' && memberType === 'student'" x-cloak>
                <label for="student_id" class="field-label">{{ __('researcher.auth.registration_student_id') }}</label>
                <input id="student_id" name="student_id" value="{{ old('student_id', $savedProfile['student_id'] ?? null) }}" class="field-input mt-2" maxlength="60"
                    :required="affiliation === 'ugv' && memberType === 'student'"
                    :disabled="affiliation !== 'ugv' || memberType !== 'student'">
            </div>

            <div x-show="affiliation === 'ugv' && memberType === 'student'" x-cloak>
                <label for="department" class="field-label">{{ __('research_hub.forms.department') }}</label>
                <select id="department" name="department" class="field-input mt-2"
                    :required="affiliation === 'ugv' && memberType === 'student'"
                    :disabled="affiliation !== 'ugv' || memberType !== 'student'"
                    @error('department') aria-invalid="true" aria-describedby="department-error" @enderror>
                    <option value="">{{ __('researcher.auth.registration_choose') }}</option>
                    @if (filled($department) && ! in_array($department, $departments, true))
                        <option value="{{ $department }}" selected>{{ $department }}</option>
                    @endif
                    @foreach ($departments as $option)
                        <option value="{{ $option }}" @selected($department === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                @error('department')<p id="department-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>

            <div x-show="affiliation === 'partner'" x-cloak>
                <label for="organization" class="field-label">{{ __('researcher.auth.registration_organization') }}</label>
                <input id="organization" name="organization" value="{{ old('organization', $savedProfile['organization'] ?? null) }}" class="field-input mt-2"
                    maxlength="255" autocomplete="organization" :required="affiliation === 'partner'" :disabled="affiliation !== 'partner'">
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                @foreach ($profileLinks as $field => $label)
                    <div>
                        <label for="{{ $field }}" class="field-label">
                            {{ $label }} <span class="font-normal text-ink-600">({{ __('research_hub.forms.optional') }})</span>
                        </label>
                        <input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'orcid' ? 'text' : 'url' }}" maxlength="{{ $field === 'orcid' ? 80 : 255 }}"
                            value="{{ old($field, $savedProfile[$field] ?? null) }}" class="field-input mt-2"
                            @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                        @error($field)<p id="{{ $field }}-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>

            @guest
            <div>
                <label for="password" class="field-label">{{ __('researcher.auth.password') }}</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="field-input mt-2">
            </div>
            <div>
                <label for="password_confirmation" class="field-label">{{ __('researcher.auth.password_confirm') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field-input mt-2">
            </div>
            @endguest

        </section>

        @foreach ($historyGroups as $group => $fields)
            @php
                $heading = $historyHeadings[$group];
                $rows = old($group, $savedProfile[$group] ?? []);
            @endphp
            <section data-step="{{ $heading }}" data-invalid="{{ $errors->hasAny([$group, $group.'.*']) ? 'yes' : 'no' }}">
                <h2 class="mb-3 font-display text-xl font-bold tracking-tight sm:text-2xl" tabindex="-1">{{ $heading }}</h2>
                <p class="mb-4 text-sm text-ink-600">{{ __('researcher.auth.registration_history_optional') }}</p>
                <div data-repeater data-group="{{ $group }}" data-min="0">
                    <div class="space-y-3" data-rows>
                        @foreach (is_array($rows) ? array_values($rows) : [] as $row)
                            @include('consultancy.fields', ['index' => $loop->index, 'row' => $row])
                        @endforeach
                    </div>
                    <template>@include('consultancy.fields', ['index' => '__index__', 'row' => []])</template>
                    <button type="button" hidden data-add class="mt-3 rounded-xl border border-brand-200 px-4 py-2.5 text-sm font-semibold text-brand-700 hover:bg-brand-50 disabled:opacity-50">{{ __('researcher.auth.registration_add_entry') }}</button>
                </div>
            </section>
        @endforeach

        <div class="flex flex-wrap items-center gap-3 border-t border-ink-100 pt-5">
            <button type="button" hidden data-back class="rounded-xl border border-ink-200 px-4 py-2 text-sm font-semibold">{{ __('researcher.step.back') }}</button>
            @guest
                <a href="{{ route('login') }}" class="rounded-lg px-2 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">{{ __('researcher.auth.login') }}</a>
            @endguest
            <button type="button" hidden data-next class="btn-lead ml-auto max-sm:w-full">{{ __('researcher.auth.registration_continue') }}</button>
            <button type="submit" class="btn-lead ml-auto max-sm:w-full">{{ auth()->check() ? __('portals.join_researcher') : __('researcher.auth.register') }}</button>
        </div>
    </form>
    @vite('resources/js/consultancy-registration.js')
</x-researcher-auth>
