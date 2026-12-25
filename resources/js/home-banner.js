// D487: the home page's banner (partials/home-hero). The rules are in banner-turns.js; this file only shows a state on
// the page: which slide is on (the others inert and hidden from screen readers), which dot is current, whether the
// pause button is pressed, and which turn's things rise out of the book (data-turn, read by resources/css/platform.css).
import { start, step, swipe, PERIOD } from './banner-turns';

const hero = document.querySelector('[data-hero]');
if (hero) {
    const slides = [...hero.querySelectorAll('[data-hero-slide]')];
    const dots = [...hero.querySelectorAll('[data-hero-dot]')];
    const pause = hero.querySelector('[data-hero-pause]');
    const still = window.matchMedia('(prefers-reduced-motion: reduce)');
    let state = start(still.matches, slides.length);
    let seen = true;      // the banner is on the screen
    let hover = false;    // the pointer rests on it: it waits, and goes on afterwards
    let flip = 0;

    const show = (from) => {
        slides.forEach((el, i) => {
            const on = i === state.turn;
            el.classList.toggle('is-on', on);
            el.inert = !on;
            if (on) el.removeAttribute('aria-hidden'); else el.setAttribute('aria-hidden', 'true');
        });
        dots.forEach((b, i) => { if (i === state.turn) b.setAttribute('aria-current', 'true'); else b.removeAttribute('aria-current'); });
        if (pause) {
            pause.setAttribute('aria-pressed', state.running ? 'false' : 'true');
            pause.setAttribute('aria-label', state.running ? 'ব্যানার থামান' : 'ব্যানার আবার চালান');
        }
        hero.dataset.turn = String(state.turn);
        hero.toggleAttribute('data-paused', !state.running || !seen);
        if (from !== undefined && from !== state.turn && !still.matches) {   // a page of the book turns once
            clearTimeout(flip);
            hero.removeAttribute('data-flip');
            void hero.offsetWidth;
            hero.setAttribute('data-flip', '');
            flip = setTimeout(() => hero.removeAttribute('data-flip'), 600);
        }
    };
    const send = (event) => { const from = state.turn; state = step(state, event); show(from); };

    setInterval(() => { if (state.running && seen && !hover && document.visibilityState === 'visible') send({ type: 'tick' }); }, PERIOD);

    pause?.addEventListener('click', () => send({ type: 'pause' }));
    dots.forEach((b) => b.addEventListener('click', () => send({ type: 'go', to: Number(b.dataset.heroDot) })));
    // focus on a slide's own link (the pause button and the dots have their own meaning): its words must not change under it
    hero.addEventListener('focusin', (e) => { if (state.running && !e.target.closest('[data-hero-ctl]')) send({ type: 'focus' }); });
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden' && state.running) send({ type: 'hidden' }); });
    hero.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') hover = true; });
    hero.addEventListener('pointerleave', () => { hover = false; });

    // a swipe turns it; the dots do the same for anyone who does not swipe. Up and down still scrolls the page.
    let at = null;
    hero.addEventListener('touchstart', (e) => { const t = e.changedTouches[0]; at = e.touches.length === 1 ? [t.clientX, t.clientY] : null; }, { passive: true });
    hero.addEventListener('touchend', (e) => {
        if (!at) return;
        const t = e.changedTouches[0];
        const way = swipe(t.clientX - at[0], t.clientY - at[1]);
        at = null;
        if (way) send({ type: way });
    }, { passive: true });

    if ('IntersectionObserver' in window) {
        new IntersectionObserver((es) => { seen = es[0].isIntersecting; hero.toggleAttribute('data-paused', !state.running || !seen); }).observe(hero);
    }
    still.addEventListener?.('change', () => { if (still.matches && state.running) send({ type: 'focus' }); });
    show();
}
