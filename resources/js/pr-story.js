/* ---------------------------------------------------------------------
 | Earn with us · the PR story (resources/views/affiliate/landing.blade.php)
 | Loaded from app.js only when [data-pr-story] is on the page.
 |  - stories: the four real-life examples become an accessible tab set
 |    that advances on its own while in view, until the visitor picks one
 |  - steps: the four steps light up one after another as they are reached
 |  - parallax: the hero network drifts a little with a fine pointer
 | The page is complete without this script; it only adds the motion.
 --------------------------------------------------------------------- */

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const STORY_MS = 7000;

function initStories(root) {
    const list = root.querySelector('[role="tablist"]');
    const tabs = list ? [...list.querySelectorAll('[role="tab"]')] : [];
    const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));
    if (!tabs.length || panels.some((panel) => !panel)) return;

    let current = 0;
    let timer = null;
    let autoplay = !reduceMotion;
    let inView = false;
    let paused = false;

    list.hidden = false;
    root.classList.add('is-enhanced');
    root.style.setProperty('--story-ms', `${STORY_MS}ms`);

    const schedule = () => {
        clearTimeout(timer);
        const playing = autoplay && inView && !paused;
        root.classList.toggle('is-playing', playing);
        if (playing) timer = setTimeout(() => select((current + 1) % tabs.length), STORY_MS);
    };

    const select = (index, focus = false) => {
        current = index;
        tabs.forEach((tab, i) => {
            const active = i === index;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
            panels[i].hidden = !active;
            panels[i].classList.toggle('is-active', active);
        });
        if (focus) tabs[index].focus();
        // Restart the progress bar even when the same tab is shown again.
        root.classList.remove('is-playing');
        void root.offsetWidth;
        schedule();
    };

    // A visitor's own choice ends the slideshow for good.
    const choose = (index, focus) => {
        autoplay = false;
        select(index, focus);
    };

    tabs.forEach((tab, i) => tab.addEventListener('click', () => choose(i, false)));

    list.addEventListener('keydown', (event) => {
        const keys = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
        let next = null;
        if (event.key in keys) next = (current + keys[event.key] + tabs.length) % tabs.length;
        else if (event.key === 'Home') next = 0;
        else if (event.key === 'End') next = tabs.length - 1;
        if (next === null) return;
        event.preventDefault();
        choose(next, true);
    });

    // Never advance under the pointer or keyboard focus.
    root.addEventListener('pointerenter', () => { paused = true; schedule(); });
    root.addEventListener('pointerleave', () => { paused = false; schedule(); });
    root.addEventListener('focusin', () => { paused = true; schedule(); });
    root.addEventListener('focusout', (event) => {
        if (!root.contains(event.relatedTarget)) { paused = false; schedule(); }
    });

    new IntersectionObserver(([entry]) => {
        const wasInView = inView;
        inView = entry.isIntersecting;
        // Replay the current story when it scrolls into view.
        if (inView && !wasInView) select(current);
        else schedule();
    }, { threshold: 0.35 }).observe(root);

    select(0);
}

function initSteps(list) {
    const steps = [...list.querySelectorAll('.prs-step')];
    if (!steps.length) return;
    list.classList.add('is-enhanced');

    if (reduceMotion) {
        steps.forEach((step) => step.classList.add('is-active'));
        return;
    }

    // Steps are reached in order, a beat apart, whether they sit in a row
    // (all in view at once) or in a column (reached one by one).
    let reached = -1;
    let shown = 0;
    let busy = false;

    const pump = () => {
        if (busy || shown > reached) return;
        busy = true;
        steps[shown].classList.add('is-active');
        shown += 1;
        setTimeout(() => { busy = false; pump(); }, 450);
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            reached = Math.max(reached, steps.indexOf(entry.target));
            observer.unobserve(entry.target);
        });
        pump();
    }, { rootMargin: '0px 0px -25% 0px', threshold: 0.5 });

    steps.forEach((step) => observer.observe(step));
}

function initParallax(figure) {
    if (reduceMotion || !window.matchMedia('(pointer: fine)').matches) return;
    const layers = [...figure.querySelectorAll('[data-depth]')];
    const hero = figure.closest('section') ?? figure;
    let frame = null;

    hero.addEventListener('pointermove', (event) => {
        if (frame) return;
        frame = requestAnimationFrame(() => {
            frame = null;
            const box = hero.getBoundingClientRect();
            const x = (event.clientX - box.left) / box.width - 0.5;
            const y = (event.clientY - box.top) / box.height - 0.5;
            layers.forEach((layer) => {
                const depth = Number(layer.dataset.depth) * 14;
                layer.style.transform = `translate(${(x * depth).toFixed(2)}px, ${(y * depth).toFixed(2)}px)`;
            });
        });
    });
    hero.addEventListener('pointerleave', () => layers.forEach((layer) => { layer.style.transform = ''; }));
}

document.querySelectorAll('[data-prs-stories]').forEach(initStories);
document.querySelectorAll('[data-prs-steps]').forEach(initSteps);
document.querySelectorAll('[data-prs-parallax]').forEach(initParallax);
