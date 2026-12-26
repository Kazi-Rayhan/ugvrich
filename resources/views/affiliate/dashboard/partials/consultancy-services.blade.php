{{--
    Every service of the consultancy programme by category, as on Earn with us
    (App\Support\PrServices). The script shows one category at a time; without
    it every category is listed.
--}}
@php
    $digits = fn (int $n) => \App\Support\Numerals::localize($n);
    $total = collect($serviceGroups)->sum(fn ($group) => count($group['items']));
@endphp
@if ($total)
    <section class="min-w-0 space-y-4" aria-labelledby="services-title" data-service-groups>
        <h3 id="services-title" class="font-display text-[17px] font-bold text-ink-950">{{ __('affiliate.dashboard.services', ['count' => $digits($total)]) }}</h3>
        <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('affiliate.dashboard.service_categories') }}" data-service-filters hidden>
            @foreach ($serviceGroups as $slug => $group)
                <button type="button" data-service-filter="{{ $slug }}" aria-pressed="false" class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-ink-300 bg-white px-3.5 py-2 text-left text-[14px] font-semibold text-ink-700 hover:bg-ink-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 aria-pressed:border-navy-800 aria-pressed:bg-navy-800 aria-pressed:text-white">
                    {{ $group['label'] }} <span class="opacity-75">{{ $digits(count($group['items'])) }}</span>
                </button>
            @endforeach
        </div>
        @foreach ($serviceGroups as $slug => $group)
            <div data-service-group="{{ $slug }}">
                <h4 class="text-[15px] font-bold text-ink-900">{{ $group['label'] }}</h4>
                <ul class="mt-2 grid gap-3 sm:grid-cols-2" role="list">
                    @foreach ($group['items'] as $item)
                        <li>
                            <a href="{{ $item['url'] }}" class="group flex h-full items-start justify-between gap-3 rounded-xl border border-ink-200 bg-ink-50/60 p-4 hover:border-brand-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                                <span class="min-w-0">
                                    <span class="block font-display text-[15px] font-bold text-ink-950 underline-offset-4 group-hover:underline">{{ $item['title'] }}</span>
                                    <span class="mt-1 block text-[14px] text-ink-600">{{ $item['text'] }}</span>
                                </span>
                                <x-ui-icon name="arrow-right" class="mt-0.5 size-4 shrink-0 text-brand-700" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </section>
    <script>
        document.querySelectorAll('[data-service-groups]').forEach((root) => {
            const buttons = root.querySelectorAll('[data-service-filter]');
            const show = (slug) => {
                buttons.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.serviceFilter === slug)));
                root.querySelectorAll('[data-service-group]').forEach((group) => { group.hidden = group.dataset.serviceGroup !== slug; });
            };
            buttons.forEach((button) => button.addEventListener('click', () => show(button.dataset.serviceFilter)));
            root.querySelector('[data-service-filters]').hidden = false;
            show(buttons[0].dataset.serviceFilter);
        });
    </script>
@endif
