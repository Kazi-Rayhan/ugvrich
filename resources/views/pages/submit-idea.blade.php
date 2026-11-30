@php
    $steps = [
        ['About you', 'আপনার পরিচয়'],
        ['Your idea', 'আপনার আইডিয়া'],
        ['Money needed', 'প্রোটোটাইপ বানাতে কত টাকা লাগবে?'],
        ['Check & send', 'যাচাই করে পাঠান'],
    ];
    $roles = ['student' => 'Student', 'staff' => 'Teacher / Staff', 'public' => 'General public', 'company' => 'Company / Startup'];
    $defaults = ['role' => 'student', 'name' => $innovator?->name ?? '', 'email' => $innovator?->email ?? '', 'phone' => $innovatorPhone ?? ''];
    $draft = array_replace($defaults, session()->getOldInput());
@endphp

<x-layouts.app :title="__('site.actions.submit_idea')" :description="__('site.ideas.meta_description')">
    <section class="idea-wizard">
        <div class="container-rich idea-wizard-layout">
          <div class="idea-wizard-wrap">
            <header>
                <h1>Send your idea</h1>
                <p lang="bn">আপনার আইডিয়া পাঠান — ১০ মিনিট লাগবে। ভালো আইডিয়া হলে UGV RICH টাকা দিয়ে প্রোটোটাইপ বানাবে, লাভের ভাগ আপনিও পাবেন।</p>
                <p>Your idea is kept private. Only the Innovation Wing team and the experts who check it can see it.</p>
            </header>

            @guest
                <div class="idea-account">
                    <p>{{ __('innovator.submit.existing') }} <a href="{{ route('login', ['from' => 'submit-idea']) }}">{{ __('innovator.submit.sign_in') }}</a></p>
                    <p>{{ __('innovator.submit.first_time') }}</p>
                </div>
            @endguest

            @if ($errors->any())
                <ul class="my-4 list-disc rounded-lg border border-red-200 bg-red-50 p-4 pl-8 text-red-800" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <form action="{{ route('ideas.store') }}" method="POST" enctype="multipart/form-data"
                  x-data="ideaWizard(@js($draft), @js($roles), @js($areas), {{ $errors->any() ? 1 : 0 }}, {{ $innovator ? 'true' : 'false' }})"
                  @input="save()" @change="save()" @submit.prevent="send()" novalidate>
                @csrf
                <input type="hidden" name="wizard" value="1">
                <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">

                <ol class="idea-steps" aria-label="Submission progress">
                    @foreach ($steps as $index => [$label, $bangla])
                        @php($number = $index + 1)
                        <li>
                            <button type="button" :aria-current="step === {{ $number }} ? 'step' : null"
                                    :data-complete="step > {{ $number }}" :disabled="step <= {{ $number }}"
                                    @click="go({{ $number }})">{{ $number }} · {{ $label }}</button>
                        </li>
                    @endforeach
                </ol>

                @foreach ($steps as $index => [$label, $bangla])
                    @php($number = $index + 1)
                    <fieldset class="idea-panel" aria-labelledby="idea-step-{{ $number }}" x-ref="step{{ $number }}" x-show="step === {{ $number }}" @if ($number > 1) x-cloak @endif>
                        <h2 id="idea-step-{{ $number }}" tabindex="-1">{{ $number }} · {{ $label }} <small lang="bn">{{ $bangla }}</small></h2>

                        @if ($number === 1)
                            <div class="idea-group">
                                <span class="idea-label" id="idea-role-label">I am a…</span>
                                <div class="idea-options" role="group" aria-labelledby="idea-role-label">
                                    @foreach ($roles as $value => $role)
                                        <label class="idea-pill"><input type="radio" name="role" value="{{ $value }}" x-model="draft.role"><span>{{ $role }}</span></label>
                                    @endforeach
                                </div>
                            </div>
                            <div class="idea-grid">
                                <label>Full name<input name="name" x-model="draft.name" placeholder="Your full name" autocomplete="name" maxlength="150" required></label>
                                <label>Mobile number<input type="tel" name="phone" x-model="draft.phone" placeholder="01XXXXXXXXX" autocomplete="tel" maxlength="40" required></label>
                                <label>Email<input type="email" name="email" x-model="draft.email" placeholder="name@email.com" autocomplete="email" maxlength="180" @readonly($innovator) required></label>
                                <label>Department<select name="department" x-model="draft.department">
                                    <option value="">Select department</option>
                                    @foreach (config('rich.departments') as $code => $department)
                                        <option value="{{ $code }}">{{ $code }}</option>
                                    @endforeach
                                </select></label>
                                <label>Student ID<input name="student_id" x-model="draft.student_id" placeholder="[STUDENT ID]" maxlength="60"></label>
                                <label>Team name (if any)<input name="team_name" x-model="draft.team_name" placeholder="Your team name" maxlength="150"></label>
                            </div>
                            <div class="idea-group">
                                <span class="idea-label">Team members</span>
                                <p class="idea-note">Add everyone who worked on this idea — their names go on the agreement.</p>
                                <div class="idea-options idea-team-options">
                                    <template x-for="(member, index) in draft.members" :key="index">
                                        <div class="idea-member">
                                            <label>Full name<input :name="'members[' + index + '][name]'" x-model="member.name" maxlength="150" :required="!!member.identifier"></label>
                                            <label>Student ID / designation<input :name="'members[' + index + '][identifier]'" x-model="member.identifier" maxlength="150" :required="!!member.name"></label>
                                            <button type="button" :aria-label="'Remove team member ' + (index + 1)" @click="draft.members.splice(index, 1); save()">×</button>
                                        </div>
                                    </template>
                                    <button class="idea-pill idea-dashed" type="button" x-show="draft.members.length < 20" @click="addMember()">+ Add member</button>
                                </div>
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
                            <p class="idea-note">Write each thing you need to buy. The total adds up by itself. A rough guess is fine — experts will help fix it.</p>
                            <div class="idea-budget-scroll">
                                <table class="idea-budget">
                                    <thead><tr><th scope="col">Item</th><th scope="col">Qty</th><th scope="col">Price each (Tk)</th><th scope="col" colspan="2">Total (Tk)</th></tr></thead>
                                    <tbody>
                                        <template x-for="(item, index) in draft.items" :key="index">
                                            <tr>
                                                <td><input :name="'items[' + index + '][name]'" x-model="item.name" :aria-label="'Item ' + (index + 1)" placeholder="Item name" maxlength="150" :required="item.quantity !== '' || item.price !== ''"></td>
                                                <td><input type="number" min="1" max="99999" :name="'items[' + index + '][quantity]'" x-model="item.quantity" :aria-label="'Quantity for item ' + (index + 1)" :required="!!item.name || item.price !== ''"></td>
                                                <td><input type="number" min="0" max="999999999" step="0.01" :name="'items[' + index + '][price]'" x-model="item.price" :aria-label="'Unit price for item ' + (index + 1)" :required="!!item.name || item.quantity !== ''"></td>
                                                <td x-text="formatMoney(itemTotal(item))"></td>
                                                <td><button type="button" :aria-label="'Remove item ' + (index + 1)" @click="draft.items.splice(index, 1); save()">×</button></td>
                                            </tr>
                                        </template>
                                        <tr><td colspan="5"><button class="idea-pill idea-dashed" type="button" x-show="draft.items.length < 20" @click="addItem()">+ Add item</button></td></tr>
                                    </tbody>
                                    <tfoot><tr><th scope="row" colspan="3">Total money needed</th><td colspan="2" x-text="'Tk ' + formatMoney(total)"></td></tr></tfoot>
                                </table>
                            </div>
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
                            <p class="idea-note">Use your best estimate for each cost.</p>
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
                    <a class="idea-button" href="{{ route('startup') }}" x-show="step === 1">Back</a>
                    <button class="idea-button" type="button" x-show="step > 1" x-cloak @click="go(step - 1)">Back</button>
                    <div>
                        <span class="idea-note" x-show="saved" x-cloak>Saved automatically</span>
                        <button class="idea-button idea-primary" type="button" x-show="step < 4" @click="advance()">Next step</button>
                        <button class="idea-button idea-primary" type="submit" x-show="step === 4" x-cloak>Send my idea</button>
                    </div>
                </nav>
            </form>
          </div>

          <div class="idea-wizard-art" aria-hidden="true">
            @include('pages.partials.idea-illustration')
          </div>
        </div>
    </section>
</x-layouts.app>
