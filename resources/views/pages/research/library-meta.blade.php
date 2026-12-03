<div class="rw-meta rw-uppercase">
    <span>{{ $area }}</span><span aria-hidden="true">·</span><span>{{ $year }}</span>
    <span @class(['rw-badge', 'rw-green' => $status === 'Published', 'rw-library-pending' => $status === 'To be announced'])>{{ $status }}</span>
</div>
