/* D450: counts a game's steps (opened, started, finished, shared) as totals. No person, no cookie. The desk and programs are not counted. */
(function () {
    if (!navigator.sendBeacon || window.hpBot || window.hpStaff) return;
    const seg = location.pathname.split('/').filter(Boolean);
    if (seg[0] !== 'khela' || seg[1] === 'purono') return;
    const game = seg[1] === undefined ? 'shobdo' : seg[1];
    const root = document.querySelector('[data-khela], [data-jobdo], [data-jal], [data-probad], [data-choice], [data-quiz], [data-lorai]');
    if (!root) return;
    const member = document.body.hasAttribute('data-member') ? '1' : '0';
    const day = new Date().toISOString().slice(0, 10);
    const send = (event) => {
        const key = 'hp.gc.' + game + '.' + event;
        try { if (localStorage.getItem(key) === day) return; localStorage.setItem(key, day); } catch (e) { /* private window: the server still counts once a day */ }
        const data = new FormData();
        data.append('g', game); data.append('e', event); data.append('m', member);
        navigator.sendBeacon('/khela/count', data);
    };
    send('open');
    root.addEventListener('click', () => send('start'), { once: true });
    const done = document.querySelector('[data-khela-done], [data-jobdo-done], [data-jal-done], [data-probad-done], [data-choice-done], [data-quiz-done]');
    if (done) {
        const check = () => { if (!done.hidden) { send('finish'); return true; } return false; };
        if (!check()) new MutationObserver((m, o) => { if (check()) o.disconnect(); }).observe(done, { attributes: true, attributeFilter: ['hidden'] });
    }
    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-khela-share], [data-khela-wa], [data-jobdo-share], [data-jal-share], [data-probad-share], [data-choice-share], [data-share], a[href*="wa.me/"]')) send('share');
    });
})();
