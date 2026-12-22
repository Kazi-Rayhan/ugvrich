/* ---------------------------------------------------------------------
 | Earn with us · the PR story (resources/views/affiliate/landing.blade.php)
 | Loaded from app.js only when [data-pr-story] is on the page.
 |  - deck: the story slides become a scroll presentation. Each slide's
 |    stage pins below the sticky site header; --p (0 to 1) tracks how far
 |    through it you are; .is-active / .is-out animate its parts in and
 |    out; [data-at] parts get .is-on once --p passes their value.
 |  - tabs: the Function explorer becomes an accessible, vertical tab set
 |  - parallax: the hero network drifts a little with a fine pointer
 | The page is complete without this script; it only adds the motion.
 --------------------------------------------------------------------- */

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function initDeck(root) {
    const slides = [...root.querySelectorAll('[data-rx-slide]')].map((el) => ({
        el,
        beats: [...el.querySelectorAll('[data-at]')].map((beat) => ({ beat, at: Number(beat.dataset.at) })),
        dark: el.classList.contains('rx-dark'),
    }));
    // Too little room to pin a slide, or motion turned down: keep the still page.
    if (!slides.length || reduceMotion || window.innerHeight < 520) return;

    const header = document.querySelector('header[x-data^="siteHeader"]');
    const dots = [...root.querySelectorAll('[data-rx-dot]')];
    root.classList.add('is-deck');

    let frame = null;
    const update = () => {
        frame = null;
        const top = header ? Math.max(0, Math.round(header.getBoundingClientRect().bottom)) : 0;
        const view = window.innerHeight;
        root.style.setProperty('--rx-top', `${top}px`);

        let current = -1;
        slides.forEach(({ el, beats }, i) => {
            const box = el.getBoundingClientRect();
            const travel = Math.max(1, box.height - (view - top));
            const p = Math.min(1, Math.max(0, (top - box.top) / travel));
            const arrived = box.top < view * 0.55 && box.bottom > view * 0.35;
            const leaving = p >= 0.94;

            el.style.setProperty('--p', p.toFixed(4));
            el.classList.toggle('is-active', arrived && !leaving);
            el.classList.toggle('is-out', arrived && leaving);
            beats.forEach(({ beat, at }) => beat.classList.toggle('is-on', arrived && p >= at));
            if (box.top <= view * 0.5 && box.bottom > view * 0.5) current = i;
        });

        dots.forEach((dot, i) => dot.classList.toggle('is-current', i === current));
        root.classList.toggle('is-in-deck', current >= 0);
        root.classList.toggle('on-dark', current >= 0 && slides[current].dark);
    };
    const schedule = () => { if (!frame) frame = requestAnimationFrame(update); };

    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule);
    update();
}

function initTabs(root) {
    const list = root.querySelector('[role="tablist"]');
    const tabs = list ? [...list.querySelectorAll('[role="tab"]')] : [];
    const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));
    if (!tabs.length || panels.some((panel) => !panel)) return;

    let current = 0;
    list.hidden = false;
    root.classList.add('is-enhanced');
    panels.forEach((panel, i) => panel.setAttribute('aria-labelledby', tabs[i].id));

    const select = (index, focus = false) => {
        current = index;
        tabs.forEach((tab, i) => {
            const active = i === index;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
            panels[i].hidden = !active;
        });
        if (focus) tabs[index].focus();
    };

    tabs.forEach((tab, i) => tab.addEventListener('click', () => {
        select(i);
        // On a phone the list sits below the chips: bring it into view.
        if (window.matchMedia('(max-width: 60rem)').matches) {
            panels[i].scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
        }
    }));

    list.addEventListener('keydown', (event) => {
        const keys = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 };
        let next = null;
        if (event.key in keys) next = (current + keys[event.key] + tabs.length) % tabs.length;
        else if (event.key === 'Home') next = 0;
        else if (event.key === 'End') next = tabs.length - 1;
        if (next === null) return;
        event.preventDefault();
        select(next, true);
    });

    select(0);
}

function initParallax(svg) {
    if (reduceMotion || !window.matchMedia('(pointer: fine)').matches) return;
    const layers = [...svg.querySelectorAll('[data-depth]')];
    const hero = svg.closest('section') ?? svg;
    let frame = null;

    hero.addEventListener('pointermove', (event) => {
        if (frame) return;
        frame = requestAnimationFrame(() => {
            frame = null;
            const box = svg.getBoundingClientRect();
            const x = (event.clientX - box.left) / box.width - 0.5;
            const y = (event.clientY - box.top) / box.height - 0.5;
            layers.forEach((layer) => {
                const depth = Number(layer.dataset.depth) * 16;
                layer.style.transform = `translate(${(x * depth).toFixed(2)}px, ${(y * depth).toFixed(2)}px)`;
            });
        });
    });
    hero.addEventListener('pointerleave', () => layers.forEach((layer) => { layer.style.transform = ''; }));
}

document.querySelectorAll('[data-pr-story]').forEach(initDeck);
document.querySelectorAll('[data-rx-tabs]').forEach(initTabs);
document.querySelectorAll('[data-rx-parallax]').forEach(initParallax);
