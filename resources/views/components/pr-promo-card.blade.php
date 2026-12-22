<aside x-data="{ visible: true }" x-show="visible" x-transition.opacity
       style="background-color: #061a35; color: #fff; opacity: 1;"
       class="pr-promo-card fixed bottom-6 right-5 z-40 w-[min(21rem,calc(100vw-2.5rem))] rounded-2xl border-2 border-gold-300 p-4 text-white shadow-2xl shadow-black/40 sm:bottom-8 sm:right-8 sm:p-5"
       aria-label="{{ __('affiliate.banner.label') }}">
    <button type="button" @click="visible = false" aria-label="{{ __('affiliate.banner.close') }}"
            class="absolute right-3 top-3 grid size-8 place-items-center rounded-full text-white/70 transition hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-gold-300">
        <x-ui-icon name="x" class="size-4" />
    </button>

    <span class="inline-flex items-center gap-1.5 rounded-full border border-gold-300/40 bg-gold-300/10 px-2.5 py-1 text-xs font-bold text-gold-300">
        <x-ui-icon name="sparkles" class="size-3.5" aria-hidden="true" />
        {{ __('affiliate.banner.label') }}
    </span>

    @if (app()->getLocale() === 'bn')
        <p class="mt-3 pr-5 text-lg font-bold leading-snug text-white sm:text-xl">
            <span class="block text-white">UGV RICH-এর PR হয়ে</span>
            <span class="mt-0.5 block font-extrabold text-gold-300">প্রচারের মাধ্যমে আয় করুন।</span>
        </p>
    @else
        <p class="mt-3 pr-5 text-lg font-bold leading-snug text-gold-300 sm:text-xl">{{ __('affiliate.banner.text') }}</p>
    @endif

    <a href="{{ route('affiliate.landing') }}"
       class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-full bg-gold-400 px-4 text-sm font-bold text-ink-950 shadow-lg shadow-gold-400/20 transition hover:bg-gold-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-300">
        {{ __('affiliate.banner.action') }}
        <x-ui-icon name="arrow-right" class="size-4" aria-hidden="true" />
    </a>
</aside>
