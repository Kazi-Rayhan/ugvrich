<x-layouts.app :title="__('innovator.membership.register')">
    <section class="member-registration">
        <div class="member-registration-layout">
            <div class="member-registration-art">
                <div class="member-registration-brand">
                    <img src="{{ asset('media/logo-mark.png') }}" alt="" width="40" height="40">
                    <span>{{ $site->name() }}</span>
                </div>
                <div class="member-registration-illustration" aria-hidden="true">
                    @include('innovator.registration-art')
                </div>
                <ul class="member-registration-roles" aria-label="{{ __('innovator.membership.team_role') }}">
                    @foreach (['leader' => 'lightbulb', 'member' => 'users', 'supervisor' => 'academic'] as $role => $icon)
                        <li><x-ui-icon :name="$icon" class="size-4" />{{ __('innovator.membership.roles.'.$role) }}</li>
                    @endforeach
                </ul>
            </div>

            <div class="member-registration-form">
                <div class="member-registration-header">
                    <div>
                        <h1>{{ __('innovator.membership.register') }}</h1>
                        <p>{{ __('innovator.membership.register_lead') }}</p>
                    </div>
                    <x-language-switch />
                </div>
                @php
                    $memberType = old('member_type', ($savedProfile['member_type'] ?? null) === 'faculty' ? 'lecturer' : 'student');
                    $defaults = ['member_type' => $memberType, 'affiliation' => $savedProfile['affiliation'] ?? 'ugv'];
                @endphp
                <form method="POST" action="{{ route('innovator.register.store') }}" class="member-registration-fields" x-data="{ type: @js($memberType) }">
                    @csrf
                    @auth
                        <p>{{ __('portals.using_account', ['email' => auth()->user()->email]) }}</p>
                    @endauth
                    <div class="member-registration-grid">
                        @guest
                        <x-form.field name="name" :label="__('innovator.membership.full_name')" required autocomplete="name" maxlength="150" />
                        @endguest
                        <x-form.field name="phone" :label="__('site.forms.phone')" :value="$savedProfile['phone'] ?? null" type="tel" required autocomplete="tel" maxlength="40" />
                    </div>
                    @guest
                    <x-form.field name="email" :label="__('site.forms.email')" type="email" required autocomplete="email" maxlength="180" />
                    @endguest
                    <fieldset class="member-registration-section">
                        <legend>{{ __('innovator.membership.membership_details') }}</legend>
                        <div class="member-registration-grid">
                        @foreach ([
                            'member_type' => ['student' => __('innovator.membership.student'), 'lecturer' => __('innovator.membership.lecturer')],
                            'affiliation' => ['ugv' => 'UGV', 'external' => __('innovator.membership.external')],
                        ] as $name => $options)
                            <label class="grid gap-2 text-sm font-semibold text-ink-700">
                                {{ __('innovator.membership.'.$name) }}
                                <select name="{{ $name }}" @if ($name === 'member_type') x-model="type" @endif required>
                                    @foreach ($options as $value => $label)
                                        <option value="{{ $value }}" @selected(old($name, $defaults[$name]) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error($name)<span class="text-red-700">{{ $message }}</span>@enderror
                            </label>
                        @endforeach
                        <div x-show="type === 'student'" x-cloak>
                            <x-form.field name="student_id" :label="__('innovator.membership.student_id')" :value="$savedProfile['student_id'] ?? null" ::disabled="type !== 'student'" ::required="type === 'student'" maxlength="60" />
                        </div>
                        <div x-show="type === 'lecturer'" x-cloak>
                            <x-form.field name="designation" :label="__('innovator.membership.designation')" :value="$savedProfile['designation'] ?? null" ::disabled="type !== 'lecturer'" ::required="type === 'lecturer'" maxlength="150" />
                        </div>
                        </div>
                        <label class="member-supervision" x-show="type === 'lecturer'" x-cloak>
                            <span class="member-supervision-icon" aria-hidden="true">
                                <x-ui-icon name="academic" class="size-5" />
                            </span>
                            <span class="member-supervision-copy">
                                <span id="supervision-label">{{ __('innovator.membership.available_to_supervise') }}</span>
                                <small id="supervision-help">{{ __('innovator.membership.supervision_help') }}</small>
                            </span>
                            <input type="checkbox" name="can_supervise" value="1" :disabled="type !== 'lecturer'"
                                   aria-labelledby="supervision-label" aria-describedby="supervision-help"
                                   @checked(old('can_supervise', request('team_role') === 'supervisor'))>
                            @error('can_supervise')<span class="col-span-full text-sm text-red-700">{{ $message }}</span>@enderror
                        </label>
                    </fieldset>
                    @guest
                    <fieldset class="member-registration-section">
                        <legend>{{ __('innovator.workspace.security') }}</legend>
                        <div class="member-registration-grid">
                            <x-form.field name="password" :label="__('innovator.password.new')" type="password" required autocomplete="new-password" minlength="8" />
                            <x-form.field name="password_confirmation" :label="__('innovator.password.confirm')" type="password" required autocomplete="new-password" minlength="8" />
                        </div>
                    </fieldset>
                    @endguest
                    <div class="member-registration-actions">
                        <button type="submit" class="btn-primary">{{ auth()->check() ? __('portals.save_membership') : __('innovator.membership.create_account') }} <x-ui-icon name="arrow-right" class="size-4" /></button>
                        @guest
                            <a href="{{ route('login') }}">{{ __('site.nav.login') }}</a>
                        @endguest
                        @ideasopen
                            <a href="{{ route('ideas.create') }}">{{ __('site.actions.submit_idea') }}</a>
                        @endideasopen
                    </div>
                </form>
            </div>
        </div>
    </section>
</x-layouts.app>
