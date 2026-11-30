<x-layouts.app title="Become an Innovation Expert" description="Apply to join the UGV RICH Innovation Wing as an expert.">
    <section class="idea-wizard expert-application">
        <div class="expert-application-layout">
            <div>
                <header>
                    <h1>Become an Innovation Expert</h1>
                    <p lang="bn">এক্সপার্ট হিসেবে যোগ দিন — আইডিয়া যাচাই করুন, প্রোটোটাইপ বানাতে সাহায্য করুন, লাভের ভাগ পান।</p>
                </header>
                <div class="idea-account">
                    @guest
                        <p>Already an expert or have a UGV RICH account? <a href="{{ route('login') }}">Sign in</a>.</p>
                    @endguest
                    @if ($approvedExpert)
                        <p>Your application is approved. <a href="{{ route('innovation.experts.dashboard') }}">Open your Innovation Expert dashboard</a>.</p>
                    @else
                        <p>New applicants can apply below. If approved, we’ll email your sign-in details and a password setup link for new accounts.</p>
                    @endif
                </div>

                @if (session('expert_reference'))
                    <div class="idea-panel" role="status">
                        <h2>Application received</h2>
                        <p>Your reference is <strong>{{ session('expert_reference') }}</strong>. If approved, you’ll receive an email with access instructions.</p>
                        <div><a class="idea-button" href="{{ route('login') }}">Back to sign in</a></div>
                    </div>
                @elseif (!$approvedExpert)
                    @if ($errors->any())
                        <ul class="my-4 list-disc rounded-lg border border-red-200 bg-red-50 p-4 pl-8 text-red-800" role="alert">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                            <li>Choose any files again before resubmitting.</li>
                        </ul>
                    @endif
                    <form method="POST" action="{{ route('innovation.experts.store') }}" enctype="multipart/form-data"
                          x-data="expertApplication(@js(array_values((array) old('studies', []))), @js(array_values((array) old('jobs', []))))"
                          novalidate @submit.prevent="send()">
                        @csrf
                        <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
                        <ol class="idea-steps expert-steps" aria-label="Application progress">
                            @foreach (['About', 'Skills', 'Study', 'Proof', 'Send'] as $label)
                                <li><button type="button" :aria-current="step === {{ $loop->iteration }} ? 'step' : null" :data-complete="step > {{ $loop->iteration }}" :disabled="step <= {{ $loop->iteration }}" @click="go({{ $loop->iteration }})">{{ $loop->iteration }} {{ $label }}</button></li>
                            @endforeach
                        </ol>

                        <fieldset class="idea-panel" x-show="step === 1" x-ref="step1" aria-labelledby="expert-about">
                            <h2 id="expert-about" tabindex="-1">1 · About you</h2>
                            <div class="idea-grid">
                                <label>Full name<input name="name" value="{{ old('name') }}" maxlength="150" placeholder="Dr. R. Karim" autocomplete="name" required></label>
                                <label>Mobile<input name="phone" type="tel" value="{{ old('phone') }}" maxlength="40" placeholder="01XXXXXXXXX" autocomplete="tel" required></label>
                                <label>Email<input name="email" type="email" value="{{ auth()->user()?->email ?? old('email') }}" maxlength="180" placeholder="name@email.com" autocomplete="email" @readonly(auth()->check()) required></label>
                                <label>City<input name="city" value="{{ old('city') }}" maxlength="150" placeholder="Barishal" autocomplete="address-level2" required></label>
                                <label>Where do you work now?<input name="employer" value="{{ old('employer') }}" maxlength="180" placeholder="Company / University" autocomplete="organization" required></label>
                                <label>Your job title<input name="designation" value="{{ old('designation') }}" maxlength="180" placeholder="Designation" autocomplete="organization-title" required></label>
                            </div>
                            <div>
                                <span class="idea-label" id="expert-affiliation">Are you from UGV?</span>
                                <div class="idea-options" role="group" aria-labelledby="expert-affiliation">
                                    @foreach (['internal' => 'Yes, UGV teacher / staff', 'external' => 'No, from outside'] as $value => $label)
                                        <label class="idea-pill"><input type="radio" name="affiliation" value="{{ $value }}" @checked(old('affiliation', 'external') === $value) required><span>{{ $label }}</span></label>
                                    @endforeach
                                </div>
                            </div>
                            @include('pages.partials.expert-proof-upload', ['field' => 'photo', 'label' => 'Photo', 'hint' => 'Clear face photo · JPG/PNG', 'accept' => '.jpg,.jpeg,.png', 'max' => 5, 'limit' => 1])
                        </fieldset>

                        <fieldset class="idea-panel" x-show="step === 2" x-cloak x-ref="step2" aria-labelledby="expert-skills">
                            <h2 id="expert-skills" tabindex="-1">2 · What do you know best?</h2>
                            @foreach ([['areas', 'Areas', $areas], ['support', 'How can you help?', array_combine($support, $support)]] as [$name, $heading, $options])
                                <div>
                                    <span class="idea-label" id="expert-{{ $name }}">{{ $heading }}</span>
                                    @if ($name === 'areas')
                                        <p class="idea-note"><a href="{{ route('innovation.index') }}#areas" target="_blank" rel="noopener">Browse Our Innovations</a></p>
                                    @endif
                                    @if ($name === 'support')<p class="idea-note mb-1">Pick all that fit</p>@endif
                                    <div class="idea-options" data-required-options role="group" aria-labelledby="expert-{{ $name }}" @change="if ($el.querySelector('input:checked')) $el.querySelector('.expert-option-error').hidden = true">
                                        @foreach ($options as $value => $label)
                                            <label class="idea-pill"><input type="checkbox" name="{{ $name }}[]" value="{{ $value }}" @checked(in_array($value, (array) old($name, []), true))><span>{{ $label }}</span></label>
                                        @endforeach
                                        <p class="expert-option-error" role="alert" hidden>Choose at least one option.</p>
                                    </div>
                                </div>
                            @endforeach
                            <div class="idea-grid">
                                @foreach ([['experience', 'Years of experience', $experience], ['hours', 'Hours you can give per month', $hours]] as [$name, $label, $options])
                                    <label>{{ $label }}<select name="{{ $name }}" required><option value="">Select an option</option>
                                        @foreach ($options as $option)<option @selected(old($name) === $option)>{{ $option }}</option>@endforeach
                                    </select></label>
                                @endforeach
                            </div>
                            <label>Main skills (short)<input name="skills" value="{{ old('skills') }}" maxlength="500" placeholder="EV drive systems, battery packs, solar charging" required></label>
                        </fieldset>

                        <fieldset class="idea-panel" x-show="step === 3" x-cloak x-ref="step3" aria-labelledby="expert-study">
                            <h2 id="expert-study" tabindex="-1">3 · Study &amp; work</h2>
                            @foreach ([['studies', 'Add study', 'Degree / qualification', 'Institution', 'Year'], ['jobs', 'Add job', 'Job title', 'Employer', 'Dates']] as [$group, $button, $title, $org, $period])
                                <div class="expert-records">
                                    <template x-for="(row, index) in {{ $group }}" :key="row.key">
                                        <div class="expert-record">
                                            <div class="expert-record-summary" x-show="!row.edit">
                                                <span><strong x-text="row.title"></strong> <span x-text="row.organization + ' · ' + row.period"></span></span>
                                                <button type="button" class="underline" @click="row.edit = true">Edit</button>
                                            </div>
                                            <div x-show="row.edit" class="expert-record-editor">
                                                <div class="idea-grid">
                                                    <label>{{ $title }}<input :name="'{{ $group }}[' + index + '][title]'" x-model="row.title" maxlength="150" required></label>
                                                    <label>{{ $org }}<input :name="'{{ $group }}[' + index + '][organization]'" x-model="row.organization" maxlength="180" required></label>
                                                    <label>{{ $period }}<input :name="'{{ $group }}[' + index + '][period]'" x-model="row.period" maxlength="80" required></label>
                                                </div>
                                                <div class="idea-options mt-3">
                                                    <button type="button" class="idea-button" @click="finishRow(row, $el)">Done</button>
                                                    <button type="button" class="idea-button" @click="{{ $group }}.splice(index, 1)">Remove</button>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                    <button type="button" class="idea-pill idea-dashed" x-show="{{ $group }}.length < 10" @click="addRow({{ $group }}, $el)">+ {{ $button }}</button>
                                </div>
                            @endforeach
                            <label>Products or projects you built (links)<input name="projects" value="{{ old('projects') }}" maxlength="1500" placeholder="Website, paper, patent number, photos…"></label>
                        </fieldset>

                        <fieldset class="idea-panel" x-show="step === 4" x-cloak x-ref="step4" aria-labelledby="expert-proof">
                            <h2 id="expert-proof" tabindex="-1">4 · Proof</h2>
                            <p class="idea-note">The Deputy Director checks these before you are approved. Files are kept private.</p>
                            @include('pages.partials.expert-proof-upload', ['field' => 'cv', 'label' => 'CV', 'hint' => 'PDF', 'accept' => '.pdf', 'max' => 10, 'limit' => 1, 'required' => true])
                            @include('pages.partials.expert-proof-upload', ['field' => 'certificates', 'label' => 'Certificates', 'hint' => 'PDF/JPG · up to 5', 'accept' => '.pdf,.jpg,.jpeg', 'max' => 10, 'limit' => 5])
                            @include('pages.partials.expert-proof-upload', ['field' => 'identity', 'label' => 'NID / Passport', 'hint' => 'Optional · for the agreement', 'accept' => '.pdf,.jpg,.jpeg,.png', 'max' => 10, 'limit' => 1])
                            <label>LinkedIn profile link<input type="url" name="linkedin" value="{{ old('linkedin') }}" maxlength="500" placeholder="https://linkedin.com/in/your-name"></label>
                        </fieldset>

                        <fieldset class="idea-panel" x-show="step === 5" x-cloak x-ref="step5" aria-labelledby="expert-send">
                            <h2 id="expert-send" tabindex="-1">5 · Agree &amp; send</h2>
                            @foreach (['accurate' => 'All information is true.', 'confidential' => 'I will keep every idea I see confidential and will not use it for myself.', 'conflict' => 'I will tell RICH if I have any conflict of interest.'] as $name => $label)
                                <label class="idea-consent"><input type="checkbox" name="{{ $name }}" value="1" required @checked(old($name))>{{ $label }}</label>
                            @endforeach
                            <p class="idea-note">If approved, you’ll be asked to sign the <strong>Expert Framework Agreement</strong>. Project compensation is set in a separate agreement.</p>
                        </fieldset>

                        <nav class="idea-actions" aria-label="Form navigation">
                            <a href="{{ route('login') }}" class="idea-button" x-show="step === 1">Back</a>
                            <button type="button" class="idea-button" x-show="step > 1" x-cloak @click="go(step - 1)">Back</button>
                            <button type="button" class="idea-button idea-primary" x-show="step < 5" @click="advance()">Next step</button>
                            <button type="submit" class="idea-button idea-primary" x-show="step === 5" x-cloak>Send my application</button>
                        </nav>
                    </form>
                @endif
            </div>
            <aside class="expert-application-aside" aria-labelledby="expert-process">
                <div class="expert-aside-art" aria-hidden="true">
                    @include('pages.partials.expert-registration-art')
                </div>
                <div class="expert-aside-copy">
                    <section>
                        <h2 id="expert-process">How it works</h2>
                        <ol>
                            <li>Fill in this form (about 10 minutes).</li>
                            <li>The Deputy Director checks your proof.</li>
                            <li>Attend a short interview by phone or in person.</li>
                            <li>If approved, sign the Expert Agreement.</li>
                            <li>Receive ideas to assess or guide.</li>
                        </ol>
                    </section>
                    <section>
                        <h2>What you get</h2>
                        <p>For judging, a fixed fee per idea as agreed with RICH.</p>
                        <p>For guiding a product, any profit share is set in the project agreement.</p>
                    </section>
                </div>
            </aside>
        </div>
    </section>
</x-layouts.app>
