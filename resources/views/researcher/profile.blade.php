@php
    $user = auth()->user();

    $steps = [
        'identity' => ['photo', 'name', 'nationality', 'country', 'profession', 'researcher_scope', 'phone', 'alternative_phone', 'city', 'address'],
        'academic' => ['department', 'faculty', 'affiliation', 'member_type', 'designation', 'student_id', 'organization', 'highest_degree', 'research_experience', 'education', 'experience', 'research_interests', 'research_fields', 'orcid', 'google_scholar', 'scopus', 'researchgate', 'linkedin', 'website'],
        'expertise' => ['skills_methods', 'biography', 'research_profile', 'languages', 'awards', 'publications'],
    ];
    $keys = array_keys($steps);
    $sectionStep = array_flip($keys);
    $stepNames = array_map(fn (string $key) => __('researcher.profile.steps.'.$key), $keys);

    $openStep = 0;

    foreach (array_values($steps) as $i => $names) {
        if ($errors->hasAny([...$names, ...array_map(fn (string $name) => $name.'.*', $names)])) {
            $openStep = $i;
            break;
        }
    }
@endphp

<x-layouts.researcher :title="__('researcher.profile.title')">

    <x-portal-heading :title="__('researcher.profile.title')" :lead="__('researcher.profile.lead')">
        <x-slot:actions>
            <a href="{{ route('researcher.settings') }}" class="inline-flex items-center gap-2 rounded-xl border border-ink-200 px-4 py-2.5 text-[13.5px] font-semibold text-ink-700 transition hover:border-brand-300 hover:text-brand-700">
                <x-ui-icon name="cog" class="h-4 w-4" />
                {{ __('researcher.settings.title') }}
            </a>
        </x-slot:actions>
    </x-portal-heading>

    @if (session('researcher_registered') || session('complete_portal_profile'))
        <div role="status" class="mb-5 space-y-1 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800">
            @if (session('researcher_registered'))<p>{{ __('researcher.registration_welcome.confirmation') }}</p>@endif
            @if (session('complete_portal_profile'))<p>{{ __('portals.complete_profile') }}</p>@endif
        </div>
    @endif

    <div x-data="stepForm({{ count($steps) }}, {{ $openStep }}, @js($stepNames))"
         class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_17rem]">

        <div class="min-w-0">
            <x-portal-steps :names="$stepNames" />

            <form method="POST" action="{{ route('researcher.profile.update') }}" enctype="multipart/form-data" class="space-y-6"
                  @submit="guard($event)"
                  @keydown.enter="if ($event.target.tagName !== 'TEXTAREA' && ! last) { $event.preventDefault(); next() }">
                @csrf
                @method('PUT')

                @if ($errors->any())
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5" role="alert">
                        <ul class="space-y-1 text-[13.5px] leading-relaxed text-rose-800">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- ------------------------------------------ step 1, personal --}}
                <fieldset class="field-group" data-step="0" x-show="step === 0">
                    <legend class="field-legend">{{ __('researcher.profile.steps.identity') }}</legend>

                    <div class="mt-6 flex items-center gap-5">
                        @if ($profile->photo)
                            <img src="{{ Storage::url($profile->photo) }}" alt="" class="h-20 w-20 rounded-2xl object-cover ring-1 ring-ink-200">
                        @else
                            <span class="flex h-20 w-20 items-center justify-center rounded-2xl bg-brand-600 font-display text-[26px] font-bold text-white">
                                {{ \Illuminate\Support\Str::of($user->name)->trim()->substr(0, 1)->upper() }}
                            </span>
                        @endif

                        <div class="min-w-0 flex-1">
                            <label for="photo" class="field-label">{{ __('researcher.profile.photo') }}</label>
                            <input id="photo" name="photo" type="file" accept="image/*"
                                   class="field-input mt-2 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-[13px] file:font-semibold file:text-brand-700">
                        </div>
                    </div>

                    <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label for="name" class="field-label">{{ __('researcher.auth.name') }} <span class="text-brand-600">*</span></label>
                            <input id="name" name="name" type="text" required value="{{ old('name', $user->name) }}" class="field-input mt-2">
                        </div>

                        @foreach ([
                            ['nationality', 'Nationality'], ['country', 'Country'],
                            ['profession', __('researcher.profile.profession')],
                        ] as [$name, $label])
                            <div>
                                <label for="{{ $name }}" class="field-label">{{ $label }}</label>
                                <input id="{{ $name }}" name="{{ $name }}" type="text" value="{{ old($name, $prefill[$name] ?? $profile->{$name}) }}" class="field-input mt-2">
                            </div>
                        @endforeach

                        <div>
                            <label for="researcher_scope" class="field-label">National / international</label>
                            <select id="researcher_scope" name="researcher_scope" class="field-input mt-2">
                                <option value="">{{ __('research_hub.forms.choose') }}</option>
                                @foreach (['national' => 'National', 'international' => 'International'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('researcher_scope', $profile->researcher_scope) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                        <div>
                            <label for="profile-email" class="field-label">{{ __('researcher.auth.email') }}</label>
                            <input id="profile-email" type="email" value="{{ $user->email }}" disabled class="field-input mt-2">
                            <p class="field-help">
                                <a href="{{ route('researcher.settings') }}" class="font-semibold text-brand-700 underline-offset-2 hover:underline">{{ __('researcher.settings.title') }}</a>
                            </p>
                        </div>

                        @foreach ([['phone', 'Phone'], ['alternative_phone', 'Alternative phone'], ['city', 'City']] as [$name, $label])
                            <div>
                                <label for="{{ $name }}" class="field-label">{{ $label }}</label>
                                <input id="{{ $name }}" name="{{ $name }}" type="text" value="{{ old($name, $prefill[$name] ?? $profile->{$name}) }}" class="field-input mt-2">
                            </div>
                        @endforeach

                        <div class="sm:col-span-2 xl:col-span-3">
                            <label for="address" class="field-label">Address</label>
                            <input id="address" name="address" type="text" value="{{ old('address', $profile->address) }}" class="field-input mt-2">
                        </div>
                    </div>
                </fieldset>

                {{-- ------------------------------------------ step 2, academic --}}
                <fieldset class="field-group" data-step="1" x-show="step === 1" x-cloak>
                    <legend class="field-legend">{{ __('researcher.profile.steps.academic') }}</legend>

                    <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3"
                         x-data="{ affiliation: @js(old('affiliation', $prefill['affiliation']) ?? ''), memberType: @js(old('member_type', $prefill['member_type']) ?? '') }">
                        <div x-show="affiliation === 'ugv'" x-cloak>
                            <label for="department" class="field-label">{{ __('research_hub.forms.department') }}</label>
                            <select id="department" name="department" class="field-input mt-2" :disabled="affiliation !== 'ugv'">
                                <option value="">{{ __('research_hub.forms.choose') }}</option>
                                @php($departmentValue = old('department', $profile->department))
                                @if (filled($departmentValue) && ! in_array($departmentValue, $departments, true))
                                    <option value="{{ $departmentValue }}" selected>{{ $departmentValue }}</option>
                                @endif
                                @foreach ($departments as $department)
                                    <option value="{{ $department }}" @selected(old('department', $profile->department) === $department)>{{ $department === 'BBA' ? __('researcher.profile.business_administration') : $department }}</option>
                                @endforeach
                            </select>
                        </div>

                        @foreach ([['faculty', 'Faculty'], ['highest_degree', 'Highest degree'], ['research_experience', 'Research experience']] as [$name, $label])
                            <div>
                                <label for="{{ $name }}" class="field-label">{{ $label }}</label>
                                <input id="{{ $name }}" name="{{ $name }}" type="text" value="{{ old($name, $prefill[$name] ?? $profile->{$name}) }}" class="field-input mt-2">
                            </div>
                        @endforeach

                        <div>
                            <label for="affiliation" class="field-label">{{ __('researcher.auth.registration_affiliation') }}</label>
                            <select id="affiliation" name="affiliation" class="field-input mt-2" x-model="affiliation">
                                <option value="">{{ __('research_hub.forms.choose') }}</option>
                                @foreach (['ugv', 'external', 'partner'] as $affiliation)
                                    <option value="{{ $affiliation }}" @selected(old('affiliation', $prefill['affiliation']) === $affiliation)>
                                        {{ __('researcher.auth.registration_'.$affiliation) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div x-show="affiliation === 'ugv'" x-cloak>
                            <label for="member_type" class="field-label">{{ __('researcher.auth.registration_member_type') }}</label>
                            <select id="member_type" name="member_type" class="field-input mt-2" x-model="memberType" :disabled="affiliation !== 'ugv'">
                                <option value="">{{ __('research_hub.forms.choose') }}</option>
                                @foreach (['faculty', 'student'] as $type)
                                    <option value="{{ $type }}" @selected(old('member_type', $prefill['member_type']) === $type)>
                                        {{ __('researcher.auth.registration_'.$type) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div x-show="affiliation === 'ugv' && memberType === 'faculty'" x-cloak>
                            <label for="designation" class="field-label">{{ __('consultancy_engagement.designation') }}</label>
                            <input id="designation" name="designation" type="text" value="{{ old('designation', $prefill['designation']) }}"
                                   maxlength="150" autocomplete="organization-title" class="field-input mt-2"
                                   :disabled="affiliation !== 'ugv' || memberType !== 'faculty'">
                        </div>
                        <div x-show="affiliation === 'ugv' && memberType === 'student'" x-cloak>
                            <label for="student_id" class="field-label">{{ __('researcher.auth.registration_student_id') }}</label>
                            <input id="student_id" name="student_id" type="text" value="{{ old('student_id', $prefill['student_id']) }}" maxlength="60"
                                   class="field-input mt-2" :disabled="affiliation !== 'ugv' || memberType !== 'student'">
                        </div>
                        <div x-show="affiliation === 'partner'" x-cloak>
                            <label for="organization" class="field-label">{{ __('researcher.auth.registration_organization') }}</label>
                            <input id="organization" name="organization" type="text" value="{{ old('organization', $profile->organization) }}"
                                   maxlength="255" autocomplete="organization" class="field-input mt-2" :disabled="affiliation !== 'partner'">
                        </div>
                    </div>

                    <input type="hidden" name="academic_history" value="1">
                    @foreach (['education', 'experience'] as $group)
                        @php($heading = __('researcher.auth.registration_'.$group))
                        <section class="mt-6 border-t border-ink-100 pt-5">
                            <h3 class="mb-3 text-sm font-semibold text-ink-900">{{ $heading }}</h3>
                            <x-researcher-history :group="$group" :heading="$heading" :require-fields="false"
                                :rows="old($group, old('academic_history') ? [] : ($profile->{$group} ?? []))" />
                        </section>
                    @endforeach

                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        @foreach ([
                            ['research_interests', 'Research interests'],
                            ['research_fields', 'Research fields'],
                        ] as [$name, $label])
                            <x-portal-tag-box :name="$name" :label="$label" :value="old($name, $profile->{$name} ?? [])" />
                        @endforeach
                    </div>
                    <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ([
                            ['orcid', 'ORCID'], ['google_scholar', 'Google Scholar'], ['scopus', 'Scopus'],
                            ['researchgate', 'ResearchGate'], ['linkedin', 'LinkedIn'], ['website', 'Personal website'],
                        ] as [$name, $label])
                            <div>
                                <label for="{{ $name }}" class="field-label">{{ $label }}</label>
                                <input id="{{ $name }}" name="{{ $name }}" type="text" value="{{ old($name, $prefill[$name] ?? $profile->{$name}) }}" class="field-input mt-2">
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                {{-- ---------------------------------------- step 3, expertise and bio --}}
                <fieldset class="field-group" data-step="2" x-show="step === 2" x-cloak>
                    <legend class="field-legend">{{ __('researcher.profile.steps.expertise') }}</legend>

                    <div class="mt-6 grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <input type="hidden" name="skills_methods[]" value="">
                            <x-portal-tag-box name="skills_methods" :label="__('researcher.profile.skills_methods')"
                                :value="array_filter((array) old('skills_methods', $profile->expertise ?? []), fn ($value) => filled($value))" />
                        </div>
                        <div class="sm:col-span-2">
                            <label for="biography" class="field-label">{{ __('researcher.profile.biography') }}</label>
                            <textarea id="biography" name="biography" rows="5" class="field-input mt-2">{{ old('biography', $prefill['biography']) }}</textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="research_profile" class="field-label">Short research profile</label>
                            <textarea id="research_profile" name="research_profile" rows="3" class="field-input mt-2">{{ old('research_profile', $profile->research_profile) }}</textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <x-portal-tag-box name="languages" label="Languages" :value="old('languages', $profile->languages ?? [])" />
                        </div>

                        <div>
                            <label for="awards" class="field-label">Awards / achievements</label>
                            <textarea id="awards" name="awards" rows="4" class="field-input mt-2">{{ old('awards', $profile->awards) }}</textarea>
                        </div>

                        <div>
                            <label for="publications" class="field-label">Publications</label>
                            <textarea id="publications" name="publications" rows="4" class="field-input mt-2">{{ old('publications', $profile->publications) }}</textarea>
                        </div>
                    </div>
                </fieldset>

                {{-- ----------------------------------------------- the actions --}}
                <div class="sticky bottom-0 z-10 flex flex-wrap items-center gap-3 rounded-[1.25rem] border border-ink-100 bg-white/95 p-4 shadow-[0_-18px_44px_-44px_rgba(2,34,81,0.6)] backdrop-blur-sm">
                    <button type="button" x-show="! first" x-cloak @click="back()" class="btn-ghost">
                        <x-ui-icon name="arrow-left" class="h-4 w-4" />
                        {{ __('researcher.step.back') }}
                    </button>

                    <span class="flex-1"></span>

                    {{-- Saving is allowed from any step: the profile is filled in
                         over time, and only the name is ever insisted on. On the
                         last step the lead button says it instead. --}}
                    <button type="submit" x-show="! last" class="btn-ghost">
                        <x-ui-icon name="check" class="h-4 w-4" stroke="2.4" />
                        {{ __('researcher.profile.save') }}
                    </button>

                    <button type="button" x-show="! last" @click="next()" class="btn-lead group">
                        <span class="relative">{{ __('researcher.step.next') }}</span>
                        <x-ui-icon name="arrow-right" class="relative h-[18px] w-[18px] transition-transform duration-300 group-hover:translate-x-1" />
                    </button>

                    <button type="submit" x-show="last" x-cloak class="btn-lead group">
                        <span class="relative">{{ __('researcher.profile.save') }}</span>
                        <x-ui-icon name="check" class="relative h-[18px] w-[18px]" stroke="2.4" />
                    </button>
                </div>
            </form>
        </div>

        {{-- How far through, and what is left.

             Beside the form rather than above it: it is about the profile as a
             whole, not the step in hand, and in the way of the fields. Each line
             is a way into the step that would tick it off. --}}
        <aside class="rounded-[1.5rem] border border-ink-100 bg-white p-6 xl:sticky xl:top-[84px]">
            <div class="flex items-center justify-between text-[13px] font-semibold">
                <span id="profile-completion-label" class="text-ink-700">{{ __('researcher.dashboard.completion') }}</span>
                <span class="font-numeric tabular-nums text-brand-700">{{ $completion }}%</span>
            </div>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-ink-100" role="progressbar"
                 aria-labelledby="profile-completion-label" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $completion }}">
                <div class="h-full rounded-full bg-brand-600" style="width: {{ $completion }}%"></div>
            </div>
            <ul class="mt-4 flex flex-wrap gap-x-5 gap-y-2">
                @foreach ($checklist as $section => $done)
                    <li>
                        <button type="button" @click="go({{ $sectionStep[$section] ?? 0 }})"
                                class="flex items-center gap-2 text-[13px] underline-offset-4 transition hover:underline {{ $done ? 'text-ink-700 hover:text-ink-900' : 'text-ink-400 hover:text-brand-700' }}">
                            @if ($done)
                                <x-ui-icon name="check" class="h-4 w-4 text-brand-600" stroke="2.6" />
                            @else
                                <span class="flex h-4 w-4 items-center justify-center"><span class="h-2 w-2 rounded-full ring-1 ring-ink-300"></span></span>
                            @endif
                            {{ __('researcher.profile.sections.'.$section) }}
                        </button>
                    </li>
                @endforeach
            </ul>
        </aside>
    </div>
</x-layouts.researcher>
