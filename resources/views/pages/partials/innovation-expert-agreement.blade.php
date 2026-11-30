@php
    $terms = $engagement->terms;
    $local = fn (array $item, string $key) => app()->isLocale('bn') && filled($item[$key.'_bn'] ?? null)
        ? $item[$key.'_bn'] : $item[$key];
    $checked = collect(old('reviewed', []))->filter(fn ($value) => in_array($value, ['1', 1, true], true))
        ->keys()->map(fn ($key) => (string) $key)->all();
@endphp

<div class="mt-5 max-w-4xl">
    <h2 class="font-display text-xl font-bold text-navy-900">{{ $local($terms, 'title') }}</h2>
    @if ($engagement->signed_at)
        <p class="my-3 text-sm font-semibold text-brand-800">
            {{ __('innovation_expert.agreement_receipt', [
                'name' => $engagement->signature_name,
                'date' => $engagement->signed_at->timezone('Asia/Dhaka')->translatedFormat('j M Y, g:i A'),
            ]) }}
        </p>
        <a class="text-sm font-semibold text-brand-700 underline" href="{{ route('innovation.experts.agreements.signature') }}">{{ __('innovation_expert.download_signature') }}</a>
        @foreach ($terms['sections'] as $item)
            <section class="mt-4 rounded-lg border border-ink-200 p-4">
                <h3 class="font-bold text-navy-900">{{ $local($item, 'title') }}</h3>
                <p class="mt-2 whitespace-pre-wrap text-sm leading-relaxed text-ink-700">{{ $local($item, 'description') }}</p>
            </section>
        @endforeach
    @else
        <p class="mt-2 text-sm text-ink-700">{{ __('innovation_expert.agreement_instructions') }}</p>
        <form method="POST" action="{{ route('innovation.experts.agreements.sign') }}"
              class="mt-4 grid gap-3" x-data="innovationAgreement(@js($checked), {{ count($terms['sections']) }})"
              x-effect="if (!ready && drawn) clear()" @submit="submit($event)">
            @csrf
            <input type="hidden" name="version" value="{{ $engagement->version }}">
            <input type="hidden" name="signature" x-ref="signature">
            @foreach ($terms['sections'] as $index => $item)
                <details class="rounded-lg border border-ink-200 p-4" @if ($loop->first) open @endif>
                    <summary class="cursor-pointer font-bold text-navy-900">{{ $local($item, 'title') }}</summary>
                    <p class="mt-3 whitespace-pre-wrap text-sm leading-relaxed text-ink-700">{{ $local($item, 'description') }}</p>
                    <label class="mt-3 flex items-center gap-2 text-sm font-semibold text-brand-800">
                        <input type="checkbox" value="{{ $index }}" x-model="checked" class="size-4 accent-brand-600">
                        <input type="hidden" name="reviewed[{{ $index }}]" :value="checked.includes(@js((string) $index)) ? '1' : ''">
                        {{ __('innovation_expert.reviewed_section') }}
                    </label>
                </details>
            @endforeach
            <p class="text-sm text-ink-600" aria-live="polite">{{ __('innovation_expert.sections_reviewed') }} <span x-text="checked.length"></span> / {{ count($terms['sections']) }}</p>

            <section x-show="ready" x-cloak class="grid gap-3 rounded-xl border border-brand-200 bg-brand-50 p-4">
                <h3 class="font-bold text-navy-900" id="innovation-signature-heading">{{ __('innovation_expert.sign_agreement') }}</h3>
                <label class="grid gap-1 text-sm font-semibold text-ink-700">
                    {{ __('innovation_expert.signature_name') }}
                    <input name="signature_name" value="{{ old('signature_name', auth()->user()->name) }}" :required="ready" maxlength="150" autocomplete="name" class="rounded-lg border border-ink-300 bg-white p-2">
                </label>
                <p class="text-sm text-ink-700">{{ __('innovation_expert.signature_help') }}</p>
                <canvas x-ref="canvas" width="720" height="240" aria-labelledby="innovation-signature-heading"
                        class="block h-auto w-full max-w-2xl touch-none rounded-lg border border-ink-300 bg-white"
                        @pointerdown="start($event)" @pointermove="move($event)" @lostpointercapture="pointer = null"></canvas>
                <button type="button" class="justify-self-start text-sm font-semibold text-brand-700 underline" @click="clear()">{{ __('innovation_expert.clear_signature') }}</button>
                <p class="text-sm text-red-700" role="alert" x-show="missing">{{ __('innovation_expert.signature_error') }}</p>
                <label class="flex items-start gap-2 text-sm font-semibold text-ink-700">
                    <input type="checkbox" name="terms" value="1" :required="ready" class="mt-0.5 size-4 accent-brand-600" @checked(old('terms'))>
                    {{ __('innovation_expert.accept_agreement') }}
                </label>
                <div><button type="submit" class="btn-primary" :disabled="sending">{{ __('innovation_expert.sign_agreement') }}</button></div>
            </section>
        </form>
    @endif
</div>
