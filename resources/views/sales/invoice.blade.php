@php
    use App\Models\Order;
    use App\Support\Money;
    use App\Support\Sales\Totals;

    $site = app(\App\Support\Site::class);
    $invoiceNumber = 'INV-'.str($order->number)->after('ORD-');
    $client = $order->client;
    $conditions = \App\Filament\Support\SalesConditions::grouped($order->conditions);
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Invoice {{ $invoiceNumber }}</title>
    <style>
        :root { color-scheme: light; --ink: #1c2923; --muted: #4c5e54; --green: #104832; --olive: #55692f; --sage: #6e8b78; --rule: #ccd7ce; --wash: #f2f6f2; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9ede9; color: var(--ink); font: 14px/1.45 "Segoe UI", Arial, sans-serif; }
        .toolbar, main, .policy-sheet { max-width: 210mm; margin-inline: auto; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; padding: 16px; gap: 12px; }
        .toolbar a { color: var(--green); font-weight: 600; }
        button { padding: 8px 14px; color: white; background: var(--green); border: 0; border-radius: 4px; font: inherit; cursor: pointer; }
        main, .policy-sheet { position: relative; background: white; padding: 17mm 15mm 18mm; margin-bottom: 24px; box-shadow: 0 12px 34px #1c29231c; }
        .corner { position: absolute; width: 42mm; height: 40mm; pointer-events: none; }
        .corner-top { inset: 0 auto auto 0; }
        .corner-bottom { inset: auto 0 0 auto; transform: rotate(180deg) scale(.7); transform-origin: center; right: -6.3mm; bottom: -6mm; }
        .corner i { position: absolute; inset: 0; }
        .corner .olive { background: var(--olive); clip-path: polygon(0 0, 57% 0, 57% 82%); }
        .corner .green { background: var(--green); clip-path: polygon(0 0, 65% 48%, 0 95%); }
        .corner .sage { background: var(--sage); clip-path: polygon(71% 23%, 84% 15%, 84% 31%); }
        header { text-align: center; margin: 0 22mm 9mm; overflow-wrap: anywhere; }
        .issuer-logo { display: block; width: 52px; height: auto; margin: 0 auto 8px; }
        .issuer strong { display: block; color: var(--green); font-size: 19px; line-height: 1.25; }
        .muted { color: var(--muted); }
        h1 { color: var(--green); font-size: 35px; line-height: 1; letter-spacing: .06em; margin: 0 0 10px; text-transform: uppercase; }
        h2 { font-size: 15px; color: var(--green); margin: 0 0 8px; }
        .parties { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: end; gap: 24px; margin-bottom: 22px; overflow-wrap: anywhere; }
        .label { font-size: 11px; text-transform: uppercase; letter-spacing: .1em; color: var(--muted); font-weight: 700; }
        .client-name { display: block; color: var(--green); font-size: 18px; margin: 3px 0; }
        dl, dd { margin: 0; }
        .meta div { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 3fr); gap: 8px; margin-top: 3px; }
        .meta dt { color: var(--muted); }
        .meta dd { font-weight: 600; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px; border: 1px solid var(--rule); text-align: left; vertical-align: top; overflow-wrap: anywhere; }
        th { background: var(--green); color: white; border-color: var(--green); font-size: 11px; letter-spacing: .03em; text-transform: uppercase; }
        tbody tr:nth-child(even) { background: var(--wash); }
        td small { display: block; white-space: pre-line; }
        .line-number { width: 1%; text-align: center; }
        .amount { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .totals { max-width: 78mm; margin: 12px 0 0 auto; }
        .totals div { display: flex; justify-content: space-between; gap: 12px; padding: 5px 10px; }
        .totals .invoice-total { background: var(--wash); border-block: 1px solid var(--rule); }
        .totals .balance { background: var(--green); color: white; font-size: 16px; font-weight: 700; margin-top: 3px; }
        .section { margin-top: 20px; }
        .terms { white-space: pre-line; overflow-wrap: anywhere; margin: 0; }
        .policy-sheet .policy-title { color: var(--green); font-size: 26px; margin-bottom: 4px; }
        .policy-sheet dt { font-weight: 700; break-after: avoid; }
        .policy-sheet dd { margin-bottom: 10px; }
        footer { margin-top: 24px; border-top: 1px solid var(--rule); padding: 8px 24mm 0 0; color: var(--muted); font-size: 12px; overflow-wrap: anywhere; }
        footer strong { display: block; color: var(--green); }
        @media screen and (max-width: 600px) {
            main, .policy-sheet { padding: 24px 16px 46px; }
            header { margin: 0 0 24px 54px; }
            .corner { width: 26mm; height: 23mm; }
            .corner-bottom { right: -3.9mm; bottom: -3.45mm; }
            .parties { grid-template-columns: minmax(0, 1fr); gap: 16px; }
            .table-scroll { overflow-x: auto; }
            table { min-width: 480px; }
        }
        @page { size: A4; margin: 9mm 6mm; }
        @media print {
            * { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            body { background: white; font-size: 10pt; }
            .toolbar { display: none; }
            main, .policy-sheet { padding: 10mm 9mm 12mm; margin: 0; max-width: none; box-shadow: none; }
            .policy-sheet { break-before: page; }
            thead { display: table-header-group; }
            tr, header, .parties, .totals, footer { break-inside: avoid; }
            h2 { break-after: avoid; }
        }
    </style>
</head>
<body>
<nav class="toolbar" aria-label="Invoice actions">
    <a href="{{ $backUrl ?? \App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $order]) }}">Back to order</a>
    <button type="button" onclick="window.print()">Print / Save as PDF</button>
</nav>
<main>
    <div class="corner corner-top" aria-hidden="true"><i class="olive"></i><i class="green"></i><i class="sage"></i></div>
    <header>
        <div class="issuer">
            <img class="issuer-logo" src="{{ asset('media/logo-mark.png') }}" alt="UGV RICH logo" width="256" height="249">
            <div>
                <strong>{{ config('work_order_admin.provider.name') }}</strong>
                <div>{{ config('work_order_admin.provider.university') }}</div>
            </div>
        </div>
    </header>

    <div class="parties">
        <section aria-label="Bill to">
            <div class="label">Bill to</div>
            <strong class="client-name">{{ $client->display_name }}</strong>
            @foreach (array_filter([$client->address, $client->email, $client->phone]) as $contact)
                <div>{{ $contact }}</div>
            @endforeach
        </section>
        <section aria-labelledby="invoice-title">
            <h1 id="invoice-title">Invoice</h1>
            <dl class="meta">
                <div><dt>Invoice number</dt><dd>{{ $invoiceNumber }}</dd></div>
                <div><dt>Invoice date</dt><dd>{{ $order->order_date->format('j M Y') }}</dd></div>
                <div><dt>Order</dt><dd>{{ $order->number }}</dd></div>
                @if ($order->workOrder)
                    <div><dt>Work order</dt><dd>{{ $order->workOrder->number }}</dd></div>
                @endif
                <div><dt>Payment status</dt><dd>{{ $order->status === 'cancelled' ? 'Cancelled' : Order::PAYMENT_STATUSES[$order->payment_status] }}</dd></div>
            </dl>
        </section>
    </div>

    <section aria-labelledby="charges">
        <h2 id="charges">Charges <span class="muted">(BDT)</span></h2>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr><th scope="col" class="line-number">No.</th><th scope="col">Description</th><th scope="col" class="amount">Qty</th><th scope="col" class="amount">Unit price</th><th scope="col" class="amount">Discount</th><th scope="col" class="amount">Amount</th></tr>
                </thead>
                <tbody>
                    @forelse ($order->items as $item)
                        <tr>
                            <td class="line-number">{{ $loop->iteration }}</td>
                            <td><strong>{{ $item->service_name }}</strong>
                                @if (filled($item->description))<small class="muted">{{ $item->description }}</small>@endif
                            </td>
                            <td class="amount">{{ rtrim(rtrim((string) $item->quantity, '0'), '.') }}</td>
                            <td class="amount">{{ Money::format($item->unit_price) }}</td>
                            <td class="amount">{{ Money::format(Totals::line($item->quantity, $item->unit_price, $item->discount)['discount'], true) }}</td>
                            <td class="amount">{{ Money::format($item->line_total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No charges recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <dl class="totals">
            <div><dt>Subtotal</dt><dd class="amount">{{ Money::format($order->subtotal) }}</dd></div>
            @if (Money::toMinor($order->discount_total) > 0)
                <div><dt>Discounts and deductions</dt><dd class="amount">−{{ Money::format($order->discount_total) }}</dd></div>
            @endif
            @if (Money::toMinor($order->tax_amount) > 0)
                <div><dt>Tax / VAT</dt><dd class="amount">{{ Money::format($order->tax_amount) }}</dd></div>
            @endif
            <div class="invoice-total"><dt><strong>Invoice total</strong></dt><dd class="amount"><strong>{{ Money::format($order->total) }}</strong></dd></div>
            <div><dt>Payments received</dt><dd class="amount">{{ Money::format($order->amount_paid) }}</dd></div>
            <div class="balance"><dt>Balance due</dt><dd class="amount">{{ Money::format($order->amount_outstanding) }}</dd></div>
        </dl>
    </section>

    @if ($order->payments->isNotEmpty())
        <section class="section" aria-labelledby="payments">
            <h2 id="payments">Confirmed payments</h2>
            <div class="table-scroll">
                <table>
                    <thead><tr><th scope="col">Date</th><th scope="col">Receipt</th><th scope="col">Receiving account</th><th scope="col">Transaction reference</th><th scope="col" class="amount">Amount</th></tr></thead>
                    <tbody>
                        @foreach ($order->payments as $payment)
                            <tr>
                                <td>{{ $payment->paid_on->format('j M Y') }}</td>
                                <td>{{ $payment->reference }}</td>
                                <td>{{ $payment->receiving_account_label }}</td>
                                <td>{{ $payment->transaction_id ?: '—' }}</td>
                                <td class="amount">{{ Money::format($payment->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <footer>
        <strong>UGV RICH Office</strong>
        @foreach (array_filter([$site->get('contact_address'), $site->get('contact_email'), $site->get('contact_phone')]) as $contact)
            <div>{{ $contact }}</div>
        @endforeach
    </footer>
    <div class="corner corner-bottom" aria-hidden="true"><i class="olive"></i><i class="green"></i><i class="sage"></i></div>
</main>
    <section class="policy-sheet" aria-labelledby="policy-title">
        <h2 id="policy-title" class="policy-title">Policies &amp; terms</h2>
        <div class="muted">{{ $invoiceNumber }}</div>

        <section class="section" aria-labelledby="billing-guidelines">
            <h3 id="billing-guidelines">Billing guidelines</h3>
            <dl>
                <dt>Invoice reference</dt>
                <dd>Include the invoice number when making a payment or contacting the UGV RICH Office about this invoice.</dd>

                <dt>Payment arrangements</dt>
                <dd>Follow the payment schedule and instructions agreed for your order. If you need payment details, contact the UGV RICH Office.</dd>

                <dt>Payment confirmation</dt>
                <dd>Keep your payment receipt or transaction reference. Share it with the UGV RICH Office if you need help matching a payment to this invoice.</dd>

                <dt>Billing questions and corrections</dt>
                <dd>Contact the UGV RICH Office with the invoice number and the charge, payment, or billing detail you want reviewed.</dd>

                <dt>Changes to services</dt>
                <dd>Refer to your approved work order or agreement for the service scope. Discuss any requested changes, cancellations, or refunds with the UGV RICH Office.</dd>
            </dl>
        </section>

        @if (filled($order->payment_terms))
            <section class="section">
                <h3>Payment terms</h3>
                <p class="terms">{{ $order->payment_terms }}</p>
            </section>
        @endif

        @foreach ($conditions as $heading => $rows)
            <section class="section">
                <h3>{{ $heading }}</h3>
                <dl>
                    @foreach ($rows as $row)
                        <dt>{{ $row['label'] }}</dt>
                        <dd class="terms">{{ $row['details'] }}</dd>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </section>
</body>
</html>
