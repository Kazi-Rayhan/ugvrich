@php
    use App\Support\Money;
    use App\Support\Numerals;

    /** @var \App\Models\WorkOrder $order */
    $d = $order->details ?? [];
    $code = $sector['code'];
    $color = $sector['color'];
    $form = 'WO-'.$code.'-01';

    $english = $language === 'en';
    $tr = fn (string $bangla, string $englishText) => $english ? $englishText : $bangla;
    $digits = fn ($value) => Numerals::localize((string) $value, $language);
    $printConfig = $english ? 'work_order_admin' : 'work_orders';
    $sectorLabels = $english ? config("work_order_admin.sectors.{$order->sector}") : $sector;
    $stagesByIndex = $sectorLabels['stages'];
    $deliverables = $english ? config("work_order_print_en.{$order->sector}") : $sector['deliverables'];
    $get = fn (string $key) => data_get($d, $key);

    // A written-in value, or the form's blank line when there is none.
    $fill = function ($value, string $width = 'md', bool $localize = false) use ($digits) {
        $value = is_string($value) ? trim($value) : $value;

        return filled($value)
            ? '<span class="fill">'.e($localize ? $digits($value) : $value).'</span>'
            : '<span class="blank w-'.$width.'"></span>';
    };
    $date = fn ($value) => filled($value)
        ? '<span class="fill">'.e($digits(\Illuminate\Support\Carbon::parse($value)->format('d / m / Y'))).'</span>'
        : '<span class="date-blank">___ / ___ / _____</span>';
    $box = fn (bool $on, string $label) => '<span class="opt"><i class="box'.($on ? ' on' : '').'"></i>'.e($label).'</span>';
    $money = fn ($value, bool $showZero = false) => filled($value) && ($showZero || Money::toMinor($value) !== 0)
        ? '<span class="fill">'.e($digits(trim(str_replace(Money::SYMBOL, '', Money::format($value))))).'</span>'
        : '<span class="blank w-sm"></span>';
    $num = fn (int $i) => $digits(sprintf('%02d', $i));

    $services = collect($sectorLabels['services'])->only((array) $get('services'));
    $attachments = collect($sectorLabels['attachments'])->only((array) $get('attachments'));
    $info = (array) $get('info');
    $isCourse = filled($get('course_service_id'));
    $studentName = $get('admission.student_name');
    $partyName = $isCourse ? $studentName : $get('client.name');
    $partyContact = $isCourse ? $get('admission.student_id') : $get('client.contact');
    $partyPhoneEmail = $isCourse
        ? collect([$get('admission.phone'), $get('admission.email')])->filter(fn ($value) => filled($value))->implode(' / ')
        : $get('client.phone_email');
    $partyAddress = $isCourse ? null : $get('client.address');
    $partySignatory = $isCourse && filled($studentName) ? $studentName : $get('client_signatory');
    $studentNameLabel = $tr('শিক্ষার্থীর নাম', 'Student name');
    if ($isCourse && filled($get('start_date')) && filled($get('end_date'))) {
        unset($info['start_end']);
    }
    $infoRows = collect($sector['info'])->filter(fn ($row) => collect($row[1])->contains(
        fn ($part) => match ($part[0]) {
            'field' => filled($info[$part[1]] ?? null),
            'check' => (bool) ($info[$part[1]] ?? false),
            default => false,
        },
    ));
    $interimMilestone = $get('interim_milestone');
    $stages = collect($stagesByIndex)->filter(fn ($stage, $i) => filled($get("stage_dates.{$i}"))
        || (filled($interimMilestone) && (string) $interimMilestone === (string) $i));
    $milestones = collect($get('milestones'));
    $interimTitle = is_numeric($interimMilestone)
        ? ($stagesByIndex[$interimMilestone][0] ?? null)
        : (filled($interimMilestone) ? ($milestones->firstWhere('id', $interimMilestone)['title'] ?? null) : null);
    $fees = collect(config($printConfig.'.fee_lines'))->filter(fn ($label, $i) => collect(
        $get("fees.{$i}"),
    )->contains(fn ($value) => filled($value)));
    $installments = collect(config($printConfig.'.payment_steps'))->filter(fn ($step, $i) => (
        filled($get("installments.{$i}.percent")) || filled($get("installments.{$i}.amount"))
    ));
    $taxAmount = $packageBreakdown['tax'] ?? $get('tax_amount');
    $hasTax = Money::toMinor($taxAmount) !== 0;
    $discount = $packageBreakdown['discount'] ?? null;
    $grand = $get('grand_total');
    $words = $get('amount_words') ?: $get('amount_words_auto');
    if ($english && filled($grand) && Money::toMinor($grand) > 0 && blank($get('amount_words'))) {
        $formatter = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
        $minor = Money::toMinor($grand);
        $words = ucfirst($formatter->format(intdiv($minor, 100))).' taka';
        if ($minor % 100 !== 0) {
            $words .= ' and '.$formatter->format($minor % 100).' poisha';
        }
    }
@endphp
<!DOCTYPE html>
<html lang="{{ $language }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    {{-- The browser names the saved PDF after the title. --}}
    <title>{{ str_replace('/', '-', $order->number) }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700&family=Noto+Serif:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --c: {{ $color }};
            --tint: color-mix(in srgb, var(--c) 8%, #ffffff);
            --tint-2: color-mix(in srgb, var(--c) 4%, #ffffff);
            --ink: #1b2a3a;
            --navy: #1f3a5f;
            --muted: #6b7785;
            --line: #dfe5ea;
        }
        * { box-sizing: border-box; }
        html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body {
            margin: 0;
            background: #e9edf1;
            color: var(--ink);
            font: 13px/1.62 "Noto Serif", "Noto Sans Bengali", serif;
        }

        /* --- screen toolbar ---------------------------------------------- */
        .toolbar { position: sticky; top: 0; z-index: 5; display: flex; justify-content: center; gap: 8px; flex-wrap: wrap; padding: 10px; background: rgba(233,237,241,.92); backdrop-filter: blur(6px); }
        .toolbar a, .toolbar button { font: 600 13px "Noto Sans Bengali", sans-serif; border-radius: 9px; padding: 9px 16px; cursor: pointer; text-decoration: none; border: 1px solid #c9d2da; background: #fff; color: var(--ink); }
        .toolbar .primary { background: var(--c); border-color: var(--c); color: #fff; }

        /* --- the A4 sheet ------------------------------------------------- */
        .sheet {
            width: min(100%, 210mm); margin: 14px auto; background: #fff;
            padding: 10mm 12mm;
            box-shadow: 0 10px 30px -18px rgba(15,23,42,.45);
        }

        .head { display: flex; justify-content: space-between; align-items: flex-start; }
        .brand { display: flex; gap: 12px; align-items: center; }
        .brand img { width: 68px; height: auto; }
        .brand .t1 { font-weight: 700; font-size: 15px; color: var(--navy); line-height: 1.25; }
        .brand .t2 { color: #2f7d4f; font-family: "Noto Sans Bengali", sans-serif; font-size: 13px; line-height: 1.5; }
        .brand .t3 { color: var(--muted); font-family: "Noto Sans Bengali", sans-serif; font-size: 12.5px; }
        .form-id { text-align: right; font-family: "Noto Sans Bengali", sans-serif; font-size: 13px; line-height: 1.9; }
        .form-id .k { color: var(--c); }
        .form-id .s { color: var(--navy); font-weight: 600; }
        .form-id .s b, .form-id .f b { font-family: "Noto Serif", serif; }
        .form-id .f { color: var(--muted); }
        .form-id .f b { color: var(--muted); }
        .rule { height: 3px; background: var(--c); margin: 14px 0 12px; }

        .crumb { color: var(--c); font-size: 12.5px; font-family: "Noto Sans Bengali", sans-serif; }
        .crumb b { font-family: "Noto Serif", serif; }
        h1 { margin: 8px 0 2px; font-size: 16.5px; font-weight: 600; color: var(--navy); font-family: "Noto Sans Bengali", sans-serif; }
        h1 b { font-family: "Noto Serif", serif; font-size: 17.5px; }
        .sub { color: var(--muted); font-size: 12.5px; margin-bottom: 8px; font-family: "Noto Sans Bengali", sans-serif; }

        .sec { margin: 12px 0 6px; color: var(--c); font-family: "Noto Sans Bengali", sans-serif; font-size: 13px; }
        .sec .n { margin-right: 6px; }
        .lead { font-weight: 600; margin: 6px 0 2px; font-family: "Noto Sans Bengali", sans-serif; font-size: 13px; }
        .note { color: var(--muted); font-size: 12.5px; margin: 4px 0 6px; font-family: "Noto Sans Bengali", sans-serif; }

        table { width: 100%; border-collapse: collapse; font-family: "Noto Serif", "Noto Sans Bengali", serif; }
        td, th { padding: 4px 8px; vertical-align: top; text-align: left; font-weight: 400; }
        .grid td { border-bottom: 1px solid var(--line); }
        .grid tr:nth-child(odd) td { background: var(--tint-2); }
        .head-row td, .head-row th { background: var(--tint) !important; color: var(--ink); }
        .meta td { border-bottom: 1px solid #fff; }
        .meta .lbl { background: var(--tint); color: var(--muted); width: 22%; }
        .meta .val { background: var(--tint-2); }
        .meta .num { font-weight: 700; color: var(--navy); }
        .parties td { width: 50%; padding: 4px 10px; background: var(--tint-2); }
        .parties .head-row td { padding: 7px 10px; }
        .lbl-col { width: 26%; background: var(--tint) !important; }
        .r { text-align: right; }
        .total-row td { background: var(--tint) !important; font-weight: 600; }

        .fill { display: inline-block; min-width: 40px; border-bottom: 1px solid #7a8794; padding: 0 3px; line-height: 1.35; font-weight: 500; color: #0f2133; }
        .blank { display: inline-block; border-bottom: 1px solid #333; height: 1em; vertical-align: -2px; }
        .w-xs { width: 40px; } .w-sm { width: 70px; } .w-md { width: 95px; } .w-lg { width: 120px; } .w-xl { width: 160px; } .w-xxl { width: 330px; }
        .date-blank { letter-spacing: .5px; }

        .opt { display: inline-flex; align-items: center; gap: 6px; margin-right: 14px; }
        .box { display: inline-block; width: 11px; height: 11px; border: 1px solid #333; position: relative; flex: none; }
        .box.on::after { content: ""; position: absolute; left: 3px; top: 0; width: 3px; height: 7px; border: solid #0f2133; border-width: 0 2px 2px 0; transform: rotate(45deg); }

        .lines { line-height: 1.95em; white-space: pre-line; padding: 0 2px;
            background-image: repeating-linear-gradient(to bottom, transparent 0, transparent calc(1.95em - 1px), #9aa6b1 calc(1.95em - 1px), #9aa6b1 1.95em);
            background-size: 100% 1.95em; }


        .signs td { width: 50%; background: var(--tint-2); padding: 5px 10px; }
        .signs .head-row td { padding: 7px 10px; }
        .signs .signature-image { max-width: 150px; max-height: 42px; vertical-align: middle; }

        .foot { margin-top: 10px; border-top: 1px solid var(--line); padding-top: 8px; text-align: center; color: var(--muted); font-size: 12px; font-family: "Noto Serif", "Noto Sans Bengali", serif; }

        @page { size: A4; margin: 10mm 12mm; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { margin: 0; padding: 0; box-shadow: none; width: auto; }
            .head, .meta, .signs, tr { break-inside: avoid; }
            h1, .sec, .lead { break-after: avoid; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <a href="{{ \App\Filament\Resources\WorkOrders\WorkOrderResource::getUrl('edit', ['record' => $order]) }}">{{ $tr('← সম্পাদনা (Edit)', '← Edit') }}</a>
    <a href="{{ route('sales.work-orders.print', ['workOrder' => $order, 'lang' => $english ? 'bn' : 'en']) }}">{{ $english ? 'বাংলা সংস্করণ' : 'English version' }}</a>
    <button type="button" class="primary" onclick="window.print()">{{ $tr('PDF ডাউনলোড / প্রিন্ট', 'Print / save PDF') }}</button>
</div>

@php
    $text = fn ($value) => '<div class="lines">'.e($value).'</div>';
@endphp

<main class="sheet">
    <div class="head">
        <div class="brand">
            <img src="{{ asset('media/logo-full.png') }}" alt="UGV RICH">
            <div>
                <div class="t1">UGV RICH</div>
                <div class="t2">{{ $tr('গবেষণা / উদ্ভাবন / পরামর্শ', 'Research / Innovation / Consultation') }}</div>
                <div class="t3">{{ config($printConfig.'.provider.university') }}</div>
            </div>
        </div>
        <div class="form-id">
            <div class="k">{{ $tr('গ্রাহক কার্যাদেশ', 'Client Work Order') }}</div>
            <div class="s">{{ $tr('সেবা খাত', 'Service sector') }} <b>{{ $code }}</b></div>
            <div class="f">{{ $tr('ফরম', 'Form') }} &nbsp;|&nbsp; <b>{{ $form }}</b></div>
        </div>
    </div>
    <div class="rule"></div>

    <div class="crumb">{{ $tr('সেবা খাত', 'Service sector') }} &nbsp;/&nbsp; <b>{{ $code }}</b> &nbsp;/&nbsp; {{ $sectorLabels['department'] }}</div>
    <h1>
        {{ $tr('সেবা কার্যাদেশ', 'Service Work Order') }}
        @unless ($english)
            <b>(WORK ORDER)</b>
        @endunless
    </h1>
    <div class="sub">{{ $isCourse && filled($get('course_name')) ? $get('course_name') : ($english ? $sector['name'] : $sector['subtitle']) }}</div>

    <table class="meta">
        <tr>
            <td class="lbl">{{ $tr('কার্যাদেশ নম্বর', 'Work order number') }}</td>
            <td class="val num">{{ $order->number }}</td>
            @if (filled($order->issue_date))
                <td class="lbl">{{ $tr('ইস্যুর তারিখ', 'Issue date') }}</td>
                <td class="val">{!! $date($order->issue_date) !!}</td>
            @else
                <td colspan="2"></td>
            @endif
        </tr>
        @if (filled($get('quotation_number')) || filled($get('revision')))
            <tr>
                @if (filled($get('quotation_number')))
                    <td class="lbl">{{ $tr('প্রস্তাব / মূল্যপ্রস্তাব নম্বর', 'Proposal / quotation number') }}</td>
                    <td class="val">{!! $fill($get('quotation_number'), 'xl') !!}</td>
                @else
                    <td colspan="2"></td>
                @endif
                @if (filled($get('revision')))
                    <td class="lbl">{{ $tr('সংশোধন / সংস্করণ', 'Revision / version') }}</td>
                    <td class="val"><b>{{ $tr('সংস্করণ', 'Version') }}</b> {!! $fill($get('revision'), 'sm') !!}</td>
                @else
                    <td colspan="2"></td>
                @endif
            </tr>
        @endif
    </table>

    <div class="sec"><span class="n">{{ $num(1) }}</span> {{ $tr('চুক্তিবদ্ধ পক্ষসমূহ', 'Contracting parties') }}</div>
    <table class="parties">
        <tr class="head-row">
            <td>{{ $isCourse ? $tr('প্রথম পক্ষ (শিক্ষার্থী)', 'First party (student)') : $tr('গ্রাহক / কার্যাদেশ প্রদানকারী', 'Client / work order issuer') }}</td>
            <td>{{ $isCourse ? $tr('দ্বিতীয় পক্ষ (সেবা প্রদানকারী)', 'Second party (service provider)') : $tr('সেবা প্রদানকারী / বাস্তবায়নকারী পক্ষ', 'Service provider / implementing party') }}</td>
        </tr>
        <tr><td>@if (filled($partyName)){{ $isCourse ? $studentNameLabel : $tr('নাম / প্রতিষ্ঠান', 'Name / organization') }}: {!! $fill($partyName, 'xl') !!}@endif</td><td>{{ config($printConfig.'.provider.name') }}</td></tr>
        <tr><td>@if (filled($partyContact)){{ $isCourse ? $tr('শিক্ষার্থীর আইডি / রোল', 'Student ID / roll number') : $tr('যোগাযোগের ব্যক্তি', 'Contact person') }}: {!! $fill($partyContact, 'xl') !!}@endif</td><td>{{ config($printConfig.'.provider.university') }}</td></tr>
        <tr><td>@if (filled($partyPhoneEmail)){{ $tr('ফোন / ইমেইল', 'Phone / email') }}: {!! $fill($partyPhoneEmail, 'xl') !!}@endif</td><td>{{ $tr('দায়িত্বপ্রাপ্ত বিভাগ', 'Responsible department') }}: {{ $sectorLabels['department'] }}</td></tr>
        @if (filled($partyAddress) || filled($get('coordinator')))
            <tr><td>@if (filled($partyAddress)){{ $tr('ঠিকানা', 'Address') }}: {!! $fill($partyAddress, 'xl') !!}@endif</td><td>@if (filled($get('coordinator'))){{ $tr('যোগাযোগ / সমন্বয়কারী', 'Contact / coordinator') }}: {!! $fill($get('coordinator'), 'lg') !!}@endif</td></tr>
        @endif
    </table>

    @if ($services->isNotEmpty())
        <div class="sec"><span class="n">{{ $num(2) }}</span> {{ $tr('নির্বাচিত পরামর্শসেবা', 'Selected consultancy services') }}</div>
        <table class="grid">
            @foreach ($services->chunk($sector['service_columns']) as $row)
                <tr>
                    @foreach ($row as $label)
                        <td>{!! $box(true, $label) !!}</td>
                    @endforeach
                    @for ($i = $row->count(); $i < $sector['service_columns']; $i++)<td></td>@endfor
                </tr>
            @endforeach
        </table>
        <div class="note" style="border-top:1px solid var(--line);padding-top:4px">{{ $tr('নির্বাচিত সেবার চূড়ান্ত পরিধি, মূল্য ও হস্তান্তরযোগ্য কাজ অনুমোদিত প্রস্তাব ও সংযুক্তি অনুযায়ী নির্ধারিত হবে।', 'The approved proposal and attachments govern the final scope, fees, and deliverables for the selected services.') }}</div>
    @endif

    @if (filled($get('excluded')) || (! $isCourse && (filled($get('summary')) || filled($get('included')))))
        <div class="sec"><span class="n">{{ $num(3) }}</span> {{ $tr('অর্পিত কাজের পরিধি', 'Scope of work') }}</div>
    @endif
    @if (! $isCourse && filled($get('summary')))
        <div class="lead">{{ $tr('কাজ / সমস্যার সারসংক্ষেপ', 'Work / problem summary') }} &nbsp; <span style="font-weight:400;color:var(--ink)">{{ $sectorLabels['summary_hint'] }}</span></div>
        {!! $text($get('summary')) !!}
    @endif
    @if (! $isCourse && filled($get('included')))
        <div class="lead">{{ $tr('অন্তর্ভুক্ত কাজ ও সীমানা', 'Included work and boundaries') }} &nbsp; <span style="font-weight:400">{{ $tr('সাইট, কাজ, যন্ত্রপাতি, ব্যক্তি এবং সম্মত কার্যক্রম উল্লেখ করুন।', 'Specify the site, work, equipment, personnel, and agreed activities.') }}</span></div>
        {!! $text($get('included')) !!}
    @endif
    @if (filled($get('excluded')))
        <div class="lead">{{ $tr('বহির্ভূত কাজ / নির্ভরশীলতা', 'Exclusions / dependencies') }} &nbsp; <span style="font-weight:400">{{ $tr('অন্তর্ভুক্ত নয় এমন কাজ ও গ্রাহক-সরবরাহকৃত উপকরণ/অনুমোদন লিখুন।', 'List excluded work and any materials or approvals the client must provide.') }}</span></div>
        {!! $text($get('excluded')) !!}
    @endif

    @if ($infoRows->isNotEmpty())
        <div class="sec" style="margin-top:4px"><span class="n">{{ $num(4) }}</span> {{ $tr('সেবাভিত্তিক প্রয়োজনীয় তথ্য', 'Service requirements') }}</div>
        <table class="grid">
            @foreach ($infoRows as $index => [$group, $parts])
                <tr>
                    <td class="lbl-col">{{ $english ? $sectorLabels['info_groups'][$index] : $group }}</td>
                    <td>
                        @foreach ($parts as $part)
                            @if ($part[0] === 'text' && ! $english)
                                {{ $part[1] }}
                            @elseif ($part[0] === 'field' && filled($info[$part[1]] ?? null))
                                @php
                                    $fieldLabel = $english ? $sectorLabels['info_labels'][$part[1]] : ($part[3] ?? null);
                                @endphp
                                @if (filled($fieldLabel))
                                    {{ $fieldLabel }}:
                                @endif
                                {!! $fill($info[$part[1]], $part[2] ?? 'md') !!}
                            @elseif ($part[0] === 'check' && ! empty($info[$part[1]]))
                                {!! $box(true, $english ? $sectorLabels['info_labels'][$part[1]] : $part[2]) !!}
                            @endif
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </table>
    @endif

    <div class="sec"><span class="n">{{ $num(5) }}</span> {{ $tr('হস্তান্তরযোগ্য কাজ ও গ্রহণযোগ্যতার শর্ত', 'Deliverables and acceptance criteria') }}</div>
    <table class="grid">
        <tr class="head-row"><td style="width:24%">{{ $tr('হস্তান্তরযোগ্য কাজ', 'Deliverable') }}</td><td>{{ $tr('ন্যূনতম চুক্তিভুক্ত আউটপুট', 'Minimum agreed output') }}</td><td style="width:32%">{{ $tr('গ্রাহকের গ্রহণের ভিত্তি', 'Basis for client acceptance') }}</td></tr>
        @foreach ($deliverables as [$what, $output, $basis])
            <tr><td>{{ $what }}</td><td>{{ $output }}</td><td>{{ $basis }}</td></tr>
        @endforeach
    </table>

    @if ($stages->isNotEmpty() || $milestones->isNotEmpty() || filled($get('start_date')) || filled($get('end_date')) || filled($get('mode')))
        <div class="sec"><span class="n">{{ $num(6) }}</span> {{ $tr('কাজের ধাপ ও সময়সূচি', 'Work stages and schedule') }}</div>
    @endif
    @if ($stages->isNotEmpty() || $milestones->isNotEmpty())
        <table class="grid">
            <tr class="head-row"><td style="width:28%">{{ $tr('কাজের ধাপ', 'Work stage') }}</td><td>{{ $tr('যাচাই / সিদ্ধান্তের বিষয়', 'Review / decision') }}</td><td style="width:24%">{{ $tr('লক্ষ্য তারিখ', 'Target date') }}</td></tr>
            @foreach ($stages as $i => [$stage, $check])
                <tr><td>{{ $stage }}</td><td>{{ $check }}</td><td class="r">@if (filled($get("stage_dates.{$i}"))){!! $date($get("stage_dates.{$i}")) !!}@endif</td></tr>
            @endforeach
            @foreach ($milestones as $milestone)
                <tr><td colspan="2">{{ $milestone['title'] }}</td><td class="r">{!! $date($milestone['date']) !!}</td></tr>
            @endforeach
        </table>
    @endif
    @if (filled($get('start_date')) || filled($get('end_date')) || filled($get('mode')))
        <div style="margin-top:6px">
            @if (filled($get('start_date')))
                {{ $isCourse ? $tr('কোর্স শুরুর তারিখ', 'Course start date') : $tr('কাজ শুরুর তারিখ', 'Start date') }}: {!! $date($get('start_date')) !!} &nbsp;&nbsp;
            @endif
            @if (filled($get('end_date')))
                {{ $isCourse ? $tr('কোর্স শেষের তারিখ', 'Course end date') : $tr('সম্ভাব্য সমাপ্তি', 'Expected completion') }}: {!! $date($get('end_date')) !!} &nbsp;&nbsp;
            @endif
            @if (filled($get('mode')))
                {{ $tr('মাধ্যম', 'Delivery mode') }}:
                {!! $box(true, config($printConfig.'.modes')[$get('mode')] ?? $get('mode')) !!}
            @endif
        </div>
    @endif

    @if ($fees->isNotEmpty() || $hasTax || filled($words))
        <div class="sec" style="margin-top:4px"><span class="n">{{ $num(7) }}</span> {{ $tr('কাজের মূল্য ও পরিশোধ অনুমোদন', 'Fees and payment approval') }}</div>
    @endif
    @if ($fees->isNotEmpty() || $hasTax)
        <table class="grid">
            <tr class="head-row"><td>{{ $tr('ফি / বিলযোগ্য খাত', 'Fee / billable item') }}</td><td style="width:17%;white-space:nowrap">{{ $tr('পরিমাণ / একক', 'Quantity / unit') }}</td><td style="width:14%">{{ $tr('হার (টাকা)', 'Rate (BDT)') }}</td><td style="width:15%">{{ $tr('মোট (টাকা)', 'Total (BDT)') }}</td></tr>
            @foreach ($fees as $i => $label)
                @php
                    $unit = $get("fees.{$i}.unit");
                    if (in_array(mb_strtolower(trim($unit ?? '')), ['package', 'প্যাকেজ'], true)) {
                        $unit = $tr('প্যাকেজ', 'package');
                    }
                    $qty = trim(collect([$get("fees.{$i}.qty"), $unit])->filter(fn ($value) => filled($value))->implode(' '));
                    $packageSubtotal = $i === 0 ? ($packageBreakdown['subtotal'] ?? null) : null;
                @endphp
                <tr>
                    <td>{{ $label }}</td>
                    <td>{!! $fill($qty, 'sm') !!}</td>
                    <td>{!! $money($packageSubtotal ?? $get("fees.{$i}.rate")) !!}</td>
                    <td>{!! $money($packageSubtotal ?? $get("fees.{$i}.total")) !!}</td>
                </tr>
            @endforeach
            <tr><td colspan="3">{{ $tr('উপমোট', 'Subtotal') }}</td><td>{!! $money($packageBreakdown['subtotal'] ?? $get('subtotal')) !!}</td></tr>
            @if (Money::toMinor($discount) > 0)
                <tr><td colspan="3">{{ $tr('ছাড়', 'Discount') }}</td><td>−{!! $money($discount) !!}</td></tr>
            @endif
            @if ($hasTax)
                <tr><td colspan="3">{{ $tr('ভ্যাট / কর / উৎসে কর্তন (প্রযোজ্য ক্ষেত্রে)', 'VAT / tax / withholding (where applicable)') }}{{ $packageBreakdown === null && $get('tax_mode') === 'deduct' ? ' (−)' : '' }}</td><td>{!! $money($taxAmount) !!}</td></tr>
            @endif
            <tr class="total-row"><td colspan="3">{{ $tr('সর্বমোট কার্যাদেশ মূল্য (টাকা)', 'Work order total (BDT)') }}</td><td>{!! $money($grand, showZero: true) !!}</td></tr>
        </table>
    @endif
    @if (filled($words))
        <div style="margin-top:6px">{{ $tr('টাকার পরিমাণ কথায় (BDT)', 'Amount in words (BDT)') }}: {!! $fill($words, 'xxl') !!}</div>
    @endif

    @if ($installments->isNotEmpty())
        <div class="sec"><span class="n">{{ $num(8) }}</span> {{ $tr('কিস্তিতে পরিশোধ', 'Installment payments') }}</div>
        <table class="grid">
            <tr class="head-row"><td style="width:34%">{{ $tr('অর্থপ্রদানের ধাপ', 'Payment stage') }}</td><td style="width:33%">{{ $tr('প্রাপ্য / শতাংশ', 'Amount due / percentage') }}</td><td>{{ $tr('প্রমাণ / অনুমোদন', 'Evidence / approval') }}</td></tr>
            @foreach ($installments as $i => $step)
                <tr>
                    <td>
                        {{ $step['label'] }}
                        @if ($i === 1 && filled($interimTitle))
                            <br><strong>{{ $interimTitle }}</strong>
                        @endif
                    </td>
                    <td><span style="white-space:nowrap">{!! $fill($get("installments.{$i}.percent"), 'xs', true) !!} {{ $tr('% / টাকা', '% / BDT') }} {!! $money($get("installments.{$i}.amount")) !!}</span></td>
                    <td>{{ $step['proof'] }}</td>
                </tr>
            @endforeach
        </table>
    @endif


    @if ($attachments->isNotEmpty() || filled($get('other_attachments')))
        <div class="sec"><span class="n">{{ $num(9) }}</span> {{ $tr('সংযুক্ত ও রেফারেন্স নথি', 'Attachments and reference documents') }}</div>
    @endif
    @if ($attachments->isNotEmpty())
        <table class="grid">
            @foreach ($attachments->chunk(2) as $row)
                <tr>
                    @foreach ($row as $label)
                        <td style="width:50%">{!! $box(true, $label) !!}</td>
                    @endforeach
                </tr>
            @endforeach
        </table>
    @endif
    @if (filled($get('other_attachments')))
        <div style="margin-top:6px">{{ $tr('অন্যান্য সংযুক্তি / পৃষ্ঠাসংখ্যা', 'Other attachments / page count') }}: {!! $fill($get('other_attachments'), 'xxl') !!}</div>
    @endif

    <div class="sec"><span class="n">{{ $num(10) }}</span> {{ $tr('আনুষ্ঠানিক গ্রহণ ও অনুমোদন', 'Formal acceptance and approval') }}</div>
    <div style="margin-bottom:6px">{{ $tr('স্বাক্ষরের মাধ্যমে উভয় পক্ষ এই কার্যাদেশে উল্লিখিত কাজ, হস্তান্তর, সময়সীমা, গ্রহণযোগ্যতার শর্ত ও মূল্য অনুমোদন করছেন; স্বাক্ষরিত চুক্তি ও সংযুক্তি প্রযোজ্য।', 'By signing, both parties approve the work, deliverables, schedule, acceptance criteria, and fees stated in this work order. The signed agreement and attachments apply.') }}</div>
    <table class="signs">
        <tr class="head-row">
            <td>{{ $isCourse ? $tr('প্রথম পক্ষের স্বাক্ষর (শিক্ষার্থী)', 'First-party signature (student)') : $tr('গ্রাহকের পক্ষে / অনুমোদিত স্বাক্ষরকারী', 'For the client / authorized signatory') }}</td>
            <td>
                @if ($isCourse)
                    {{ $tr('দ্বিতীয় পক্ষের স্বাক্ষর (UGV RICH)', 'Second-party signature (UGV RICH)') }}
                @elseif ($english)
                    For UGV RICH / authorized signatory
                @else
                    <b style="font-family:'Noto Serif',serif">UGV RICH</b>-এর পক্ষে / অনুমোদিত স্বাক্ষরকারী
                @endif
            </td>
        </tr>
        <tr>
            <td>{{ $tr('স্বাক্ষর:', 'Signature:') }} <span class="blank w-xxl" style="width:190px"></span></td>
            <td>
                {{ $tr('স্বাক্ষর:', 'Signature:') }}
                @if ($signatureImage)
                    <img class="signature-image" src="{{ $signatureImage }}" alt="{{ $tr('অনুমোদিত স্বাক্ষর', 'Authorized signature') }}">
                @else
                    <span class="blank" style="width:190px"></span>
                @endif
            </td>
        </tr>
        @if (filled($partySignatory) || filled($signatureTitle))
            <tr><td>@if (filled($partySignatory)){{ $isCourse ? $studentNameLabel : $tr('নাম / পদবি', 'Name / designation') }}: {!! $fill($partySignatory, 'xl') !!}@endif</td><td>@if (filled($signatureTitle)){{ $tr('নাম / পদবি', 'Name / designation') }}: {!! $fill($signatureTitle, 'xl') !!}@endif</td></tr>
        @endif
        <tr>
            <td>{{ $tr('তারিখ:', 'Date:') }} {!! filled($get('client_sign_date')) ? $date($get('client_sign_date')) : '<span class="blank w-md"></span>' !!} &nbsp; {{ $tr('সিল:', 'Seal:') }} <span class="blank w-md"></span></td>
            <td>{{ $tr('তারিখ:', 'Date:') }} {!! filled($get('rich_sign_date')) ? $date($get('rich_sign_date')) : '<span class="blank w-md"></span>' !!} &nbsp; {{ $tr('সিল:', 'Seal:') }} <span class="blank w-md"></span></td>
        </tr>
    </table>
    @php
        $technicalApproval = match ($get('tech_approval_status')) {
            'yes' => $tr('হ্যাঁ', 'Yes'),
            'no' => $tr('না', 'No'),
            default => $get('tech_approval'),
        };
    @endphp
    @if (filled($technicalApproval) || filled($get('tech_approval_date')))
        <div class="note" style="margin-top:6px">
            {{ $tr('অতিরিক্ত প্রযুক্তিগত যাচাই / প্রকল্প ব্যবস্থাপকের অনুমোদন (প্রযোজ্য হলে)', 'Additional technical review / project manager approval (if applicable)') }}: {!! $fill($technicalApproval, 'xl') !!}
            &nbsp; {{ $tr('তারিখ:', 'Date:') }} {!! filled($get('tech_approval_date')) ? $date($get('tech_approval_date')) : '<span class="blank w-md"></span>' !!}
        </div>
    @endif
    <footer class="foot">UGV RICH &nbsp;•&nbsp; rich.ugv.edu.bd &nbsp;|&nbsp; {{ $tr('নিয়ন্ত্রিত কার্যাদেশ নমুনা', 'Controlled work order form') }} &nbsp;|&nbsp; {{ $code }}</footer>
</main>

@if (request()->boolean('download'))
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
@endif
</body>
</html>
