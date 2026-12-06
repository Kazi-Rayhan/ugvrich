<x-layouts.app :description="$site->get('hero_subheading')">
    {{-- Rhythm: dark hero → light numbers → dark wings → light about and partners → dark close. --}}
    @include('partials.home.hero')
    {{-- @include('partials.home.dashboard') --}}
    @include('partials.home.wings')
    @include('partials.home.marquee', ['homepage' => true])
    @if ($stats->isNotEmpty())
        <section class="bg-ink-50 py-16 sm:py-20">
            <div class="container-rich">
                @include('partials.innovation-pipeline')
            </div>
        </section>
    @endif
    @include('partials.home.about')
    @include('partials.home.cta')

    {{-- Flowers that follow a visitor here from the inauguration at /inaugurate --}}
    @include('partials.welcome-petals')
</x-layouts.app>
