@php
    $steps = [
        ['About you', 'আপনার পরিচয়'],
        ['Your idea', 'আপনার আইডিয়া'],
        ['Money needed', 'প্রয়োজনীয় বাজেট'],
        ['Check & send', 'যাচাই করে পাঠান'],
    ];
    $roles = ['student' => 'Student', 'staff' => 'Teacher / Staff', 'public' => 'General public', 'company' => 'Company / Startup'];
    $draft = array_replace(['role' => 'public'], \Illuminate\Support\Arr::except(session()->getOldInput(), ['_token', 'website', 'team_token']), $profileFields);
    $banglaPage = app()->isLocale('bn');
@endphp

    <section class="idea-wizard-portal" data-idea-wizard>
        <div class="idea-wizard-wrap">
            <header class="idea-form-header">
                <div>
                    <h1 class="font-display text-2xl font-bold text-navy-900">{{ __('site.actions.submit_idea') }}</h1>
                    @isset($adminTeamToken)
                        <p class="mt-1 text-sm text-ink-600">Team leader: {{ $innovator->name }}</p>
                    @else
                        <p class="mt-1 text-sm text-ink-600">{{ __('innovator.submit.visibility') }}</p>
                    @endisset
                </div>
                <a href="{{ $teamUrl }}" class="idea-button">
                    <x-ui-icon name="users" class="size-4" aria-hidden="true" />
                    {{ __('innovator.membership.change_supervisor') }}
                </a>
            </header>

            <form action="{{ $storeUrl }}" method="POST" enctype="multipart/form-data"
                  x-data="ideaWizard(@js($draft), @js($roles), @js($areas), @js($errors->any()), @js($profileFields), @js($draftKey))"
                  @input="save()" @change="save()" @submit.prevent="send()" novalidate>
                @csrf
                @isset($adminTeamToken)
                    <input type="hidden" name="team_token" value="{{ $adminTeamToken }}">
                @endisset
                <input type="hidden" name="wizard" value="1">
                <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">

                <ol class="idea-steps" aria-label="{{ __('innovator.submit.progress') }}">
                    @foreach ($steps as $index => [$label, $bangla])
                        @php($number = $index + 1)
                        <li>
                            <button type="button" :aria-current="step === {{ $number }} ? 'step' : null"
                                    :data-complete="step > {{ $number }}" :disabled="step <= {{ $number }}"
                                    @click="go({{ $number }})">
                                <span class="idea-step-title">{{ $banglaPage ? $bangla : $label }}</span>
                                <span class="idea-step-marker" aria-hidden="true">
                                    <span x-show="step <= {{ $number }}">{{ $banglaPage ? \App\Support\Numerals::localize($number) : $number }}</span>
                                    <span x-show="step > {{ $number }}" x-cloak><x-ui-icon name="check" class="size-4" /></span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ol>

                @if ($errors->any())
                    <ul class="idea-validation" role="alert">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif

                @foreach ($steps as $index => [$label, $bangla])
                    @php($number = $index + 1)
                    <fieldset class="idea-panel" aria-labelledby="idea-step-{{ $number }}" x-ref="step{{ $number }}" x-show="step === {{ $number }}" @if ($number > 1) x-cloak @endif>
                        <h2 id="idea-step-{{ $number }}" tabindex="-1">{{ $banglaPage ? $bangla : $label }}</h2>

                        @if ($number === 1)
                            <p class="idea-note">{{ __('innovator.submit.saved_profile_details') }}</p>
                            @if (! isset($profileFields['role']))
                                <div class="idea-group">
                                    <span class="idea-label" id="idea-role-label">I am a…</span>
                                    <div class="idea-options" role="group" aria-labelledby="idea-role-label">
                                        @foreach ($roles as $value => $role)
                                            <label class="idea-pill"><input type="radio" name="role" value="{{ $value }}" x-model="draft.role"><span>{{ $role }}</span></label>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            <div class="idea-grid">
                                @if (! isset($profileFields['phone']))
                                    <label>Mobile number<input type="tel" name="phone" x-model="draft.phone" placeholder="01XXXXXXXXX" autocomplete="tel" maxlength="40" required></label>
                                @endif
                                @if (! isset($profileFields['department']))
                                    <label>Department<select name="department" x-model="draft.department">
                                        <option value="">Select department</option>
                                        @foreach (config('rich.departments') as $code => $department)
                                            <option value="{{ $code }}">{{ $code }}</option>
                                        @endforeach
                                    </select></label>
                                @endif
                                @if (! isset($profileFields['student_id']) && ($profileFields['role'] ?? 'student') === 'student')
                                    <label x-show="draft.role === 'student'" x-cloak>Student ID<input name="student_id" x-model.trim="draft.student_id" :disabled="draft.role !== 'student'" maxlength="60"></label>
                                @endif
                                @if (! isset($profileFields['designation']) && ($profileFields['role'] ?? 'staff') === 'staff')
                                    <label x-show="draft.role === 'staff'" x-cloak>Designation<input name="designation" x-model.trim="draft.designation" :disabled="draft.role !== 'staff'" maxlength="150"></label>
                                @endif
                                <label>Team name (if any)<input name="team_name" x-model="draft.team_name" placeholder="Your team name" maxlength="150"></label>
                            </div>
                        @elseif ($number === 2)
                            <label>Idea name<input name="title" x-model="draft.title" placeholder="Solar-Powered Autonomous Electric Vehicle" maxlength="200" required></label>
                            <div class="idea-group">
                                <span class="idea-label" id="idea-area-label">Which area?</span>
                                <p class="idea-note"><a class="underline" href="{{ route('innovation.index') }}#areas" target="_blank" rel="noopener">{{ __('innovator.submit.browse_areas') }}</a></p>
                                <div class="idea-options" role="group" aria-labelledby="idea-area-label">
                                    @foreach ($areas as $value => $area)
                                        <label class="idea-pill"><input type="radio" name="area" value="{{ $value }}" x-model="draft.area" required><span>{{ $area }}</span></label>
                                    @endforeach
                                </div>
                            </div>
                            <label>What problem does it solve? <small lang="bn">কোন সমস্যা দূর করবে?</small><textarea name="problem" x-model="draft.problem" placeholder="Describe the problem" maxlength="10000" required></textarea></label>
                            <label>How does your idea solve it? <small lang="bn">কীভাবে সমাধান করবে?</small><textarea name="solution" x-model="draft.solution" maxlength="10000" required></textarea></label>
                            <div class="idea-grid">
                                <label>Who will use or buy it?<input name="beneficiaries" x-model="draft.beneficiaries" placeholder="e.g. rickshaw drivers in Barishal" maxlength="2000"></label>
                                <label>What is new about it?<input name="novelty" x-model="draft.novelty" placeholder="How is it better than what exists?" maxlength="2000"></label>
                            </div>
                            <div class="idea-group">
                                <span class="idea-label" id="idea-progress-label">How far have you come?</span>
                                <div class="idea-options" role="group" aria-labelledby="idea-progress-label">
                                    @foreach (['Only an idea', 'Drawing / design', 'Small model', 'Working prototype'] as $progress)
                                        <label class="idea-pill"><input type="radio" name="progress" value="{{ $progress }}" x-model="draft.progress"><span>{{ $progress }}</span></label>
                                    @endforeach
                                </div>
                            </div>
                            <div class="idea-group">
                                <span class="idea-label">Photos, sketches or demo images</span>
                                <div class="idea-drop" @dragover.prevent @drop.prevent="pickFiles($event.dataTransfer.files)">
                                    <label for="idea-files">Drag photos here or <u>choose files</u><small>JPG, PNG or PDF · up to 5 files · 10 MB each</small></label>
                                    <input id="idea-files" class="sr-only" x-ref="files" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf" @change="pickFiles($event.target.files)">
                                </div>
                                <p class="text-red-700" role="alert" x-show="fileError" x-text="fileError"></p>
                                <div class="idea-options" x-show="files.length">
                                    <template x-for="(file, index) in files" :key="index">
                                        <button class="idea-pill" type="button" @click="removeFile(index)" x-text="file.name + ' ×'" :aria-label="'Remove ' + file.name"></button>
                                    </template>
                                </div>
                            </div>
                            <label>Video link (optional)<input type="url" name="video_url" x-model="draft.video_url" placeholder="YouTube / Google Drive link" maxlength="2048"></label>
                        @elseif ($number === 3)
                            <label>Total expected amount (Tk)
                                <input type="number" name="expected_amount" x-model="draft.expected_amount" min="0" max="999999999" step="0.01" placeholder="0.00">
                            </label>
                            <div class="idea-grid">
                                <label>Time needed to build<select name="build_time" x-model="draft.build_time">
                                    <option value="">Select a timeframe</option>
                                    @foreach (['1 month', '2 months', '3 months', '6 months', '12 months', 'More than 12 months'] as $time)
                                        <option>{{ $time }}</option>
                                    @endforeach
                                </select></label>
                                <div>
                                    <span class="idea-label" id="idea-help-label">What help do you need?</span>
                                    <div class="idea-options" role="group" aria-labelledby="idea-help-label">
                                        @foreach (['Money', 'Lab / workshop', 'Expert guide', 'Patent help'] as $help)
                                            <label class="idea-pill"><input type="checkbox" name="help[]" value="{{ $help }}" x-model="draft.help"><span>{{ $help }}</span></label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @else
                            <p>We made a proposal letter from your answers. Read it, change anything, then send.</p>
                            <div><button class="idea-button" type="button" @click="$refs.proposal.showModal()">See my proposal letter</button></div>
                            @include('pages.partials.idea-proposal')
                            @foreach ([
                                'own_idea' => "This is my / my team's own idea.",
                                'contact' => 'I agree that UGV RICH keeps it private and may contact me about it.',
                                'profit_share' => 'I understand: if selected, profit share will be fixed in a written agreement before any money is spent.',
                            ] as $key => $consent)
                                <label class="idea-consent"><input type="checkbox" name="{{ $key }}" value="1" x-model="draft.{{ $key }}" required>{{ $consent }}</label>
                            @endforeach
                        @endif
                    </fieldset>
                @endforeach

                <nav class="idea-actions" aria-label="Form navigation">
                    <a class="idea-button" href="{{ $teamUrl }}" x-show="step === 1">Back</a>
                    <button class="idea-button" type="button" x-show="step > 1" x-cloak @click="go(step - 1)">Back</button>
                    <div>
                        <span class="idea-note" x-show="saved" x-cloak>Saved automatically</span>
                        <button class="idea-button idea-primary" type="button" x-show="step < 4" @click="advance()">Next step</button>
                        <button class="idea-button idea-primary" type="submit" x-show="step === 4" x-cloak>Send my idea</button>
                    </div>
                </nav>
            </form>
        </div>
    </section>
