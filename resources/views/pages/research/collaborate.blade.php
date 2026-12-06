@php
    $opportunities = [
        ['Papers', 'document', 'media/pillars/research.jpg', 'Share your research with a wider audience. Explore our Research Library and get in touch for help finding a publication venue or preparing your manuscript.'],
        ['Reviewers', 'search', 'images/heroes/experts.jpg', 'Help researchers strengthen their work by providing constructive feedback on manuscripts and proposals. Tell us about your field and reviewing experience.'],
        ['Attendees', 'users', 'media/services/education-research-consultancy.jpg', 'Join seminars, workshops and research forums to learn from researchers across disciplines and meet potential collaborators.'],
        ['Session Chairs', 'academic', 'images/heroes/about.jpg', 'Facilitate research presentations, lead discussion and give presenters feedback they can use to develop their work.'],
        ['Speakers', 'chat', 'media/services/business-management-consultancy.jpg', 'Present research findings or share practical expertise with our academic community. Let us know your proposed topic and audience.'],
        ['Coaches', 'lightbulb', 'media/pillars/consultancy.jpg', 'Mentor students and early-career researchers in research methods, academic writing or publication through workshops and individual guidance.'],
    ];
    $fields = [
        'first_name' => ['First name', 'text', 'given-name', 74, true],
        'last_name' => ['Last name', 'text', 'family-name', 75, true],
        'email' => ['Email', 'email', 'email', 180, true],
        'phone' => ['Phone number', 'tel', 'tel', 40, true],
        'subject' => ['Subject', 'text', 'off', 180, false],
    ];
    $mapQuery = rawurlencode('University of Global Village, Barishal, Bangladesh');
@endphp

<x-layouts.app title="Collaborate With Us" description="Explore research collaboration opportunities and contact the UGV RICH Research Wing.">
    <div class="collaborate" id="collaborate-top" lang="en">
        <nav class="collaborate-breadcrumb" aria-label="Breadcrumb">
            <div class="collaborate-wrap">
                <a href="{{ route('research') }}">Research Wing</a>
                <span aria-hidden="true">&rsaquo;</span>
                <strong aria-current="page">Collaborate With Us</strong>
            </div>
        </nav>

        <section class="collaborate-hero" aria-labelledby="collaborate-title">
            <div class="collaborate-wrap">
                <p>Opportunity &amp; Network Openings</p>
                <h1 id="collaborate-title">Be Part Of Us</h1>
                <a class="collaborate-button" href="#opportunities">Explore Opportunities <x-ui-icon name="arrow-right" /></a>
            </div>
        </section>

        <section class="collaborate-wrap collaborate-intro" aria-labelledby="collaborate-intro-title">
            <div class="collaborate-intro-copy">
                <p class="collaborate-intro-label">Join Us Today</p>
                <h2 id="collaborate-intro-title">The Right Place For You</h2>
                <p>UGV RICH brings together researchers, students and partner organisations to investigate questions that matter in Barishal and beyond. We help researchers share their findings with academic peers and the communities that can put them to use.</p>
            </div>
            <img class="collaborate-intro-photo" src="{{ asset('images/heroes/research-partners.jpg') }}" alt="" loading="lazy">
            <div class="collaborate-associate-photo">
                <img src="{{ asset('images/heroes/research-wing.jpg') }}" alt="" loading="lazy">
            </div>
            <div class="collaborate-associate">
                <h2>Become An Associate</h2>
                <p>Researchers can build stronger projects by working across disciplines and sharing methods, facilities and local knowledge. The Research Wing connects researchers with colleagues who can help refine study questions, review proposals and prepare findings for publication.</p>
                <p>We welcome enquiries from individuals, universities, government offices, civil society organisations and businesses. Tell us what you would like to study or how you would like to contribute.</p>
            </div>
        </section>

        <section id="opportunities" class="collaborate-opportunities" aria-label="Collaboration opportunities">
            <div class="collaborate-wrap collaborate-grid">
                @foreach ($opportunities as [$title, $icon, $image, $description])
                    <article class="collaborate-card">
                        <img class="collaborate-card-photo" src="{{ asset($image) }}" alt="" loading="lazy">
                        <div class="collaborate-card-icon"><x-ui-icon :name="$icon" :stroke="1.25" /></div>
                        <div class="collaborate-card-copy">
                            <h2><span>Call For</span>{{ $title }}</h2>
                            <p>{{ $description }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="collaborate-contact" aria-label="Contact the Research Wing">
            <div class="collaborate-wrap collaborate-contact-grid">
                <div class="collaborate-details">
                    <div class="collaborate-contact-photo">
                        <img src="{{ asset('images/heroes/contact.jpg') }}" width="2000" height="900" alt="" loading="lazy">
                    </div>
                    <div class="collaborate-details-card">
                        <h2>Contact</h2>
                        <address>
                            <p><x-ui-icon name="map-pin" /> University of Global Village, Barishal, Bangladesh</p>
                            <p><x-ui-icon name="mail" /> <a href="mailto:research@rich.ugv.edu.bd">research@rich.ugv.edu.bd</a></p>
                            @if ($phone = $site->get('contact_phone'))
                                <p><x-ui-icon name="phone" /> <a href="tel:{{ preg_replace('/[^+0-9]/', '', $phone) }}">{{ $phone }}</a></p>
                            @endif
                        </address>
                    </div>
                </div>

                <div class="collaborate-contact-panel">
                    <form id="message-form" class="collaborate-form" method="POST" action="{{ route('research.collaborate.store') }}" aria-labelledby="collaborate-form-title">
                        @csrf
                        <h2 id="collaborate-form-title">Send a collaboration enquiry</h2>
                        <p class="collaborate-form-intro">Tell the Research Wing what you’d like to work on and how we can reach you.</p>
                        @if (session('contact_sent'))
                            <p class="collaborate-success" role="status">Thank you. Your enquiry has been received.</p>
                        @endif
                        @if ($errors->any())
                            <p class="collaborate-error" role="alert">{{ $errors->first() }}</p>
                        @endif
                        <div hidden>
                            <label for="collaborate-website">Website</label>
                            <input id="collaborate-website" name="website" tabindex="-1" autocomplete="off">
                        </div>
                        <div class="collaborate-form-grid">
                            @foreach ($fields as $field => [$label, $type, $autocomplete, $max, $required])
                                <div>
                                    <label for="collaborate-{{ $field }}">{{ $label }} @if ($required)<span aria-hidden="true">*</span>@endif</label>
                                    <input id="collaborate-{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}"
                                        maxlength="{{ $max }}" value="{{ old($field) }}" @required($required)
                                        @error($field) aria-invalid="true" aria-describedby="collaborate-{{ $field }}-error" @enderror>
                                    @error($field)<p class="collaborate-error" id="collaborate-{{ $field }}-error">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                            <div class="collaborate-message">
                                <label for="collaborate-message">Tell us more <span aria-hidden="true">*</span></label>
                                <textarea id="collaborate-message" name="message" rows="4" minlength="10" maxlength="5000" required
                                    @error('message') aria-invalid="true" aria-describedby="collaborate-message-error" @enderror>{{ old('message') }}</textarea>
                                @error('message')<p class="collaborate-error" id="collaborate-message-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <button class="collaborate-button" type="submit">Send enquiry <x-ui-icon name="arrow-right" /></button>
                    </form>
                    <iframe class="collaborate-map" title="Map of the University of Global Village, Barishal" loading="lazy"
                        src="https://maps.google.com/maps?q={{ $mapQuery }}&amp;z=12&amp;output=embed" allowfullscreen></iframe>
                </div>
            </div>
        </section>

        <section class="collaborate-wrap collaborate-apply" aria-labelledby="collaborate-apply-title">
            <img src="{{ asset('media/services/education-research-consultancy.jpg') }}" alt="" loading="lazy">
            <div>
                <h2 id="collaborate-apply-title">Be Part Of Our Success.<br>Collaborate With Us.</h2>
                <a class="collaborate-button" href="#message-form">Apply Now</a>
            </div>
            <a class="collaborate-top" href="#collaborate-top" aria-label="Back to top"><x-ui-icon name="chevron-down" /></a>
        </section>
    </div>
</x-layouts.app>
