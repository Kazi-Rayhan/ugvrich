<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Agreement signature sheet · {{ $idea->reference }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 1rem; background: #f3f6fa; color: #14233b; font: 1rem/1.55 system-ui, sans-serif; }
        main, .agreement-controls { max-width: 46rem; margin: 0 auto 1rem; padding: clamp(1rem, 4vw, 2.25rem); border: 1px solid #dce4ef; border-radius: 12px; background: white; }
        h1, h2, p { margin: 0 0 .65rem; }
        h1 { font-size: 1.75rem; }
        h2 { font-size: 1.125rem; }
        .agreement-toolbar, .agreement-signatures { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1rem; }
        .agreement-signatures { margin-top: 3.5rem; }
        .agreement-signatures div { flex: 1 1 14rem; padding-top: .5rem; border-top: 1px solid currentColor; }
        dt { font-weight: 700; }
        dd { margin: 0 0 .65rem; overflow-wrap: anywhere; }
        button { padding: .55rem .9rem; border: 1px solid #284aba; border-radius: 6px; background: #284aba; color: white; font: inherit; cursor: pointer; }
        a { color: #284aba; }
        label { display: flex; align-items: baseline; gap: .5rem; margin-bottom: .75rem; }
        @page { size: A4; margin: 18mm; }
        @media print {
            body { padding: 0; background: white; }
            main { max-width: none; margin: 0; padding: 0; border: 0; }
            .agreement-controls { display: none; }
            .agreement-signatures { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="agreement-controls agreement-toolbar">
        <a href="{{ $boardUrl }}">Back to Idea Board</a>
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>
    <main>
        <p>UGV RICH · Innovation Wing</p>
        <h1>Agreement signature sheet</h1>
        <dl>
            <dt>Idea reference</dt><dd>{{ $idea->reference }}</dd>
            <dt>Project</dt><dd>{{ $idea->title }}</dd>
            <dt>Innovator representative</dt><dd>{{ $idea->name }}</dd>
            @if (filled($idea->details['team_name'] ?? null))
                <dt>Team</dt><dd>{{ $idea->details['team_name'] }}</dd>
            @endif
        </dl>
        <p>Attach the agreed project terms to this signature sheet before signing.</p>
        <div class="agreement-signatures">
            <div>Innovator representative signature<br>Date: __________________</div>
            <div>UGV RICH representative signature<br>Date: __________________</div>
        </div>
    </main>
    <section class="agreement-controls">
        <h2>Agreement status</h2>
        @if ($idea->hasTimelineAccess())
            <p>✓ Agreement recorded as signed</p>
        @elseif (auth()->user()->can('update', $idea))
            <form method="POST" action="{{ route('admin.ideas.agreement.signed', $idea) }}">
                @csrf
                <label><input type="checkbox" name="signed" value="1" required> The agreement has been signed.</label>
                @error('signed')<p role="alert">{{ $message }}</p>@enderror
                <button type="submit">Record signed agreement</button>
            </form>
        @else
            <p>Awaiting signature</p>
        @endif
    </section>
</body>
</html>
