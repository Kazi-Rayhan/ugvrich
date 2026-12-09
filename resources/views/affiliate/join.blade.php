<x-layouts.app :title="__('affiliate.join.title')" :description="__('affiliate.meta.description')">
    <div class="earn" data-theme="earn">
        <section class="earn-join">
            <div class="earn-wrap earn-join__grid">
                <div class="earn-panel">
                    @if ($step === 'email')
                        <h1 class="earn-h1">{{ __('affiliate.join.email.heading') }}</h1>
                        <p class="earn-panel__lede">{{ __('affiliate.join.email.lede') }}</p>
                        <form class="earn-form" method="POST" action="{{ route('affiliate.join.email') }}">
                            @csrf
                            <div class="earn-field">
                                <label for="email">{{ __('affiliate.close.label') }}</label>
                                <input class="earn-input" id="email" name="email" type="email" autocomplete="email" required autofocus
                                    value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                                @error('email')<p class="earn-error" id="email-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="earn-actions">
                                <button class="earn-btn" type="submit">{{ __('affiliate.close.action') }}</button>
                            </div>
                        </form>

                    @elseif ($step === 'connect')
                        <h1 class="earn-h1">{{ __('affiliate.join.connect.heading') }}</h1>
                        <p class="earn-panel__lede">{!! __('affiliate.join.connect.lede', ['email' => '<strong>'.e($email).'</strong>']) !!}</p>
                        <form class="earn-form" method="POST" action="{{ route('affiliate.join.connect') }}">
                            @csrf
                            <input type="email" name="username" value="{{ $email }}" autocomplete="username" hidden>
                            <div class="earn-field">
                                <label for="password">{{ __('affiliate.join.connect.password') }}</label>
                                <input class="earn-input" id="password" name="password" type="password" autocomplete="current-password" required autofocus
                                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                                @error('password')<p class="earn-error" id="password-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="earn-actions">
                                <button class="earn-btn" type="submit">{{ __('affiliate.join.connect.action') }}</button>
                                <a class="earn-link" href="{{ route('affiliate.join', ['change' => 1]) }}">{{ __('affiliate.join.change') }}</a>
                            </div>
                        </form>
                        <p class="earn-panel__foot">
                            {{ __('affiliate.join.connect.keep') }}
                            <a class="earn-link" href="{{ route('password.request') }}">{{ __('affiliate.join.connect.forgot') }}</a>
                        </p>

                    @elseif ($step === 'create')
                        <h1 class="earn-h1">{{ __('affiliate.join.create.heading') }}</h1>
                        <p class="earn-panel__lede">{!! __('affiliate.join.create.lede', ['email' => '<strong>'.e($email).'</strong>']) !!}
                            <a class="earn-link" href="{{ route('affiliate.join', ['change' => 1]) }}">{{ __('affiliate.join.change') }}</a></p>
                        <form class="earn-form" method="POST" action="{{ route('affiliate.join.store') }}">
                            @csrf
                            <input type="email" name="username" value="{{ $email }}" autocomplete="username" hidden>
                            @foreach (['name' => ['text', 'name'], 'phone' => ['tel', 'tel']] as $field => [$type, $autocomplete])
                                <div class="earn-field">
                                    <label for="{{ $field }}">{{ __("affiliate.join.create.$field") }}</label>
                                    <input class="earn-input" id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" required
                                        value="{{ old($field) }}" @if ($loop->first) autofocus @endif
                                        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                                    @error($field)<p class="earn-error" id="{{ $field }}-error">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                            <div class="earn-form__pair">
                                <div class="earn-field">
                                    <label for="password">{{ __('affiliate.join.create.password') }}</label>
                                    <input class="earn-input" id="password" name="password" type="password" autocomplete="new-password" required minlength="8"
                                        aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
                                    <p class="earn-hint" id="password-hint">{{ __('affiliate.join.create.password_hint') }}</p>
                                    @error('password')<p class="earn-error" id="password-error">{{ $message }}</p>@enderror
                                </div>
                                <div class="earn-field">
                                    <label for="password_confirmation">{{ __('affiliate.join.create.password_confirmation') }}</label>
                                    <input class="earn-input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8">
                                </div>
                            </div>
                            <div class="earn-actions">
                                <button class="earn-btn" type="submit">{{ __('affiliate.join.create.action') }}</button>
                            </div>
                        </form>

                    @else
                        <h1 class="earn-h1">{{ __('affiliate.join.signed_in.heading') }}</h1>
                        <p class="earn-panel__lede">{{ __('affiliate.join.signed_in.lede', ['name' => $user->name, 'email' => $user->email]) }}</p>
                        <form class="earn-form" method="POST" action="{{ route('affiliate.join.account') }}">
                            @csrf
                            <div class="earn-actions">
                                <button class="earn-btn" type="submit">{{ __('affiliate.join.signed_in.action') }}</button>
                            </div>
                        </form>
                        <p class="earn-panel__foot">{{ __('affiliate.join.connect.keep') }}</p>
                    @endif
                </div>

                <div class="earn-join__aside">
                    <a class="earn-link" href="{{ route('affiliate.landing') }}">{{ __('affiliate.join.back') }}</a>
                    @if ($chosen)
                        <p class="mb-5 rounded-lg border border-brand-200 bg-brand-50 p-3 text-[15px] font-semibold text-brand-800">{{ __('affiliate.join.chosen', ['programme' => __("affiliate.programmes.$chosen.name")]) }}</p>
                    @endif
                    @include('affiliate.partials.path', ['current' => 1, 'compact' => true])
                    <p>{{ __('affiliate.join.note') }}</p>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
