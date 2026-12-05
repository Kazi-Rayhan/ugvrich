@php
    $categories = ['student' => 'Student member', 'faculty' => 'Faculty & researcher', 'external' => 'External researcher', 'institutional' => 'Institutional'];
    $category = request()->query('category');
    $selectedCategory = is_string($category) && isset($categories[$category]) ? $category : 'faculty';
@endphp

<x-layouts.app title="Join RICH" description="Apply to join the UGV RICH research community.">
    <div class="rw-page rw-library rw-application" lang="en">
        <nav class="rw-library-breadcrumb" aria-label="Breadcrumb">
            <div class="rw-wrap"><a href="{{ route('research') }}">Research Wing</a></div>
        </nav>

        <section class="rw-library-hero">
            <div class="rw-wrap">
                <p class="rw-kicker">Join RICH</p>
                <h1>Apply to join the research community</h1>
                <p class="rw-lead">Tell us who you are and what you work on. The Research Office reviews applications and confirms your membership category and fee.</p>
                <div class="rw-actions">
                    <a class="rw-text-link" href="{{ route('research.membership') }}">Compare membership categories</a>
                </div>
            </div>
        </section>

        <div class="rw-section">
            <div class="rw-wrap rw-application-grid">
                <section class="rw-card rw-application-form" aria-labelledby="application-title">
                    <h2 id="application-title">Application details</h2>
                    <p>All fields are required. Sample form for design review.</p>

                    {{-- Input values stay in the browser, including when JavaScript is unavailable. --}}
                    <form x-data="{ submitted: false, category: @js($selectedCategory) }" @submit.prevent="submitted = true" @input="submitted = false" autocomplete="off">
                        <div class="rw-application-fields">
                            <div class="rw-application-name">
                                <label for="application-name">Full name</label>
                                <input id="application-name" type="text" required placeholder="Your full name">
                            </div>
                            <div>
                                <label for="application-email">Email</label>
                                <input id="application-email" type="email" required placeholder="you@example.org">
                            </div>
                            <div>
                                <label for="application-institution">Institution</label>
                                <input id="application-institution" type="text" required placeholder="University or organisation">
                            </div>
                            <div>
                                <label for="application-category">Membership category</label>
                                <select id="application-category" required x-model="category">
                                    @foreach ($categories as $value => $label)
                                        <option value="{{ $value }}" @selected($value === $selectedCategory)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="application-area">Research area</label>
                                <input id="application-area" type="text" required placeholder="e.g. Public health">
                            </div>
                        </div>
                        <button class="rw-button rw-primary" type="submit">Submit application</button>
                        <p class="rw-application-note">This demo form does not send or store anything.</p>
                        <div role="status" aria-live="polite">
                            <p class="rw-application-feedback" x-show="submitted" x-cloak>Sample application complete. <a :href="@js(route('researcher.register.account')) + '?category=' + encodeURIComponent(category)" href="{{ route('researcher.register.account', ['category' => $selectedCategory]) }}">Create a researcher account</a> to access the portal.</p>
                        </div>
                    </form>
                </section>

                <aside class="rw-application-aside" aria-label="Application guidance">
                    <section class="rw-card">
                        <h2>What happens next</h2>
                        <ol>
                            <li><span aria-hidden="true">1</span>The Research Office checks your affiliation and category.</li>
                            <li><span aria-hidden="true">2</span>You receive a confirmation email with the fee and next steps.</li>
                            <li><span aria-hidden="true">3</span>Your research profile appears in the library once confirmed.</li>
                        </ol>
                    </section>
                    <section class="rw-card rw-application-member">
                        <h2>Already a member?</h2>
                        <p>Sign in to see your submissions, grants and certificates.</p>
                        <a class="rw-text-link" href="{{ route('login') }}">Sign in to the portal</a>
                    </section>
                </aside>
            </div>
        </div>
    </div>
</x-layouts.app>
