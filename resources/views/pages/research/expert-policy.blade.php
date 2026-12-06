<x-layouts.app :title="$policy['title'].' | Research Policy'" :description="$policy['control']['Document title']">
    <div class="rw-page rw-policy-library" lang="en">
        <div class="rw-wrap">
            <nav class="rw-policy-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('research') }}">Research Wing</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('research.policies') }}">Policies &amp; Governance</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $policy['title'] }}</span>
            </nav>

            <header class="rw-policy-banner">
                <p class="rw-kicker">University of Global Village</p>
                <p>Barishal, Bangladesh</p>
                <p>Research, Innovation and Consultation Hub (UGV RICH)<br>Research Wing</p>
                <h1>{{ $policy['title'] }}</h1>
                <p>{{ $policy['cover'] }}</p>
            </header>

            <div class="rw-policy-reader">
                <nav class="rw-policy-contents" aria-label="Policy contents">
                    <h2>Contents</h2>
                    <ul>
                        <li><a href="#document-control">Document Control</a></li>
                        @foreach ($policy['sections'] as $section)
                            <li><a href="#section-{{ $loop->iteration }}">{{ $section['heading'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                <article class="rw-policy-document">
                    <section id="document-control">
                        <h2>Document Control</h2>
                        <dl class="rw-policy-control">
                            @foreach ($policy['control'] as $label => $value)
                                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                            @endforeach
                        </dl>
                        <p>Official policy document of the University of Global Village. Approved by the Academic Council; supersedes all earlier guidelines on the same subject.</p>
                        <p>874/322 C&amp;B Road, Barishal 8200 | rich.ugv.edu.bd</p>
                    </section>

                    @foreach ($policy['sections'] as $section)
                        <section id="section-{{ $loop->iteration }}">
                            <h2>{{ $section['heading'] }}</h2>
                            @foreach ($section['blocks'] as $block)
                                @switch($block['type'])
                                    @case('heading')
                                        <h3>{{ $block['value'] }}</h3>
                                        @break
                                    @case('bullets')
                                        <ul>
                                            @foreach ($block['value'] as $item)
                                                <li>{{ $item }}</li>
                                            @endforeach
                                        </ul>
                                        @break
                                    @case('table')
                                        <div class="rw-policy-table">
                                            <table>
                                                <thead>
                                                    <tr>
                                                        @foreach ($block['value'][0] as $label)
                                                            <th scope="col">{{ $label }}</th>
                                                        @endforeach
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach (array_slice($block['value'], 1) as $row)
                                                        <tr>
                                                            @foreach ($row as $cell)
                                                                <td>{{ $cell }}</td>
                                                            @endforeach
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                        @break
                                    @default
                                        <p>{{ $block['value'] }}</p>
                                @endswitch
                            @endforeach
                        </section>
                    @endforeach
                </article>
            </div>
        </div>
    </div>
</x-layouts.app>
