@php
    $contacts = [
        ['Research Office', 'General enquiries, membership and programmes', 'research@rich.ugv.edu.bd'],
        ['Grants Desk', 'Funding calls, applications and reporting', 'grants@rich.ugv.edu.bd'],
        ['Ethics Committee Secretariat', 'Ethics submissions and approvals', 'ethics@rich.ugv.edu.bd'],
    ];
    $visit = [
        ['map-pin', 'Campus', 'University of Global Village', 'Barishal, Bangladesh'],
        ['clock', 'Office hours', 'Sunday to Thursday', '9:00 AM to 5:00 PM'],
        ['phone', 'Telephone', 'Switchboard to be announced', 'Ask for the Research Office'],
    ];
    $questions = [
        'Do I need to be a UGV staff member to apply for funding?' => 'No. Calls are open to researchers affiliated with a recognised university or research institute in Bangladesh. Some calls require a named partner organisation, and the eligibility section of each call states this.',
        'How long does an ethics review take?' => 'Review times depend on the study and the completeness of the submission. Contact the Ethics Committee Secretariat for the current timetable.',
        'Can I submit a manuscript that is already published elsewhere?' => 'Ask the Research Office about adding a published work to the library. Include the original publication link and check the publisher’s sharing terms.',
        'Are the fees and award amounts on this site final?' => 'The fees and awards are examples for this design review. Consult the Research Office for confirmed amounts.',
    ];
@endphp

<x-layouts.app title="Support" description="Contact the UGV RICH Research Office for help with applications, ethics, partnerships and membership.">
    <div class="rw-page rw-library rw-support" lang="en">
        <nav class="rw-library-breadcrumb" aria-label="Breadcrumb">
            <div class="rw-wrap">
                <a href="{{ route('research') }}">Research Wing</a>
                <span aria-hidden="true">›</span>
                <span aria-current="page">Support</span>
            </div>
        </nav>

        <section class="rw-library-hero">
            <div class="rw-wrap">
                <p class="rw-kicker">Support</p>
                <h1>Talk to the Research Office</h1>
                <p class="rw-lead">The office is the first point of contact for applications, ethics, partnerships and membership. We answer email within two working days.</p>
                <div class="rw-actions">
                    <a class="rw-button rw-primary" href="mailto:{{ $contacts[0][2] }}"><x-ui-icon name="mail" class="rw-support-mail-icon" /> Email the Research Office</a>
                </div>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Direct lines</p>
                    <h2>Who to contact</h2>
                </div>
                <div class="rw-discipline-grid">
                    @foreach ($contacts as [$title, $description, $email])
                        <article class="rw-card rw-support-contact">
                            <h3>{{ $title }}</h3>
                            <p>{{ $description }}</p>
                            <a class="rw-text-link" href="mailto:{{ $email }}">{{ $email }}</a>
                        </article>
                    @endforeach
                </div>
                <p class="rw-support-placeholder">Email addresses are placeholders for this demo.</p>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Visit</p>
                    <h2>Where to find us</h2>
                </div>
                <div class="rw-discipline-grid">
                    @foreach ($visit as [$icon, $title, $firstLine, $secondLine])
                        <article class="rw-card rw-support-visit">
                            <x-ui-icon :name="$icon" class="rw-support-visit-icon" />
                            <h3>{{ $title }}</h3>
                            <p>{{ $firstLine }}<br>{{ $secondLine }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Questions</p>
                    <h2>Before you write to us</h2>
                </div>
                <div class="rw-support-faq">
                    @foreach ($questions as $question => $answer)
                        <details name="research-office-faq" @if ($loop->first) open @endif>
                            <summary>{{ $question }}<x-ui-icon name="chevron-down" class="rw-support-chevron" /></summary>
                            <p>{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
                <p class="rw-support-form-links">Looking for a form instead? <a href="{{ route('research.membership') }}">Apply to join RICH</a>, <a href="{{ route('research.support.request') }}">request research support</a> or <a href="{{ route('contact') }}#message-form">verify a certificate</a>.</p>
            </div>
        </section>
    </div>
</x-layouts.app>
