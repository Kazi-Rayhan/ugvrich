<x-layouts.app title="Find your research registration path">
    <div class="rw-page rw-registration-paths" lang="en">
        <section class="rw-section" aria-labelledby="rw-registration-path-heading">
            <div class="rw-wrap">
                <x-research-registration-paths heading="h1" :links="[
                    'faculty' => route('researcher.register.account', ['category' => 'faculty']),
                    'student' => route('researcher.register.account', ['category' => 'student']),
                    'external' => route('researcher.register.account', ['category' => 'external']),
                    'expert' => route('consultancy.registration.register'),
                    'partner' => route('researcher.register.account', ['category' => 'partner']),
                ]" />
            </div>
        </section>
    </div>
</x-layouts.app>
