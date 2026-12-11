{{--
    A programme's description and introduction video, on its public page and
    in the partner dashboard. YouTube and Vimeo links play in place; any other
    link opens in a new tab. $compact tightens it for the dashboard.
--}}
@php
    $paragraphs = $programme->descriptionParagraphs();
    $embed = $programme->videoEmbedUrl();
    $compact ??= false;
@endphp
@if ($paragraphs || $programme->video_url)
    <section @class(['grid gap-5', 'mt-12' => ! $compact, 'rounded-2xl border border-ink-200 bg-white p-5 sm:p-6' => $compact]) aria-labelledby="about-title">
        <h2 id="about-title" @class(['font-display font-bold text-ink-950', 'text-[clamp(1.5rem,2vw,2rem)]' => ! $compact, 'text-[16px]' => $compact])>{{ __('affiliate.programmes.about') }}</h2>
        @if ($embed)
            <div class="aspect-video w-full overflow-hidden rounded-2xl bg-navy-900">
                <iframe src="{{ $embed }}" title="{{ __('affiliate.programmes.video_title', ['title' => $programme->title]) }}" class="h-full w-full" loading="lazy"
                        allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
            </div>
        @elseif ($programme->video_url)
            <a href="{{ $programme->video_url }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex w-fit min-h-11 items-center gap-2 rounded-lg border border-navy-700 px-4 text-[15px] font-semibold text-navy-800 hover:bg-navy-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                <x-ui-icon name="play" class="size-4" /> {{ __('affiliate.programmes.watch') }}
            </a>
        @endif
        @foreach ($paragraphs as $paragraph)
            <p @class(['max-w-[65ch] whitespace-pre-line text-ink-700', 'text-[16px]' => ! $compact, 'text-[15px]' => $compact])>{{ $paragraph }}</p>
        @endforeach
    </section>
@endif
