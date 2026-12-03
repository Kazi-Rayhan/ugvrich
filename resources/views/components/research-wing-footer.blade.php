<footer class="rw-footer" lang="en">
    <div class="rw-wrap">
        <div class="rw-footer-grid">
            <div>
                <a class="rw-brand" href="{{ route('research') }}">
                    <img src="{{ asset('media/logo-mark.png') }}" alt="" width="54" height="54">
                    <strong>UGV RICH · Research Wing</strong>
                </a>
                <p>Research, Innovation & Consultation<br> Hub, University of Global Village.</p>
            </div>
            <nav aria-label="Explore the Research Wing">
                <h2>Explore</h2>
                <ul>
                    @foreach (config('research-wing.navigation') as $name => $label)
                        <li><a href="{{ route($name) }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <nav aria-label="Research policies">
                <h2>Policies</h2>
                <ul class="rw-footer-policies">
                    @foreach (config('research-wing.policies') as $slug => [$title])
                        <li><a href="{{ route('research.policy', $slug) }}">{{ $title }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <div>
                <h2>Contact</h2>
                <address>
                    <p>University of Global Village<br> Barishal, Bangladesh</p>
                    <p>Sunday to Thursday, 9:00 AM to 5:00 PM</p>
                    <p><a href="mailto:research@rich.ugv.edu.bd">research@rich.ugv.edu.bd</a><br>
                        <span>Research Office (placeholder)</span></p>
                </address>
            </div>
        </div>
        <div class="rw-footer-bottom">
            <p>© {{ now('Asia/Dhaka')->year }} UGV RICH Research Wing. Design review demo.</p>
            <nav aria-label="Additional Research Wing links">
                <a href="{{ route('contact') }}">Verify a certificate</a>
                <a href="{{ route('research.framework') }}">About & Governance</a>
                <a href="{{ route('home') }}">Main site <span aria-hidden="true">↗</span></a>
            </nav>
        </div>
    </div>
</footer>
