@php
    $contacts = [
        ['Research Office', 'General enquiries, membership and programmes', 'research@rich.ugv.edu.bd'],
        ['Grants Desk', 'Funding calls, applications and reporting', 'grants@rich.ugv.edu.bd'],
        ['Ethics Committee Secretariat', 'Ethics submissions and approvals', 'ethics@rich.ugv.edu.bd'],
    ];
    $questions = [
        'Do I need to be a UGV staff member to apply for funding?' => 'No. Calls are open to researchers affiliated with a recognised university or research institute in Bangladesh. Some calls require a named partner organisation, and the eligibility section of each call states this.',
        'How long does an ethics review take?' => 'Review times depend on the study and the completeness of the submission. Contact the Ethics Committee Secretariat for the current timetable.',
        'Can I submit a manuscript that is already published elsewhere?' => 'Ask the Research Office about adding a published work to the library. Include the original publication link and check the publisher’s sharing terms.',
        'Are the fees and award amounts on this site final?' => 'The fees and awards are examples for this design review. Consult the Research Office for confirmed amounts.',
    ];
@endphp

<x-layouts.app title="Support & Contact" description="Contact the UGV RICH Research Office for help with applications, ethics, partnerships and membership.">
    <div class="rw-page rw-library rw-support" lang="en">
        <nav class="rw-library-breadcrumb" aria-label="Breadcrumb">
            <div class="rw-wrap">
                <a href="{{ route('research') }}">Research Wing</a>
                <span aria-hidden="true">›</span>
                <span aria-current="page">Support &amp; Contact</span>
            </div>
        </nav>

        <section class="rw-hero rw-inner-banner" aria-labelledby="rw-support-title">
            <img class="rw-hero-image" src="{{ asset('images/heroes/contact.jpg') }}" alt="" width="2000" height="900" fetchpriority="high">
            <div class="rw-wrap">
                <p class="rw-hero-kicker">Support &amp; Contact</p>
                <h1 id="rw-support-title">Talk to the Research Office</h1>
                <p class="rw-lead">Get help with research applications, ethics, partnerships and membership.</p>
                <div class="rw-actions">
                    <a class="rw-button rw-primary" href="#message-form"><x-ui-icon name="mail" class="rw-support-mail-icon" /> Send a message</a>
                    <a class="rw-button" href="{{ route('research.support.request') }}">Request research support <x-ui-icon name="arrow-right" class="rw-support-mail-icon" /></a>
                </div>
            </div>
        </section>

        <section class="rw-section" id="message-form" aria-labelledby="rw-support-message-title">
            <div class="rw-wrap rw-support-message-grid">
                <form class="rw-card rw-support-message" action="{{ route('contact.store') }}" method="POST">
                    @csrf
                    <div hidden>
                        <label for="support-website">Website</label>
                        <input id="support-website" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <h2 id="rw-support-message-title">Send us a message</h2>
                    @if (session('contact_sent'))
                        <p class="rw-support-status" role="status">Your message has been received.</p>
                    @endif
                    @if ($errors->any())
                        <ul class="rw-support-errors" role="alert">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="rw-support-fields">
                        <x-form.field name="name" label="Full name" required autocomplete="name" maxlength="150" />
                        <x-form.field name="email" label="Email" type="email" required autocomplete="email" maxlength="180" />
                        <div class="rw-support-full-field">
                            <x-form.field name="subject" label="Subject (optional)" maxlength="180" />
                        </div>
                        <div class="rw-support-full-field">
                            <label for="message" class="field-label">Message</label>
                            <textarea id="message" name="message" rows="5" required minlength="10" maxlength="5000"
                                @error('message') aria-invalid="true" @enderror class="field-input mt-2">{{ old('message') }}</textarea>
                        </div>
                    </div>
                    <button type="submit" class="rw-button rw-primary">Send message <x-ui-icon name="arrow-right" class="rw-support-mail-icon" /></button>
                </form>

                <aside class="rw-support-office" aria-labelledby="rw-support-office-title">
                    <h2 id="rw-support-office-title">Visit the Research Office</h2>
                    <address>
                        <p><x-ui-icon name="map-pin" /> <span>University of Global Village<br>Barishal, Bangladesh</span></p>
                        <p><x-ui-icon name="clock" /> <span>Sunday to Thursday<br>9:00 AM to 5:00 PM</span></p>
                    </address>
                    <a class="rw-button" href="https://www.google.com/maps/search/?api=1&amp;query=University+of+Global+Village+Barishal+Bangladesh">Get directions <x-ui-icon name="arrow-up-right" class="rw-support-mail-icon" /></a>
                </aside>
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
