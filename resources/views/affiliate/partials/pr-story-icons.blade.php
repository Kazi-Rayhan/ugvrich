{{-- The PR story's icon sprite: stroke icons on a 24 grid, used as <use href="#rx-i-…">. --}}
<svg class="rx-sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
    <defs>
        @php($stroke = 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"')
        <symbol id="rx-i-cap" viewBox="0 0 24 24"><g {!! $stroke !!}><path d="M2 9.5 12 4.5l10 5-10 5z"/><path d="M6 11.5v4.8c0 1.4 2.7 2.9 6 2.9s6-1.5 6-2.9v-4.8M22 9.5v5.5"/></g></symbol>
        <symbol id="rx-i-store" viewBox="0 0 24 24"><g {!! $stroke !!}><path d="M4 9.5 5.6 4h12.8L20 9.5M4.5 10.5V20h15v-9.5"/><path d="M4 9.5a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0M10 20v-5h4v5"/></g></symbol>
        <symbol id="rx-i-cart" viewBox="0 0 24 24"><g {!! $stroke !!}><path d="M3 4h2.2l2.3 10.5h10.7L20.5 7H6.3"/><circle cx="9" cy="19" r="1.4"/><circle cx="17" cy="19" r="1.4"/></g></symbol>
        <symbol id="rx-i-code" viewBox="0 0 24 24"><g {!! $stroke !!}><path d="m8 8-4 4 4 4M16 8l4 4-4 4M13.5 5.5l-3 13"/></g></symbol>
        <symbol id="rx-i-board" viewBox="0 0 24 24"><g {!! $stroke !!}><path d="M3 4h18M4 4v10.5h16V4M12 14.5V18M8 21l4-3 4 3M8 11V9M12 11V7.5M16 11V8.5"/></g></symbol>
        <symbol id="rx-i-chip" viewBox="0 0 24 24"><g {!! $stroke !!}><rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9.5 9.5h5v5h-5zM9 2.5V6M15 2.5V6M9 18v3.5M15 18v3.5M2.5 9H6M2.5 15H6M18 9h3.5M18 15h3.5"/></g></symbol>
        <symbol id="rx-i-person" viewBox="0 0 24 24"><g {!! $stroke !!}><circle cx="12" cy="7.5" r="4"/><path d="M4 21c0-4.2 3.6-7.2 8-7.2s8 3 8 7.2"/></g></symbol>
        <symbol id="rx-i-people" viewBox="0 0 24 24"><g {!! $stroke !!}><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6.2 6.5-6.2s6.5 2.6 6.5 6.2M15.5 4.6a3.5 3.5 0 0 1 0 6.8M17.8 14.2c2.2.7 3.7 2.8 3.7 5.8"/></g></symbol>
        <symbol id="rx-i-grid" viewBox="0 0 24 24"><g {!! $stroke !!}><rect x="3.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.6"/><path d="M17 13.5v7M13.5 17h7"/></g></symbol>
        <symbol id="rx-i-search" viewBox="0 0 24 24"><g {!! $stroke !!}><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/></g></symbol>
        <symbol id="rx-i-link" viewBox="0 0 24 24"><g {!! $stroke !!}><path d="M10 14a4.2 4.2 0 0 0 6 0l3-3a4.2 4.2 0 0 0-6-6l-1 1M14 10a4.2 4.2 0 0 0-6 0l-3 3a4.2 4.2 0 0 0 6 6l1-1"/></g></symbol>
        <symbol id="rx-i-send" viewBox="0 0 24 24"><g {!! $stroke !!}><path d="M21 3 10 14M21 3l-7 18-4-7-7-4z"/></g></symbol>
        <symbol id="rx-i-gear" viewBox="0 0 24 24"><g {!! $stroke !!}><circle cx="12" cy="12" r="3.2"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1 2.1M18.7 5.3l-2.1 2.1M7.4 16.6l-2.1 2.1"/></g></symbol>
        <symbol id="rx-i-coin" viewBox="0 0 24 24"><g {!! $stroke !!}><circle cx="12" cy="12" r="9"/><path d="M12 6.5v11M14.8 9.2c-.4-.9-1.5-1.5-2.8-1.5-1.6 0-2.8.9-2.8 2.1 0 2.8 5.8 1.6 5.8 4.4 0 1.2-1.3 2.1-3 2.1-1.4 0-2.6-.6-3-1.6"/></g></symbol>
        <symbol id="rx-i-check" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></g></symbol>
        <symbol id="rx-i-arrow" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></g></symbol>
        <symbol id="rx-i-down" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M6 13l6 6 6-6"/></g></symbol>
        <symbol id="rx-i-bolt" viewBox="0 0 24 24"><g {!! $stroke !!}><path d="M13 2.5 4.5 13.5H12l-1 8 8.5-11H12z"/></g></symbol>
        <symbol id="rx-i-building" viewBox="0 0 24 24"><g {!! $stroke !!}><path d="M3 21h18M5 21V10M19 21V10M9.5 21V10M14.5 21V10M2.5 10 12 4l9.5 6z"/></g></symbol>
        <symbol id="rx-i-chat" viewBox="0 0 24 24"><g {!! $stroke !!}><path d="M4 5h16v11H9l-5 4z"/><path d="M8 9.5h8M8 12.5h5"/></g></symbol>
        <symbol id="rx-i-chart" viewBox="0 0 24 24"><g {!! $stroke !!}><path d="M3.5 20.5h17M6 17v-4M10.5 17V9M15 17v-6M19.5 17V5.5"/></g></symbol>
        <radialGradient id="rx-g-core" cx="35%" cy="30%" r="80%"><stop offset="0" stop-color="#5fa35a"/><stop offset="1" stop-color="#1f4f22"/></radialGradient>
    </defs>
</svg>
