{{--
    The PR programme invitation, a thin bar at the very top of the home page.
    It sits inside the sticky site header, so it stays in view while the page
    scrolls. Closing it hides it for a week on this browser; without script
    the close button never shows and the bar simply stays.
--}}
<div data-pr-banner class="relative z-30 bg-navy-900 text-white">
    <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-2 sm:gap-4 sm:px-6 lg:px-8">
        <span class="hidden shrink-0 rounded-full border border-gold-300/40 px-2.5 py-0.5 text-[12.5px] font-semibold text-gold-300 sm:inline">{{ __('affiliate.banner.label') }}</span>
        <p class="min-w-0 flex-1 text-[13.5px] leading-snug sm:text-[14px]">
            <span class="hidden sm:inline">{{ __('affiliate.banner.text') }}</span>
            <span class="sm:hidden">{{ __('affiliate.banner.short') }}</span>
        </p>
        <a href="{{ route('affiliate.landing') }}"
           class="inline-flex min-h-8 shrink-0 items-center rounded-full bg-gold-400 px-3.5 text-[13px] font-bold whitespace-nowrap text-navy-900 transition-colors hover:bg-gold-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-300">
            {{ __('affiliate.banner.action') }}
        </a>
        <button type="button" data-pr-banner-close hidden aria-label="{{ __('affiliate.banner.close') }}"
                class="pr-banner-close grid size-8 shrink-0 cursor-pointer place-items-center rounded-full text-white/75 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-gold-300">
            <x-ui-icon name="x" class="size-4" />
        </button>
    </div>
</div>
<script>
    (() => {
        const banner = document.currentScript.previousElementSibling;
        const key = 'rich.pr-banner.hidden-until';
        try {
            if (Number(localStorage.getItem(key)) > Date.now()) return banner.remove();
        } catch (e) {}
        const close = banner.querySelector('[data-pr-banner-close]');
        close.hidden = false;
        close.addEventListener('click', () => {
            try { localStorage.setItem(key, String(Date.now() + 7 * 24 * 60 * 60 * 1000)); } catch (e) {}
            banner.remove();
        });
    })();
</script>
