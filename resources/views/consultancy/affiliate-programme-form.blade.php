@php
    use App\Models\AffiliateProgramme;
    use App\Models\AffiliateProgrammeField;

    $editing = $programme->exists;
    // Raw column values: the page's language must not swap English inputs for Bangla ones.
    $value = fn (string $key) => old($key, $programme->getAttributeValue($key));
    $lines = fn (string $key) => old($key, implode("\n", (array) $programme->getAttributeValue($key)));
    $reward = old('reward', $programme->reward_minor === null ? null : $programme->reward_minor / 100);
    $questions = old('questions', $programme->fields->map(fn (AffiliateProgrammeField $f) => [
        'id' => $f->id, 'type' => $f->type, 'label' => $f->getAttributeValue('label'), 'label_bn' => $f->getAttributeValue('label_bn'),
        'help' => $f->getAttributeValue('help'), 'help_bn' => $f->getAttributeValue('help_bn'), 'required' => $f->is_required,
    ])->all());
    $draft = ! $editing || $programme->status === AffiliateProgramme::DRAFT;

    $input = 'w-full min-h-11 rounded-lg border border-ink-300 bg-white px-3 text-[15px] text-ink-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 aria-invalid:border-rose-500';
    $area = 'w-full rounded-lg border border-ink-300 bg-white px-3 py-2 text-[15px] text-ink-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 aria-invalid:border-rose-500';
    $label = 'grid gap-1.5 text-[14px] font-semibold text-ink-800';
    $hint = 'text-[13px] font-normal text-ink-600';
    $card = 'rounded-2xl border border-ink-200 bg-white p-5 sm:p-6';
    $button = 'inline-flex min-h-11 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-5 text-[15px] font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600';
@endphp

<x-consultancy-dashboard :application="$application" :page="$editing ? 'referral_programme_edit' : 'referral_programme_new'">
    <a href="{{ route('expert.affiliate.programmes.index') }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-teal-800 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-teal-600">
        <x-ui-icon name="arrow-left" class="size-4" /> {{ __('affiliate_manage.nav.programmes') }}
    </a>

    @if ($editing)
        @if ($programme->review_note && $programme->status === AffiliateProgramme::DRAFT)
            <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-[14px] text-amber-900"><strong>{{ __('affiliate_manage.programme.note') }}:</strong> {{ $programme->review_note }}</p>
        @elseif ($programme->status === AffiliateProgramme::PENDING)
            <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-[14px] text-amber-900">{{ __('affiliate_manage.programme.pending_note') }}</p>
        @elseif ($programme->status === AffiliateProgramme::LIVE)
            <p class="rounded-xl border border-teal-200 bg-teal-50 p-4 text-[14px] text-teal-900">{{ __('affiliate_manage.programme.live_note') }}</p>
        @endif
    @endif

    <form method="POST" enctype="multipart/form-data" class="grid gap-5"
          action="{{ $editing ? route('expert.affiliate.programmes.update', $programme) : route('expert.affiliate.programmes.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <section class="{{ $card }} grid gap-5" aria-labelledby="sec-about">
            <div>
                <h2 id="sec-about" class="font-display text-[18px] font-bold text-ink-950">{{ __('affiliate_manage.form.about') }}</h2>
                <p class="mt-1 {{ $hint }}">{{ __('affiliate_manage.form.about_hint') }}</p>
            </div>
            @foreach ([
                'title' => ['text', 150, true, null],
                'short_title' => ['text', 60, false, 'short_hint'],
                'summary' => ['text', 255, true, null],
                'description' => ['area', 5000, false, 'description_hint'],
            ] as $key => [$kind, $max, $required, $help])
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (['' => 'english', '_bn' => 'bangla'] as $suffix => $language)
                        @php($name = $key.$suffix)
                        <label class="{{ $label }}">
                            <span>{{ __('affiliate_manage.form.'.$key) }} <span class="font-normal text-ink-500">({{ __('affiliate_manage.form.'.$language) }})</span></span>
                            @if ($kind === 'area')
                                <textarea @if ($suffix) lang="bn" @endif name="{{ $name }}" rows="5" maxlength="{{ $max }}" class="{{ $area }}" @error($name) aria-invalid="true" @enderror>{{ $value($name) }}</textarea>
                            @else
                                <input @if ($suffix) lang="bn" @endif name="{{ $name }}" type="text" maxlength="{{ $max }}" value="{{ $value($name) }}" class="{{ $input }}" @required($required && ! $suffix) @error($name) aria-invalid="true" @enderror>
                            @endif
                            @if ($help && ! $suffix)<span class="{{ $hint }}">{{ __('affiliate_manage.form.'.$help) }}</span>@endif
                            @error($name)<span class="text-[13px] font-medium text-rose-700">{{ $message }}</span>@enderror
                        </label>
                    @endforeach
                </div>
            @endforeach
            <label class="{{ $label }} sm:max-w-xs">
                {{ __('affiliate_manage.form.category') }}
                <select name="category" class="{{ $input }}" required>
                    @foreach (AffiliateProgramme::CATEGORIES as $category)
                        <option value="{{ $category }}" @selected($value('category') === $category)>{{ __('affiliate.categories.'.$category) }}</option>
                    @endforeach
                </select>
            </label>
        </section>

        <section class="{{ $card }} grid gap-5 sm:grid-cols-2" aria-labelledby="sec-media">
            <h2 id="sec-media" class="font-display text-[18px] font-bold text-ink-950 sm:col-span-2">{{ __('affiliate_manage.form.media') }}</h2>
            <div class="grid content-start gap-3">
                @if ($thumb = $programme->thumbnailUrl())
                    <img src="{{ $thumb }}" alt="" width="1600" height="800" class="aspect-[2/1] w-full max-w-sm rounded-xl object-cover">
                @endif
                <label class="{{ $label }}">
                    {{ __('affiliate_manage.form.thumbnail') }}
                    <input name="thumbnail" type="file" accept="image/jpeg,image/png,image/webp" @error('thumbnail') aria-invalid="true" @enderror
                           class="w-full rounded-lg border border-dashed border-ink-300 bg-white p-2 text-[14px] font-normal text-ink-700 file:mr-3 file:min-h-9 file:cursor-pointer file:rounded-md file:border-0 file:bg-teal-50 file:px-3 file:font-semibold file:text-teal-800 focus-visible:outline-2 focus-visible:outline-teal-600">
                    <span class="{{ $hint }}">{{ __('affiliate_manage.form.thumbnail_hint') }}</span>
                    @error('thumbnail')<span class="text-[13px] font-medium text-rose-700">{{ $message }}</span>@enderror
                </label>
            </div>
            <label class="{{ $label }} content-start">
                {{ __('affiliate_manage.form.video') }}
                <input name="video_url" type="url" inputmode="url" placeholder="https://" maxlength="255" value="{{ $value('video_url') }}" class="{{ $input }}" @error('video_url') aria-invalid="true" @enderror>
                <span class="{{ $hint }}">{{ __('affiliate_manage.form.video_hint') }}</span>
                @error('video_url')<span class="text-[13px] font-medium text-rose-700">{{ $message }}</span>@enderror
            </label>
        </section>

        <section class="{{ $card }} grid gap-5" aria-labelledby="sec-details">
            <h2 id="sec-details" class="font-display text-[18px] font-bold text-ink-950">{{ __('affiliate_manage.form.details') }}</h2>
            @foreach (['instructions' => true, 'incentive' => true, 'eligibility' => false, 'conduct' => false] as $key => $isList)
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (['' => 'english', '_bn' => 'bangla'] as $suffix => $language)
                        @php($name = $key.$suffix)
                        <label class="{{ $label }}">
                            <span>{{ __('affiliate_manage.form.'.$key) }} <span class="font-normal text-ink-500">({{ __('affiliate_manage.form.'.$language) }})</span></span>
                            <textarea @if ($suffix) lang="bn" @endif name="{{ $name }}" rows="4" class="{{ $area }}" @error($name) aria-invalid="true" @enderror>{{ $isList ? $lines($name) : $value($name) }}</textarea>
                            @if ($isList && ! $suffix)<span class="{{ $hint }}">{{ __('affiliate_manage.form.lines_hint') }}</span>@endif
                            @error($name)<span class="text-[13px] font-medium text-rose-700">{{ $message }}</span>@enderror
                        </label>
                    @endforeach
                </div>
            @endforeach
        </section>

        <section class="{{ $card }} grid gap-5 sm:grid-cols-2" aria-labelledby="sec-reward">
            <h2 id="sec-reward" class="font-display text-[18px] font-bold text-ink-950 sm:col-span-2">{{ __('affiliate_manage.form.reward_section') }}</h2>
            <label class="{{ $label }} content-start sm:col-span-2 sm:max-w-sm">
                {{ __('affiliate_manage.form.reward') }}
                <input name="reward" type="number" min="0" step="0.01" inputmode="decimal" value="{{ $reward }}" class="{{ $input }}" @error('reward') aria-invalid="true" @enderror>
                <span class="{{ $hint }}">{{ __('affiliate_manage.form.reward_hint') }}</span>
                @error('reward')<span class="text-[13px] font-medium text-rose-700">{{ $message }}</span>@enderror
            </label>
            @foreach (['' => 'english', '_bn' => 'bangla'] as $suffix => $language)
                <label class="{{ $label }} content-start">
                    <span>{{ __('affiliate_manage.form.confirm_label') }} <span class="font-normal text-ink-500">({{ __('affiliate_manage.form.'.$language) }})</span></span>
                    <input @if ($suffix) lang="bn" @endif name="confirm_label{{ $suffix }}" type="text" maxlength="60" value="{{ $value('confirm_label'.$suffix) }}" class="{{ $input }}" @required(! $suffix) @error('confirm_label'.$suffix) aria-invalid="true" @enderror>
                    @unless ($suffix)<span class="{{ $hint }}">{{ __('affiliate_manage.form.confirm_hint') }}</span>@endunless
                    @error('confirm_label'.$suffix)<span class="text-[13px] font-medium text-rose-700">{{ $message }}</span>@enderror
                </label>
            @endforeach
        </section>

        <section class="{{ $card }} grid gap-4" aria-labelledby="sec-questions" data-questions>
            <div>
                <h2 id="sec-questions" class="font-display text-[18px] font-bold text-ink-950">{{ __('affiliate_manage.form.questions') }}</h2>
                <p class="mt-1 {{ $hint }}">{{ __('affiliate_manage.form.questions_hint') }}</p>
            </div>
            @if ($errors->has('questions*'))
                <p class="rounded-lg bg-rose-50 p-3 text-[14px] text-rose-800" role="alert">{{ collect($errors->getMessages())->filter(fn ($m, $k) => str_starts_with($k, 'questions'))->flatten()->first() }}</p>
            @endif
            <ol class="grid gap-3" data-question-list>
                @foreach ($questions as $i => $question)
                    @include('consultancy.partials.affiliate-question', ['i' => $i, 'question' => $question])
                @endforeach
                {{-- One blank row, so a question can be added without script. --}}
                @include('consultancy.partials.affiliate-question', ['i' => 'n'.count($questions), 'question' => []])
            </ol>
            <template data-question-template>
                @include('consultancy.partials.affiliate-question', ['i' => '__I__', 'question' => []])
            </template>
            <button type="button" data-question-add hidden class="{{ $button }} w-fit border border-dashed border-teal-600 text-teal-800 hover:bg-teal-50">
                <x-ui-icon name="plus" class="size-4" /> {{ __('affiliate_manage.form.add') }}
            </button>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <a href="{{ route('expert.affiliate.programmes.index') }}" class="{{ $button }} text-ink-700 underline-offset-4 hover:underline">{{ __('affiliate_manage.form.cancel') }}</a>
            @if ($draft)
                <button type="submit" name="intent" value="save" class="{{ $button }} border border-teal-700 text-teal-800 hover:bg-teal-50">{{ __('affiliate_manage.form.save_draft') }}</button>
                <button type="submit" name="intent" value="submit" class="{{ $button }} bg-teal-700 text-white hover:bg-teal-800">{{ __('affiliate_manage.form.save_send') }}</button>
            @else
                <button type="submit" name="intent" value="save" class="{{ $button }} bg-teal-700 text-white hover:bg-teal-800">{{ __('affiliate_manage.form.save') }}</button>
            @endif
        </div>
    </form>

    @if ($editing && $programme->isLive())
        <form method="POST" action="{{ route('expert.affiliate.programmes.close', $programme) }}" class="flex justify-end"
              onsubmit="return confirm(@js(__('affiliate_manage.programme.close_confirm')))">
            @csrf
            <button type="submit" class="{{ $button }} text-rose-700 underline underline-offset-4 hover:text-rose-800">{{ __('affiliate_manage.programme.close') }}</button>
        </form>
    @endif

    <style>
        /* A question marked for removal stays in the form, struck through, until saved. */
        [data-question]:has([data-question-remove]:checked) [data-question-body] { opacity: .45; text-decoration: line-through; }
    </style>
    <script>
        (() => {
            const section = document.querySelector('[data-questions]');
            if (!section) return;
            const list = section.querySelector('[data-question-list]');
            const template = section.querySelector('[data-question-template]');
            const add = section.querySelector('[data-question-add]');
            const reveal = () => list.querySelectorAll('[data-question-drop]').forEach((b) => b.hidden = false);
            add.hidden = false;
            reveal();
            add.addEventListener('click', () => {
                list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__I__', 'n' + Date.now()));
                reveal();
                list.lastElementChild.querySelector('input[type=text]').focus();
            });
            list.addEventListener('click', (event) => {
                const drop = event.target.closest('[data-question-drop]');
                if (drop) {
                    const row = drop.closest('[data-question]');
                    (row.nextElementSibling || row.previousElementSibling)?.querySelector('input[type=text]')?.focus();
                    row.remove();
                    return;
                }
                const move = event.target.closest('[data-question-move]');
                if (!move) return;
                const row = move.closest('[data-question]');
                const up = move.dataset.questionMove === 'up';
                const sibling = up ? row.previousElementSibling : row.nextElementSibling;
                if (!sibling) return;
                up ? sibling.before(row) : sibling.after(row);
                move.focus();
            });
        })();
    </script>
</x-consultancy-dashboard>
