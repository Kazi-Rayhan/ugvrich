@php
    use App\Models\AffiliateLead;
    $badge = [
        AffiliateLead::PENDING => 'bg-amber-50 text-amber-800', AffiliateLead::REVIEW => 'bg-sky-50 text-sky-800',
        AffiliateLead::CONFIRMED => 'bg-teal-50 text-teal-800', AffiliateLead::PAID => 'bg-emerald-50 text-emerald-800',
        AffiliateLead::NOT_CONFIRMED => 'bg-rose-50 text-rose-800',
    ];
    $query = fn (array $change) => array_filter(array_merge(['programme' => $only?->slug, 'status' => $status], $change));
    $tab = 'inline-flex min-h-10 items-center gap-2 rounded-lg border px-3.5 text-[14px] font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600';
@endphp

<x-consultancy-dashboard :application="$application" page="referral_leads">
    <p class="max-w-[65ch] text-[15px] text-ink-600">{{ __('affiliate_manage.lead.intro') }}</p>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="flex flex-wrap gap-2" aria-label="{{ __('affiliate.leads.filter') }}">
            <a href="{{ route('expert.affiliate.leads.index', $query(['status' => null])) }}" @if (! $status) aria-current="true" @endif
               class="{{ $tab }} border-ink-200 bg-white text-ink-700 hover:bg-ink-50 aria-[current=true]:border-teal-700 aria-[current=true]:bg-teal-50 aria-[current=true]:text-teal-900">
                {{ __('affiliate_manage.lead.all') }}
            </a>
            @foreach (AffiliateLead::STATUSES as $key)
                <a href="{{ route('expert.affiliate.leads.index', $query(['status' => $key])) }}" @if ($status === $key) aria-current="true" @endif
                   class="{{ $tab }} border-ink-200 bg-white text-ink-700 hover:bg-ink-50 aria-[current=true]:border-teal-700 aria-[current=true]:bg-teal-50 aria-[current=true]:text-teal-900">
                    {{ __('affiliate.leads.statuses.'.$key) }}
                    <span class="tabular-nums text-ink-500">{{ \App\Models\Affiliate::taka(($counts[$key] ?? 0) * 100) }}</span>
                </a>
            @endforeach
        </nav>
        @if ($programmes->count() > 1)
            <form method="GET" class="flex items-center gap-2">
                @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                <label for="lead-programme" class="sr-only">{{ __('affiliate_manage.lead.programme') }}</label>
                <select id="lead-programme" name="programme" onchange="this.form.submit()" class="min-h-10 rounded-lg border border-ink-300 bg-white px-3 text-[14px] focus-visible:outline-2 focus-visible:outline-teal-600">
                    <option value="">{{ __('affiliate_manage.lead.all_programmes') }}</option>
                    @foreach ($programmes as $programme)
                        <option value="{{ $programme->slug }}" @selected($only?->is($programme))>{{ $programme->shortName() }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="min-h-10 rounded-lg border border-ink-300 px-3 text-[14px] font-semibold">OK</button></noscript>
            </form>
        @endif
    </div>

    <section class="overflow-hidden rounded-2xl border border-ink-200 bg-white">
        @if ($leads->isEmpty())
            <p class="p-6 text-[15px] text-ink-600">{{ __('affiliate_manage.lead.empty') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[15px]">
                    <thead class="text-[13px] text-ink-600">
                        <tr class="border-b border-ink-100">
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('affiliate_manage.lead.name') }}</th>
                            <th scope="col" class="hidden px-3 py-3 font-semibold md:table-cell">{{ __('affiliate_manage.lead.programme') }}</th>
                            <th scope="col" class="hidden px-3 py-3 font-semibold sm:table-cell">{{ __('affiliate_manage.lead.partner') }}</th>
                            <th scope="col" class="hidden px-3 py-3 font-semibold sm:table-cell">{{ __('affiliate_manage.lead.sent') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('affiliate_manage.lead.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($leads as $lead)
                            <tr class="relative border-b border-ink-100 last:border-0 hover:bg-ink-50/60">
                                <td class="px-5 py-3">
                                    <a href="{{ route('expert.affiliate.leads.show', $lead) }}" class="font-semibold text-ink-950 after:absolute after:inset-0 hover:underline focus-visible:outline-2 focus-visible:outline-teal-600">{{ $lead->name }}</a>
                                    <span class="block text-[13px] text-ink-600">{{ $lead->phone }}</span>
                                    <span class="block text-[13px] text-ink-600 md:hidden">{{ $lead->programmeName() }}</span>
                                </td>
                                <td class="hidden px-3 py-3 text-ink-700 md:table-cell">{{ $lead->programmeName() }}</td>
                                <td class="hidden px-3 py-3 text-ink-700 sm:table-cell">{{ $lead->affiliate?->user?->name }}</td>
                                <td class="hidden px-3 py-3 whitespace-nowrap text-ink-700 sm:table-cell">{{ $lead->created_at->translatedFormat('j M Y') }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[12.5px] font-semibold whitespace-nowrap {{ $badge[$lead->status] ?? '' }}">{{ __('affiliate.leads.statuses.'.$lead->status) }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($leads->hasPages())<div class="border-t border-ink-100 px-5 py-3">{{ $leads->links() }}</div>@endif
        @endif
    </section>
</x-consultancy-dashboard>
