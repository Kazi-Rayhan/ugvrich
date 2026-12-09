@php
    $hasProgramme = count($joinedProgrammes) > 0;
    $inline = $newFor && $hasProgramme;
@endphp

<x-affiliate-dashboard page="leads">
    @if ($hasProgramme)
        <x-slot:action>
            <a href="{{ route('affiliate.leads.index', ['new' => array_key_first($joinedProgrammes)]) }}" data-lead-programme=""
               class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-gold-400 px-4 text-[14px] font-bold whitespace-nowrap text-navy-900 hover:bg-gold-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                <x-ui-icon name="plus" class="size-4" /> <span class="sr-only sm:not-sr-only">{{ __('affiliate.leads.new') }}</span>
            </a>
        </x-slot:action>
    @endif

    @if ($inline)
        @include('affiliate.dashboard.partials.lead-dialog', ['affiliate' => $affiliate, 'preselect' => $newFor, 'inline' => true])
    @endif

    <nav aria-label="{{ __('affiliate.leads.filter') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach (['pending' => 'clock', 'review' => 'users', 'confirmed' => 'check', 'paid' => 'wallet'] as $key => $icon)
            <a href="{{ route('affiliate.leads.index', $status === $key ? [] : ['status' => $key]) }}" @if ($status === $key) aria-current="true" @endif
               class="flex items-center gap-3 rounded-2xl border border-ink-200 bg-white p-4 hover:border-ink-300 focus-visible:outline-2 focus-visible:outline-brand-600 aria-[current=true]:border-2 aria-[current=true]:border-gold-400">
                @include('affiliate.dashboard.partials.status-icon', ['key' => $key, 'icon' => $icon])
                <span class="min-w-0">
                    <span class="block font-display text-[22px] font-bold leading-tight tabular-nums">{{ \App\Models\Affiliate::taka(($counts[$key] ?? 0) * 100) }}</span>
                    <span class="block text-[14px] text-ink-600">{{ __('affiliate.leads.statuses.'.$key) }}</span>
                </span>
            </a>
        @endforeach
    </nav>

    <section class="overflow-hidden rounded-2xl border border-ink-200 bg-white">
        @if ($status)
            <p class="flex items-center justify-between gap-3 border-b border-ink-100 px-5 py-3 text-[14px] text-ink-600">
                {{ __('affiliate.leads.statuses.'.$status) }}
                <a href="{{ route('affiliate.leads.index') }}" class="font-semibold text-brand-700 underline-offset-4 hover:underline">{{ __('affiliate.leads.all') }}</a>
            </p>
        @endif
        @if ($leads->isEmpty())
            <p class="p-6 text-[15px] text-ink-600">{{ $hasProgramme ? __('affiliate.leads.empty') : __('affiliate.leads.no_programme') }}</p>
            @unless ($hasProgramme)
                <a href="{{ route('affiliate.programmes.index') }}" class="mx-6 mb-6 inline-flex min-h-11 items-center rounded-lg bg-navy-800 px-5 text-[15px] font-bold text-white hover:bg-navy-700">{{ __('affiliate.dashboard.nav.programmes') }}</a>
            @endunless
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left sm:min-w-[40rem] text-[15px]">
                    <thead class="text-[13px] text-ink-600">
                        <tr class="border-b border-ink-100">
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('affiliate.leads.name') }}</th>
                            <th scope="col" class="hidden px-3 py-3 font-semibold sm:table-cell">{{ __('affiliate.leads.programme') }}</th>
                            <th scope="col" class="hidden px-3 py-3 font-semibold sm:table-cell">{{ __('affiliate.leads.date') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('affiliate.leads.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($leads as $lead)
                            <tr class="border-b border-ink-100 last:border-0">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-gold-100 text-[12.5px] font-bold text-gold-700" aria-hidden="true">{{ $lead->initials() }}</span>
                                        <span class="min-w-0">
                                            <span class="block font-semibold text-ink-950">{{ $lead->name }}</span>
                                            <span class="block text-[13px] text-ink-600">{{ $lead->phone }}</span>
                                            <span class="block text-[13px] text-ink-600 sm:hidden">{{ $lead->programmeName() }}@if ($lead->interest), {{ $lead->interest }}@endif</span>
                                            @if ($answers = $lead->answerList())
                                                <details class="mt-1 text-[13px]">
                                                    <summary class="cursor-pointer font-semibold text-brand-700 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600">{{ __('affiliate.leads.details') }}</summary>
                                                    <dl class="mt-2 grid max-w-80 gap-1.5">
                                                        @foreach ($answers as $answer)
                                                            <div>
                                                                <dt class="text-ink-500">{{ $answer['label'] }}</dt>
                                                                <dd class="break-words text-ink-800">
                                                                    @if ($answer['url'])
                                                                        <a href="{{ $answer['url'] }}" target="_blank" rel="noopener" class="font-semibold text-brand-700 underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-brand-600">{{ $answer['text'] }}</a>
                                                                    @else
                                                                        <span class="whitespace-pre-line">{{ $answer['text'] }}</span>
                                                                    @endif
                                                                </dd>
                                                            </div>
                                                        @endforeach
                                                    </dl>
                                                </details>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td class="hidden px-3 py-3 text-ink-700 sm:table-cell">
                                    {{ $lead->programmeName() }}
                                    @if ($lead->interest)<span class="block text-[13px] text-ink-600">{{ $lead->interest }}</span>@endif
                                </td>
                                <td class="hidden px-3 py-3 whitespace-nowrap text-ink-700 sm:table-cell">{{ ($lead->expected_on ?? $lead->created_at)->translatedFormat('j M Y') }}</td>
                                <td class="py-3 pr-4 pl-2 sm:px-5">
                                    @include('affiliate.dashboard.partials.status', ['status' => $lead->status, 'label' => __('affiliate.leads.statuses.'.$lead->status)])
                                    @if ($lead->confirmed_on && in_array($lead->status, ['confirmed', 'paid'], true))
                                        <span class="mt-1 block text-[13px] text-ink-600">{{ $lead->programmeRecord?->confirmLabel() ?? __('affiliate.leads.confirmed_on') }}: {{ $lead->confirmed_on->translatedFormat('j M Y') }}</span>
                                    @endif
                                    @if ($lead->reason)<span class="mt-1 block max-w-40 sm:max-w-60 text-[13px] text-ink-600">{{ $lead->reason }}</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($leads->hasPages())<div class="border-t border-ink-100 px-5 py-3">{{ $leads->links() }}</div>@endif
        @endif
    </section>

    @unless ($inline)
        @include('affiliate.dashboard.partials.lead-dialog')
    @endunless
</x-affiliate-dashboard>
