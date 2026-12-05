@props(['heading' => 'h2'])

@php
    $paths = [
        'faculty' => ['UGV Faculty', 'Lead funded research, publish through the library and supervise students.'],
        'student' => ['UGV Student', 'Training, mentoring and a route into a supervised research team.'],
        'external' => ['External Researcher', 'Work with our teams, data and field sites on a defined project.'],
        'expert' => ['Expert / Consultant', 'Advise a project on methods, sector practice or technical review.'],
        'partner' => ['Partner Organization', 'Commission applied research, co-fund a programme or share facilities.'],
    ];
@endphp

<div class="rw-heading-action rw-path-heading">
    <div>
        <p class="rw-kicker">Find your path</p>
        <{{ $heading }} id="rw-registration-path-heading">Start where you are</{{ $heading }}>
        <p class="rw-intro">Five routes into the Research Wing. Each one tells you what you can do and what the office needs from you.</p>
    </div>
    <span class="rw-sample">Sample routes</span>
</div>
<div class="rw-discipline-grid">
    @foreach ($paths as $path => [$title, $description])
        <a class="rw-card rw-path"
           href="{{ $path === 'expert' ? route('consultancy.registration.register') : route('researcher.register.account', ['category' => $path]) }}"
           aria-label="Get started as {{ $title }}">
            <h3>{{ $title }}</h3>
            <p>{{ $description }}</p>
            <span class="rw-text-link">Get started <span aria-hidden="true">→</span></span>
        </a>
    @endforeach
</div>
