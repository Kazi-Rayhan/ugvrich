<x-innovator-workspace :user="$user" :section="$section">
    @php($profile = $section === 'profile' ? $user->researcherProfile : null)
    <section class="innovator-panel innovator-settings">
        <h1 class="font-display text-2xl font-bold text-navy-900">{{ __('innovator.workspace.'.$section) }}</h1>
        @if ($section === 'profile')
            <form method="POST" action="{{ route('innovator.profile.update') }}" class="mt-5 grid max-w-2xl gap-4">
                @csrf
                @method('PATCH')
                <x-form.field name="name" :label="__('site.ideas.name_label')" :value="$user->name" required autocomplete="name" maxlength="150" />
                <x-form.field name="email" :label="__('site.forms.email')" :value="$user->email" readonly />
                <x-form.field name="phone" :label="__('site.forms.phone')" type="tel" :value="$profile ? $profile->phone : $user->ideaSubmissions()->value('phone')" autocomplete="tel" maxlength="40" />
                <label class="grid gap-2 text-sm font-semibold text-ink-700">
                    {{ __('innovator.workspace.activities') }}
                    <textarea name="extracurricular_activities" maxlength="2000" rows="5" class="rounded-xl border border-ink-300 bg-ink-50 p-3 font-normal" placeholder="{{ __('innovator.workspace.activities_hint') }}">{{ old('extracurricular_activities', $profile?->extracurricular_activities) }}</textarea>
                </label>
                <div><button class="btn-primary">{{ __('innovator.workspace.save_profile') }}</button></div>
            </form>
        @else
            <form method="POST" action="{{ route('innovator.security.update') }}" class="mt-5 grid max-w-xl gap-4">
                @csrf
                @method('PUT')
                <x-form.field name="current_password" type="password" :label="__('innovator.workspace.current_password')" autocomplete="current-password" required />
                <x-form.field name="password" type="password" :label="__('innovator.workspace.new_password')" autocomplete="new-password" minlength="8" required />
                <x-form.field name="password_confirmation" type="password" :label="__('innovator.password.confirm')" autocomplete="new-password" minlength="8" required />
                <div><button class="btn-primary">{{ __('innovator.workspace.update_password') }}</button></div>
            </form>
            <p class="mt-4 text-sm text-ink-600">{{ __('innovator.workspace.reset_hint') }}</p>
        @endif
    </section>
</x-innovator-workspace>
