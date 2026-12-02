<style>
    .idea-detail { --card: #fff; --surface: #f4f7fa; --border: #dde4ed; --ink: #111827; --mute: #4d5d72; --accent: #3156c5; --accent-bg: #edf3ff; --tag: #835300; --tag-bg: #fff2ce; color: var(--ink); font-size: .875rem; }
    .dark .idea-detail { --card: #121825; --surface: #1b2435; --border: #263247; --ink: #eef4ff; --mute: #a7bad3; --accent: #a4baff; --accent-bg: #202c51; --tag: #ffcf69; --tag-bg: #413517; }
    .idea-detail-columns { display: grid; gap: .75rem; align-items: start; }
    .idea-detail-stack { display: grid; min-width: 0; gap: .75rem; }
    .idea-detail-card { min-width: 0; padding: .85rem; border: 1px solid var(--border); border-radius: 9px; background: var(--card); }
    .idea-detail-card h2 { margin-bottom: .45rem; font-size: .93rem; font-weight: 750; }
    .idea-detail-badges, .idea-detail-files, .idea-detail-tools { display: flex; flex-wrap: wrap; gap: .35rem; }
    .idea-detail-badges { margin-bottom: .65rem; }
    .idea-detail-badge { padding: .15rem .42rem; border-radius: 5px; border: 1px solid var(--border); background: var(--accent-bg); color: var(--accent); font-size: .7rem; font-weight: 650; }
    .idea-detail-badge.current { background: var(--tag-bg); color: var(--tag); }
    .idea-detail-facts { display: grid; gap: .55rem; margin-bottom: .55rem; }
    .idea-detail-inline-facts { display: flex; flex-wrap: wrap; gap: .5rem 1.25rem; }
    .idea-detail-caption, .idea-detail-facts dt { color: var(--mute); font-weight: 650; font-size: .66rem; letter-spacing: .035em; text-transform: uppercase; }
    .idea-detail-facts dd, .idea-detail-history p, .idea-detail-files details p { white-space: pre-wrap; overflow-wrap: anywhere; }
    .idea-detail-files { margin-top: .3rem; }
    .idea-detail-files a, .idea-detail-files summary { display: block; padding: .42rem .55rem; border-radius: 5px; background: var(--surface); color: var(--accent); overflow-wrap: anywhere; font-size: .75rem; cursor: pointer; }
    .idea-detail-files details[open] { width: 100%; }
    .idea-detail-files details p { padding: .55rem; }
    .idea-detail-card-heading { display: flex; justify-content: space-between; gap: .5rem; }
    .idea-detail-card-heading strong { color: var(--accent); }
    .idea-detail-verify { max-width: 18rem; }
    .idea-detail-verify summary { padding: .35rem .6rem; border: 1px solid var(--border); border-radius: 6px; background: var(--accent-bg); color: var(--accent); font-weight: 700; cursor: pointer; }
    .idea-detail-steps { display: grid; gap: .55rem; margin-top: .65rem; }
    .idea-detail-steps > li { position: relative; display: grid; grid-template-columns: 1.75rem minmax(0, 1fr); gap: .6rem; align-items: start; }
    .idea-detail-steps > li:not(:last-child)::after { content: ''; position: absolute; inset-block: 1.9rem -.8rem; inset-inline-start: calc(.875rem - 1px); width: 2px; background: var(--border); }
    .idea-detail-step-marker { z-index: 1; display: grid; height: 1.75rem; margin-top: .25rem; place-items: center; border: 1px solid var(--border); border-radius: 50%; background: var(--card); font-weight: 700; }
    .idea-detail-step-content { display: grid; gap: .3rem; padding: .45rem .65rem; border: 1px solid var(--border); border-radius: 8px; background: var(--surface); overflow-wrap: anywhere; }
    .idea-detail-step-content form label { display: grid; gap: .25rem; }
    .idea-detail-steps [aria-current="step"] .idea-detail-step-content { border-color: var(--accent); background: var(--accent-bg); }
    .idea-detail-steps [aria-current="step"] .idea-detail-step-marker { border-color: var(--accent); background: var(--accent-bg); color: var(--accent); }
    .idea-detail-budget { width: 100%; border-collapse: collapse; font-size: .78rem; }
    .idea-detail-budget td { padding: .29rem 0; border-bottom: 1px solid var(--border); }
    .idea-detail-budget-amount { text-align: end; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .idea-detail-budget-breakdown { display: block; color: var(--mute); font-size: .7rem; }
    .idea-detail-budget td.idea-detail-budget-action { width: 1%; padding-inline-start: .5rem; }
    .idea-detail-budget-action a { display: inline-block; padding: .2rem .45rem; border: 1px solid var(--border); border-radius: 5px; background: var(--surface); cursor: pointer; }
    .idea-detail-budget-fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 8rem), 1fr)); gap: .45rem; }
    .idea-detail-budget-fields label { display: grid; gap: .2rem; min-width: 0; }
    .idea-detail-budget tr:last-child td { border-bottom: 0; }
    .idea-detail-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
    .idea-detail-history { display: grid; gap: .65rem; margin: .5rem 0 .7rem; padding-left: .8rem; border-left: 1px solid var(--border); }
    .idea-detail-history li { position: relative; font-size: .8rem; }
    .idea-detail-history li::before { position: absolute; left: -1.02rem; top: .4rem; width: .34rem; height: .34rem; border-radius: 999px; content: ''; background: var(--accent); }
    .idea-detail-history small { display: block; color: var(--mute); }
    .idea-detail-note { display: flex; align-items: start; gap: .4rem; }
    .idea-detail-note input { flex: 1; min-width: 0; }
    .idea-detail :is(input:not([type="radio"]), textarea) { min-width: 0; border: 1px solid var(--border); border-radius: 5px; background: var(--surface); color: var(--ink); padding: .36rem .5rem; font: inherit; }
    .idea-detail :is(button, a):focus-visible, .idea-detail :is(input, textarea):focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
    .idea-detail-tools { margin-top: .45rem; }
    .idea-detail-tools :is(a, button), .idea-detail-note button { padding: .3rem .48rem; border: 1px solid var(--border); border-radius: 5px; color: var(--ink); background: var(--surface); cursor: pointer; font-size: .74rem; }
    .idea-detail-tools.presets button { border-radius: 999px; }
    .idea-detail-tools button[aria-pressed="true"] { border-color: var(--accent); color: var(--accent); background: var(--accent-bg); }
    .idea-detail-owner { overflow-wrap: anywhere; }
    .idea-detail-muted { color: var(--mute); overflow-wrap: anywhere; }
    .idea-detail-contact { border-color: var(--accent); }
    .idea-detail-compose, .idea-detail-meeting { display: grid; gap: .42rem; margin-top: .55rem; }
    .idea-detail-meeting label { display: grid; gap: .2rem; font-size: .73rem; }
    .idea-detail-channel { display: flex; flex-wrap: wrap; gap: .38rem .65rem; font-size: .75rem; }
    .idea-detail-channel input { accent-color: var(--accent); }
    .idea-detail-send { background: #3a5bd1; color: #fff; padding: .42rem .7rem; border-radius: 5px; font-weight: 700; cursor: pointer; }
    .idea-detail-send:disabled { opacity: .65; }
    .idea-detail-error { color: #e45454; font-size: .75rem; }
    .idea-detail [x-cloak] { display: none !important; }
    @media (min-width: 900px) { .idea-detail-columns { grid-template-columns: minmax(0, 1fr) clamp(315px, 30%, 460px); } }
</style>
