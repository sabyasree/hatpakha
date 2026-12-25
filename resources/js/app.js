import './desk-nav';
import './en-nav';   // the English pages' menu and footer (does nothing on any other page)
import './read-desktop';
import './print-guard';   // D468: nothing Google adds to a page is ever printed
import './home-banner';   // D487: the home page's banner (does nothing on any other page)
import './ad-collapse';   // D487: an ad place that got no ad closes up
// D485: an English page (the layout's <html lang="en">) gets its few script-written words and its numbers in English.
const hpEn = /^en/i.test(document.documentElement.lang || '');
// Read counter (D54): one beacon per page view, after the page has been visible for 5 seconds.
// Sends only the piece id and the kind of source; no cookie, nothing about the reader.
const article = document.querySelector('[data-view]');
const hpRef = (() => { try { return document.referrer ? new URL(document.referrer).hostname : ''; } catch { return ''; } })();
const hpSrc = !hpRef ? '' : hpRef === location.hostname ? 'internal'
    : /(^|\.)(google|bing|duckduckgo|yahoo|yandex|ecosia)\./.test(hpRef) ? 'search'
    : /(^|\.)(facebook|fb|instagram|whatsapp|t|twitter|x|linkedin|reddit|youtube)\.(com|me|co)$/.test(hpRef) || /^l\.facebook\.com$/.test(hpRef) ? 'social' : '';
if (article && navigator.sendBeacon && !window.hpBot && !window.hpStaff) {   // D354: programs driving a browser are not readers; nor is the desk (2026-12-19)
    const src = hpSrc;
    let sent = false;
    const send = () => {
        if (sent || document.visibilityState !== 'visible') return;
        sent = true;
        const data = new FormData();
        data.append('s', src);
        navigator.sendBeacon('/v/' + article.dataset.view, data);
    };
    setTimeout(send, 5000);
}

// D438: how far readers get in a piece (the furthest quarter, sent once when they leave) and what happens at the
// serials' sign-in box. Totals only: the piece id and a number; no cookie, nothing about the reader.
if (article && navigator.sendBeacon && !window.hpBot && !window.hpStaff) {
    const signal = (fields, path = '/read') => {
        const data = new FormData();
        Object.entries(fields).forEach(([k, v]) => data.append(k, String(v)));
        navigator.sendBeacon('/v/' + article.dataset.view + path, data);
    };
    const gateBox = article.querySelector('[data-serial-gate]');
    if (gateBox) {
        // The box: counted when it has been on screen, and when one of its sign-in buttons is pressed.
        let seen = false;
        let pressed = false;
        const why = gateBox.querySelector('[data-gate-why]');
        const ask = () => { if (why && !pressed) why.hidden = false; };
        if ('IntersectionObserver' in window) {
            new IntersectionObserver((entries, io) => {
                if (!entries.some((e) => e.isIntersecting) || seen) return;
                seen = true;
                io.disconnect();
                signal({ g: 1 });
                setTimeout(ask, 20000);   // still here after 20 seconds without signing in
            }, { threshold: 0.4 }).observe(gateBox);
        }
        addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible' && seen) ask(); });   // came back to the tab
        gateBox.querySelectorAll('a[href*="/login"], a[href*="/register"]').forEach((a) => a.addEventListener('click', () => {
            if (pressed) return;
            pressed = true;
            signal({ g: 2 });
        }));
        if (why) {
            let chosen = null;
            let sent = false;
            const send = () => {
                if (sent || !chosen) return;
                sent = true;
                signal({ a: chosen, note: why.querySelector('textarea')?.value || '' }, '/why');
                why.querySelector('[data-why-more]').hidden = true;
                why.querySelector('[role="group"]').hidden = true;
                why.querySelector('[data-why-thanks]').hidden = false;
            };
            why.querySelectorAll('[data-why]').forEach((b) => b.addEventListener('click', () => {
                chosen = b.dataset.why;
                why.querySelectorAll('[data-why]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
                why.querySelector('[data-why-more]').hidden = false;
            }));
            why.querySelector('[data-why-send]')?.addEventListener('click', send);
            addEventListener('pagehide', send);   // an answer tapped but not sent still counts
        }
    } else {
        const parts = article.querySelectorAll('[data-read-body]');
        if (parts.length) {
            let furthest = 0;
            let sent = false;
            const measure = () => {
                const top = parts[0].getBoundingClientRect().top;
                const height = parts[parts.length - 1].getBoundingClientRect().bottom - top;
                if (height <= 0) return;
                furthest = Math.max(furthest, Math.round((100 * Math.max(0, Math.min(height, innerHeight - top))) / height));
            };
            const started = Date.now();
            const flush = () => {
                if (sent || Date.now() - started < 5000) return;   // the same five seconds as the read counter
                sent = true;
                signal({ d: Math.min(100, furthest) });
            };
            addEventListener('scroll', measure, { passive: true });
            addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') flush(); });
            addEventListener('pagehide', flush);
            measure();
        }
    }
}

// D439: pages that are not pieces (জেনে রাখুন, tools, lists, the home page): one visit after five seconds on screen, how far
// the reader got on the long ones, and the yes/no "did this page help?" at the end of reference pages and tools.
const hpPage = document.querySelector('[data-pv]');
const hpMain = document.getElementById('main');
if (hpPage && hpMain && !article && navigator.sendBeacon && !window.hpBot) {
    const pv = (fields, path = '/pv') => {
        if (window.hpStaff) return;   // the desk's own visits and answers are not counted (2026-12-19)
        const data = new FormData();
        data.append('p', hpPage.dataset.pv);
        data.append('k', hpPage.dataset.pvK);
        Object.entries(fields).forEach(([k, v]) => data.append(k, String(v)));
        navigator.sendBeacon(path, data);
    };
    const started = Date.now();
    let viewed = false;
    const view = () => {
        if (viewed || document.visibilityState !== 'visible') return;
        viewed = true;
        pv({ s: hpSrc });
    };
    setTimeout(view, 5000);
    if ('pvDepth' in hpPage.dataset) {
        let furthest = 0;
        let sent = false;
        const measure = () => {
            const r = hpMain.getBoundingClientRect();
            if (r.height <= 0) return;
            furthest = Math.max(furthest, Math.round((100 * Math.max(0, Math.min(r.height, innerHeight - r.top))) / r.height));
        };
        const flush = () => {
            if (sent || Date.now() - started < 5000) return;
            sent = true;
            pv({ d: Math.min(100, furthest) });
        };
        addEventListener('scroll', measure, { passive: true });
        addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') flush(); });
        addEventListener('pagehide', flush);
        measure();
    }
    const box = document.querySelector('[data-helpful]');
    if (box) {
        box.hidden = false;
        let chosen = null;
        let sent = false;
        const send = () => {
            if (sent || !chosen) return;
            sent = true;
            pv({ a: chosen, note: box.querySelector('textarea')?.value || '' }, '/pv/helpful');
            box.querySelector('[data-helpful-ask]').hidden = true;
            box.querySelector('[data-helpful-more]').hidden = true;
            box.querySelector('[data-helpful-thanks]').hidden = false;
        };
        box.querySelectorAll('[data-helpful-a]').forEach((b) => b.addEventListener('click', () => {
            chosen = b.dataset.helpfulA;
            box.querySelectorAll('[data-helpful-a]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
            if (chosen === 'yes') send();
            else box.querySelector('[data-helpful-more]').hidden = false;
        }));
        box.querySelector('[data-helpful-send]')?.addEventListener('click', send);
        addEventListener('pagehide', send);   // "No" tapped but not sent still counts
    }
}

// D166 "আমার পড়া": for a signed-in reader who keeps it on, how far they read this piece (the furthest point, sent when
// they leave), and "যেখানে থেমেছিলেন" opening the piece at that point (#resume-60).
const tracked = document.querySelector('[data-read-track]');
if (tracked) {
    let furthest = 0;
    let sentAt = -1;
    const measure = () => {
        const r = tracked.getBoundingClientRect();
        if (r.height <= 0) return;
        const seen = Math.min(r.height, window.innerHeight - r.top);
        furthest = Math.max(furthest, Math.round((100 * Math.max(0, seen)) / r.height));
    };
    const flush = () => {
        if (furthest < 3 || furthest === sentAt || !navigator.sendBeacon) return;
        sentAt = furthest;
        const data = new FormData();
        data.append('p', String(Math.min(100, furthest)));
        data.append('_token', tracked.dataset.readToken);
        navigator.sendBeacon(tracked.dataset.readTrack, data);
    };
    // Also save a few seconds after the reader stops scrolling: phones (iOS Safari above all) don't always send on leaving.
    let idle;
    addEventListener('scroll', () => {
        measure();
        clearTimeout(idle);
        if (furthest - Math.max(0, sentAt) >= 10) idle = setTimeout(flush, 3000);
    }, { passive: true });
    addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') flush(); });
    addEventListener('pagehide', flush);
    const resume = location.hash.match(/^#resume-(\d{1,3})$/);
    if (resume) {
        const r = tracked.getBoundingClientRect();
        scrollTo({ top: Math.max(0, scrollY + r.top + (r.height * Math.min(95, +resume[1])) / 100 - innerHeight * 0.6) });
    }
    measure();
}

// Profile photo / cover: show the chosen picture straight away (D59). The server re-checks and crops it.
document.querySelectorAll('[data-preview-input]').forEach((input) => {
    input.addEventListener('change', () => {
        const kind = input.dataset.previewInput;
        const img = document.querySelector(`[data-preview="${kind}"]`);
        const file = input.files && input.files[0];
        if (!img || !file || !/^image\/(jpeg|png|webp)$/.test(file.type)) return;
        // data: URL (the site's CSP allows data: images, not blob:)
        const reader = new FileReader();
        reader.onload = () => {
            img.src = reader.result;
            img.classList.remove('hidden');
            document.querySelector(`[data-preview-fallback="${kind}"]`)?.classList.add('hidden');
        };
        reader.readAsDataURL(file);
    });
});

// Turnstile on the footer form (D60): loaded only when the visitor starts typing there, so ordinary
// page views never load Cloudflare's script. Explicit render keeps the widget's action.
document.querySelectorAll('.cf-turnstile-lazy').forEach((box) => {
    const form = box.closest('form');
    if (!form) return;
    let started = false;
    const render = () => window.turnstile.render(box, {
        sitekey: box.dataset.sitekey, action: box.dataset.action, size: box.dataset.size, theme: box.dataset.theme, language: 'bn',
        appearance: box.dataset.appearance || 'always',
    });
    // D74: the check is often invisible; if the visitor sends before it has finished, wait a moment for it.
    form.addEventListener('submit', (e) => {
        const token = form.querySelector('[name="cf-turnstile-response"]');
        if (!started || (token && token.value) || form.dataset.waited) return;
        e.preventDefault();
        const by = e.submitter && e.submitter.form === form ? e.submitter : undefined;
        form.dataset.waited = '1';
        let tries = 0;
        const wait = setInterval(() => {
            const t = form.querySelector('[name="cf-turnstile-response"]');
            if ((t && t.value) || ++tries > 40) { clearInterval(wait); form.requestSubmit ? form.requestSubmit(by) : form.submit(); }
        }, 250);
    });
    form.addEventListener('focusin', () => {
        if (started) return;
        started = true;
        if (window.turnstile) { render(); return; }
        if (document.querySelector('script[src*="turnstile/v0/api.js"]')) {
            // The page already loads it (e.g. the comment form): wait for it instead of loading twice.
            const wait = setInterval(() => { if (window.turnstile) { clearInterval(wait); render(); } }, 200);
            return;
        }
        window.hpTurnstileReady = render;
        const s = document.createElement('script');
        s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=hpTurnstileReady';
        s.async = true;
        document.head.appendChild(s);
    });
});

// D252: "বাতিল" folds a reply box away again
document.addEventListener('click', (e) => { const b = e.target.closest?.('[data-close-details]'); if (b) { const d = b.closest('details'); if (d) d.open = false; } });

// D252: a reader without an account sees the answer they gave on this phone (the page itself may come from the cache)
document.querySelectorAll('form[data-guest]').forEach((form) => {
    let mine = null;
    try { mine = localStorage.getItem('hp-feel-' + form.dataset.guest); } catch (x) { /* private window */ }
    const b = form.querySelector('button[data-feeling]');
    if (!mine || !b || b.dataset.feeling !== mine) return;
    b.setAttribute('aria-pressed', 'true');
    ['bg-red', 'text-white', 'border-red'].forEach((c) => b.classList.add(c));
    ['bg-white', 'border-navy'].forEach((c) => b.classList.remove(c));
});

// Part D: one tap of thanks to the writer (partials/thanks). In place, no reload; a guest's choice is kept on the phone.
document.querySelectorAll('[data-thanks]').forEach((box) => {
    const msg = box.querySelector('[data-thanks-msg]'), said = msg?.textContent, guest = box.dataset.guest;
    const show = (kind) => box.querySelectorAll('button[data-thanks-kind]').forEach((b) => {
        const on = kind === b.dataset.thanksKind;
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
        ['bg-red', 'text-white', 'border-red'].forEach((c) => b.classList.toggle(c, on));
        ['bg-white', 'border-navy', 'text-navy'].forEach((c) => b.classList.toggle(c, !on));
    });
    if (guest) { try { const k = localStorage.getItem('hp-thanks-' + guest); if (k) { show(k); if (msg) msg.hidden = false; } } catch (x) { /* private window */ } }
    box.querySelectorAll('form').forEach((form) => form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = form.querySelector('button');
        btn.disabled = true;
        try {
            const tok = (await hpFreshToken()) || form.querySelector('[name=_token]').value;
            const r = await fetch(form.action, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': tok }, body: new FormData(form) });
            const d = await r.json().catch(() => ({}));
            if (r.status === 429) { if (msg) { msg.textContent = d.message || ''; msg.hidden = false; } return; }
            if (!r.ok) { form.submit(); return; }
            show(d.kind);
            if (msg) { msg.textContent = said; msg.hidden = !d.on; }
            if (guest) { try { d.kind ? localStorage.setItem('hp-thanks-' + guest, d.kind) : localStorage.removeItem('hp-thanks-' + guest); } catch (x) { /* private window */ } }
        } catch (err) { form.submit(); } finally { btn.disabled = false; }
    }));
});

// Like / save / follow without a page reload (D64). Without JavaScript the forms post normally.
document.querySelectorAll('form[data-toggle]').forEach((form) => {
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = form.querySelector('button');
        btn.disabled = true;
        try {
            const tok = (await hpFreshToken()) || form.querySelector('[name=_token]').value;   // a cached guest page carries no token of its own
            const r = await fetch(form.action, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': tok }, body: form.dataset.toggle === 'feel' ? new FormData(form) : undefined });
            if (r.status === 429 && form.dataset.guest) {   // D252: too many answers from one network today
                const j = await r.json().catch(() => ({}));
                const t = document.querySelector('[data-feel-thanks]');
                if (t) { t.textContent = j.message || ''; t.hidden = false; }
                return;
            }
            if (!r.ok) { form.submit(); return; }
            const d = await r.json();
            if (form.dataset.guest) { try { d.feeling ? localStorage.setItem('hp-feel-' + form.dataset.guest, d.feeling) : localStorage.removeItem('hp-feel-' + form.dataset.guest); } catch (x) { /* private window */ } }
            if (form.dataset.toggle !== 'feel') btn.setAttribute('aria-pressed', d.on ? 'true' : 'false');
            const kind = form.dataset.toggle;
            if (kind === 'feel') {   // D231: one of five; the others in the row are switched off and every count refreshed
                const bn = (n) => (n ? new Intl.NumberFormat(hpEn ? 'en' : 'bn-BD').format(n) : '');
                const total = Object.values(d.counts || {}).reduce((a, n) => a + (n || 0), 0);   // D356: no counts until 5 answers in all
                form.closest('[data-feelings]').querySelectorAll('button[data-feeling]').forEach((b) => {
                    const on = d.feeling === b.dataset.feeling;
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                    ['bg-red', 'text-white', 'border-red'].forEach((c) => b.classList.toggle(c, on));
                    ['bg-white', 'border-navy'].forEach((c) => b.classList.toggle(c, !on));
                    b.querySelector('[data-count]').textContent = total >= 5 ? bn((d.counts || {})[b.dataset.feeling]) : '';
                });
                window.hpAfterFeel?.(d, total);   // D356: one sentence, and the comment box opens with a question
            } else if (kind === 'like') {
                btn.classList.toggle('bg-red', d.on); btn.classList.toggle('text-white', d.on); btn.classList.toggle('border-red', d.on);
                btn.querySelector('[aria-hidden]').textContent = d.on ? '♥' : '♡';
                const c = btn.querySelector('[data-count]');
                if (c) c.textContent = d.count ? new Intl.NumberFormat('bn-BD').format(d.count) : '';
            } else {
                (btn.querySelector('[data-label]') || btn).textContent = d.on ? btn.dataset.on : btn.dataset.off;
                if (kind === 'save') {
                    // C3: the side rail and the buttons under the piece say the same
                    [...document.querySelectorAll('form[data-toggle="save"]')].filter((f) => f.action === form.action).forEach((f) => {
                        const b = f.querySelector('button');
                        (b.querySelector('[data-label]') || b).textContent = d.on ? b.dataset.on : b.dataset.off;   // D369: the reading toolbar keeps its icon
                        b.setAttribute('aria-pressed', d.on ? 'true' : 'false');
                        b.classList.toggle('bg-navy', d.on); b.classList.toggle('text-white', d.on); b.classList.toggle('bg-white', !d.on);
                    });
                    hpOffline(d.on ? { type: 'keep', urls: [location.pathname] } : { type: 'drop', url: location.pathname });   // "পরে পড়ব" offline
                }
                if (kind === 'follow') {
                    btn.classList.toggle('bg-red', !d.on); btn.classList.toggle('text-white', !d.on); btn.classList.toggle('border-2', d.on); btn.classList.toggle('border-navy', d.on);
                }
            }
        } catch (err) { form.submit(); } finally { btn.disabled = false; }
    });
});

// Pages for guests can come from the shared cache (D65), so their form token may be someone else's
// (or none). As soon as a visitor touches a form, fetch their own token and put it in every form.
let hpToken = null;
let hpTokenReady = null;
const hpFreshToken = () => hpTokenReady ??= fetch('/csrf-token', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
    .then((r) => r.json()).then((d) => {
        hpToken = d.token;
        document.querySelectorAll('input[name="_token"]').forEach((i) => { i.value = d.token; });
        document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', d.token);
        return d.token;
    }).catch(() => null);
const hpIsPostForm = (el) => el?.closest?.('form[method="POST"], form[method="post"]');
['focusin', 'pointerdown', 'keydown'].forEach((t) => document.addEventListener(t, (e) => { if (hpIsPostForm(e.target)) hpFreshToken(); }, true));
document.addEventListener('submit', (e) => {
    const f = e.target;
    if (hpToken || !(f instanceof HTMLFormElement) || f.method.toLowerCase() !== 'post') return;   // token in place: carry on
    e.preventDefault();
    e.stopImmediatePropagation();
    // Keep the button that was pressed (e.g. "জমা দিন" vs "খসড়া রাখুন"): the form and the server both need it.
    const by = e.submitter && e.submitter.form === f ? e.submitter : undefined;
    hpFreshToken().then(() => (f.requestSubmit ? f.requestSubmit(by) : f.submit()));
}, true);

// Reading progress on a piece (mobile UX review): a thin red bar at the very top.
const progress = document.querySelector('[data-progress]');
const readArticle = document.querySelector('article[data-view], article');
if (progress && readArticle) {
    let ticking = false;
    const update = () => {
        const r = readArticle.getBoundingClientRect();
        const total = r.height - window.innerHeight;
        const done = total > 0 ? Math.min(1, Math.max(0, -r.top / total)) : 0;
        progress.style.scale = `${done} 1`;   // `scale`, not `transform`: the class scale-x-0 sets `scale` (D373)
        ticking = false;
    };
    window.addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    update();
}

// Share (UX review, 2026-11-25): a phone opens its own share sheet, with our share line. A computer never does (its share
// sheet confused readers, and without one the icon silently opened WhatsApp): it goes to the worded buttons under the piece.
const shareBlock = document.querySelector('[data-share-block]');
document.querySelectorAll('[data-share]').forEach((a) => {
    const phone = navigator.share && matchMedia('(pointer: coarse)').matches;
    if (!phone && !shareBlock) return;   // no buttons on this page: the WhatsApp link works as it is
    a.addEventListener('click', (e) => {
        e.preventDefault();
        if (phone) {
            navigator.share({ title: a.dataset.shareTitle || document.title, text: a.dataset.shareText || undefined, url: a.dataset.share }).catch(() => {});
            return;
        }
        shareBlock.scrollIntoView({ behavior: 'smooth', block: 'center' });
        shareBlock.classList.add('shadow-[0_0_0_4px_#2DAAE2]');
        setTimeout(() => shareBlock.classList.remove('shadow-[0_0_0_4px_#2DAAE2]'), 1600);
    });
});

// "দেখান" on password fields (mobile UX review): typing a password on a phone without seeing it is hard.
document.querySelectorAll('input[type="password"]').forEach((input) => {
    const wrap = document.createElement('span');
    wrap.className = 'relative block';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    input.classList.add('pr-24');
    const btn = document.createElement('button');
    btn.type = 'button';
    const en = document.documentElement.lang === 'en';   // D169
    btn.textContent = en ? 'Show' : 'দেখান';
    btn.className = 'absolute right-1 top-1/2 h-11 -translate-y-1/2 rounded-full px-3 text-sm font-bold text-sky-night hover:bg-sky-tint';
    btn.setAttribute('aria-pressed', 'false');
    btn.setAttribute('aria-label', en ? 'Show password' : 'পাসওয়ার্ড দেখান');
    btn.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show ? (en ? 'Hide' : 'লুকান') : (en ? 'Show' : 'দেখান');
        btn.setAttribute('aria-pressed', String(show));
        input.focus();
    });
    wrap.appendChild(btn);
});

// Account pages (owner + UX review).
// Settings: open the card the link names (#profile / #security / #letters), one card open at a time.
const cards = [...document.querySelectorAll('[data-settings-card]')];
if (cards.length) {
    const openFromHash = () => {
        const c = cards.find((x) => '#' + x.id === location.hash);
        if (c) { c.open = true; c.scrollIntoView({ block: 'start' }); }
    };
    cards.forEach((c) => c.addEventListener('toggle', () => { if (c.open) cards.forEach((o) => { if (o !== c) o.open = false; }); }));
    if (location.hash) openFromHash(); else if (document.querySelector('[role="alert"]')) cards[0].open = true;
    window.addEventListener('hashchange', openFromHash);
}
// ⋯ menus: one at a time; tapping elsewhere closes them.
document.addEventListener('click', (e) => {
    document.querySelectorAll('details[data-row-menu][open], details[data-menu][open]').forEach((d) => { if (!d.contains(e.target)) d.open = false; });
});
// Picking an audio file sends it straight away (no second button to find).
document.querySelectorAll('input[data-auto-submit]').forEach((i) => i.addEventListener('change', () => { if (i.files?.length) i.form.requestSubmit ? i.form.requestSubmit() : i.form.submit(); }));
// "আরও দেখুন": add the next 20 rows in place; without JavaScript it is a normal link to the next page.
document.querySelectorAll('a[data-more-rows]').forEach((more) => {
    more.addEventListener('click', async (e) => {
        e.preventDefault();
        const list = document.querySelector('[data-list]');
        more.setAttribute('aria-busy', 'true');
        try {
            const html = await (await fetch(more.href, { credentials: 'same-origin' })).text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            doc.querySelectorAll('[data-list] > [data-row]').forEach((row) => list.appendChild(document.importNode(row, true)));
            const next = doc.querySelector('a[data-more-rows]');
            if (next) { more.href = next.href; more.textContent = next.textContent; } else more.remove();
        } catch { location.href = more.href; }
        more.removeAttribute('aria-busy');
    });
});
// Bottom sheet "বন্ধ" and backdrop close the ⋯ menu.
document.addEventListener('click', (e) => {
    const c = e.target.closest?.('[data-close-menu]');
    if (c) { e.preventDefault(); c.closest('details').open = false; }
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.querySelectorAll('details[data-row-menu][open], details[data-menu][open]').forEach((d) => { d.open = false; });
});
// "পরে পড়ব" works offline: the reading list's pieces are handed to the service worker to keep (D132).
function hpOffline(msg) {
    navigator.serviceWorker?.ready.then((r) => r.active?.postMessage(msg)).catch(() => {});
}
const hpSavedLinks = [...document.querySelectorAll('[data-saved-list] a[href]')].map((a) => new URL(a.href).pathname);
if (hpSavedLinks.length) hpOffline({ type: 'keep', urls: hpSavedLinks });
document.querySelectorAll('[data-saved-list] form[data-undoable]').forEach((f) => f.addEventListener('submit', () => {
    const a = f.closest('[data-row]')?.querySelector('a[href]');
    if (a) hpOffline({ type: 'drop', url: new URL(a.href).pathname });
}));

// One-tap remove with "ফিরিয়ে আনুন" (UX review): the row hides, a small message offers undo for a few seconds.
document.querySelectorAll('form[data-undoable]').forEach((form) => {
    const send = () => fetch(form.action, {
        method: 'POST', credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name=_token]').value },
    }).then((r) => (r.ok ? r.json() : Promise.reject(r.status)));
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const row = form.closest('[data-row]');
        send().then(() => {
            if (row) row.hidden = true;
            document.querySelector('[data-undo-toast]')?.remove();
            const toast = document.createElement('div');
            toast.setAttribute('data-undo-toast', '');
            toast.setAttribute('role', 'status');
            toast.className = 'fixed inset-x-4 bottom-[calc(5rem+env(safe-area-inset-bottom))] z-50 mx-auto flex max-w-md items-center gap-3 rounded-2xl bg-navy px-4 py-3 font-bold text-white shadow-[4px_4px_0_#CB1B32] md:bottom-6';
            // D166: the message stays until the reader does something else (older readers need time), with its own ✕.
            toast.innerHTML = '<span class="flex-1"></span><button type="button" class="h-11 rounded-full bg-paper px-4 text-navy">ফিরিয়ে আনুন</button><button type="button" class="h-11 w-11 rounded-full text-xl" aria-label="বন্ধ করুন">✕</button>';
            toast.querySelector('span').textContent = form.dataset.undoable;
            const [undo, close] = toast.querySelectorAll('button');
            undo.addEventListener('click', () => send().then(() => { if (row) row.hidden = false; toast.remove(); }));
            close.addEventListener('click', () => toast.remove());
            document.body.appendChild(toast);
        }).catch(() => form.submit());
    });
});
// "সব দেখুন" for followed writers: show the rest in place.
document.querySelector('[data-show-follow]')?.addEventListener('click', (e) => {
    e.preventDefault();
    document.querySelectorAll('[data-more-follow]').forEach((li) => { li.hidden = false; });
    e.currentTarget.remove();
});

// ---- D127/D128: Hatpakha as an app -------------------------------------------------------------------
// The service worker lets the site open full screen from the home screen and keeps pieces already read for
// offline reading (never the desk, accounts or forms). /sw.js is served by the app, never cached.
if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}));
}

const hpStandalone = () => window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
// Opening Hatpakha clears the number on its icon and the notifications already seen (D128).
const hpClearBadge = () => {
    if (document.visibilityState !== 'visible') return;
    navigator.clearAppBadge?.().catch(() => {});
    navigator.serviceWorker?.getRegistration().then((r) => r?.getNotifications()).then((list) => list?.forEach((n) => n.close())).catch(() => {});
};
hpClearBadge();
document.addEventListener('visibilitychange', hpClearBadge);
const hpIos = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const hpStore = { get: (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } }, set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) { /* private mode */ } } };

// Chrome's own "install" offer: kept so any "যোগ করুন" button on the page can use it (the box, the footer, /app/).
let hpInstallEvent = null;
const hpInstallButtons = () => document.querySelectorAll('[data-install-now]');
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    hpInstallEvent = e;
    hpInstallButtons().forEach((b) => { if (b.tagName === 'BUTTON') b.hidden = false; });
    document.dispatchEvent(new Event('hp:installable'));
});
const hpInstall = async () => {
    if (!hpInstallEvent) return false;
    const e = hpInstallEvent;
    hpInstallEvent = null;
    e.prompt();
    const { outcome } = await e.userChoice;
    if (outcome !== 'accepted') hpStore.set('hp.install.later', String(Date.now()));
    return true;
};
document.addEventListener('click', async (ev) => {
    const b = ev.target.closest('[data-install-now]');
    if (!b || !hpInstallEvent) return;   // no offer from the browser: the link goes to /app/ with the steps
    ev.preventDefault();
    await hpInstall();
});
// Installed app: ask Chrome to fetch the newest pieces once or twice a day, for offline reading (D132).
if (hpStandalone() && 'serviceWorker' in navigator) {
    navigator.serviceWorker.ready.then(async (reg) => {
        if (!('periodicSync' in reg)) return;
        const perm = await navigator.permissions?.query({ name: 'periodic-background-sync' }).catch(() => null);
        if (perm?.state === 'granted') await reg.periodicSync.register('hp-fresh', { minInterval: 12 * 3600 * 1000 }).catch(() => {});
    }).catch(() => {});
}
if (hpStandalone()) {
    // Inside the app: no "add to phone" buttons; /app/ says it's done.
    document.querySelectorAll('[data-app-badges], [data-app-link]').forEach((el) => { el.hidden = true; });
    document.querySelector('[data-app-installed]')?.removeAttribute('hidden');
}
// D375b: the footer offers only the install button for this device (all three stay when the device is unclear, e.g. a tablet)
(() => {
    const box = document.querySelector('[data-app-badges]');
    if (!box || hpStandalone()) return;
    const mine = hpIos ? 'iphone' : /android/i.test(navigator.userAgent) ? 'android'
        : window.matchMedia('(pointer: fine)').matches ? 'computer' : null;
    if (mine) box.querySelectorAll('[data-app-badge]').forEach((a) => { a.hidden = a.dataset.appBadge !== mine; });
})();
window.addEventListener('appinstalled', () => {
    document.querySelector('[data-install]')?.setAttribute('hidden', '');
    hpInstallButtons().forEach((b) => { if (b.tagName === 'BUTTON') b.hidden = true; });
});

// D453 (owner: "for new users, make a popup to let them know what is there in hatpakha"; UX review): a small welcome
// card for a new browser. Never on the first page opened, never on a piece, a game being played or a form, never while
// another card is up; shown once. Readers who were here before this was built are marked as having seen it.
// D485: the cards that rise from the bottom of the screen (welcome, add to the home screen, the notification ask, "পরে
// পড়ব") are Bengali, so never on an English page; and never on a page with a Print bar fixed at the bottom of a phone
// (.tl-actions, the coloring picture's .cl-actions): a card there covered the Print button.
const hpNoCards = () => hpEn || !!document.querySelector('.tl-actions, .cl-show .cl-actions');
let hpWelcomeDue = false;
(() => {
    const card = document.querySelector('[data-welcome]');
    if (!card || hpNoCards() || hpStore.get('hp.welcome')) return;
    if (Number(hpStore.get('hp.views') || 0) >= 3 || hpStore.get('hp.lastRead') || hpStore.get('hp.read') || hpStandalone()) { hpStore.set('hp.welcome', '1'); return; }
    const views = Number(hpStore.get('hp.w.views') || 0) + 1;
    hpStore.set('hp.w.views', String(views));
    const p = location.pathname;
    if (views < 2 || Number(hpStore.get('hp.w.views') || 0) !== views) return;   // the first page, or a browser that keeps nothing (it would repeat)
    if (document.querySelector('[data-reading]') || /^\/(submit|login|register|forgot-password|account|adda|boi|kolom|app|first-lines)(\/|$)/.test(p) || (p.startsWith('/khela/') && !p.startsWith('/khela/aaj'))) return;
    hpWelcomeDue = true;
    const say = (name, item) => { try { window.gtag?.('event', name, item ? { item } : {}); } catch (e) { /* no analytics */ } };
    const done = (name, item) => { card.hidden = true; hpStore.set('hp.welcome', '1'); say(name, item); };
    setTimeout(() => {
        if (document.querySelector('[data-install]:not([hidden]), [data-push-ask]:not([hidden]), [data-later]:not([hidden]), [data-sheet]:not([hidden]), [data-kolom-dialog]:not([hidden]), [data-badge-dialog]:not([hidden])')) { hpWelcomeDue = false; return; }
        card.hidden = false;
        hpStore.set('hp.welcome', '1');   // once: if ignored, it is gone on the next page
        say('welcome_shown');
    }, 6000);
    card.querySelector('[data-welcome-close]').addEventListener('click', () => done('welcome_dismiss'));
    card.querySelector('[data-welcome-ok]').addEventListener('click', () => done('welcome_dismiss'));
    card.querySelectorAll('[data-welcome-item]').forEach((a) => a.addEventListener('click', () => done('welcome_click', a.dataset.welcomeItem)));
})();

// D453 (UX review): one new thing at a time is marked "নতুন" in the "আরও" sheet, with a dot on its tab, until the reader
// opens the sheet (the dot) or visits the new page (the mark), or the date passes.
(() => {
    const item = document.querySelector('[data-news-item]');
    if (!item) return;
    const id = item.dataset.newsItem;
    if (location.pathname.startsWith(item.dataset.newsPath)) hpStore.set('hp.news', id);
    if (hpStore.get('hp.news') === id || Date.now() > Date.parse(item.dataset.newsUntil + 'T23:59:59+05:30')) return;
    item.querySelector('[data-news-pill]').hidden = false;
    item.addEventListener('click', () => { hpStore.set('hp.news', id); try { window.gtag?.('event', 'news_click', { item: id }); } catch (e) { /* no analytics */ } });
    if (hpStore.get('hp.news.dot') === id) return;
    document.querySelectorAll('[data-sheet-open="more"]').forEach((tab) => {
        const dot = document.createElement('span');
        dot.className = 'absolute left-1/2 top-2.5 ml-2 h-2.5 w-2.5 rounded-full border-2 border-paper bg-red';
        dot.setAttribute('aria-hidden', 'true');
        tab.classList.add('relative');
        tab.appendChild(dot);
        tab.addEventListener('click', () => { dot.remove(); hpStore.set('hp.news.dot', id); }, { once: true });
    });
})();

// "Keep Hatpakha on your phone": phones only, from the third page a reader opens, and not again for 30 days after "পরে".
(() => {
    const box = document.querySelector('[data-install]');
    if (!box || hpNoCards() || hpStandalone() || !window.matchMedia('(max-width: 767px)').matches || location.pathname.startsWith('/app')) return;
    if (hpWelcomeDue) return;   // D453: never together with the welcome card
    // D328: never over a game being played (it covered the অক্ষরজাল grid); the games' hub page may still show it
    if (location.pathname.startsWith('/khela/') && !location.pathname.startsWith('/khela/aaj')) return;
    const views = Number(hpStore.get('hp.views') || 0) + 1;
    hpStore.set('hp.views', String(views));
    const later = Number(hpStore.get('hp.install.later') || 0);
    if (views < 3 || Date.now() - later < 30 * 864e5) return;
    const hide = () => { box.hidden = true; hpStore.set('hp.install.later', String(Date.now())); };
    box.querySelector('[data-install-later]').addEventListener('click', hide);
    box.querySelector('[data-install-ok]').addEventListener('click', hide);
    if (hpIos) {
        // Safari has no install button: show the steps instead (other iPhone browsers rarely can).
        if (!/safari/i.test(navigator.userAgent) || /crios|fxios|edgios/i.test(navigator.userAgent)) return;
        box.querySelector('[data-install-android]').hidden = true;
        box.querySelector('[data-install-ios]').hidden = false;
        box.querySelector('[data-install-go]').hidden = true;
        box.querySelector('[data-install-ok]').hidden = false;
        box.hidden = false;
        return;
    }
    const show = () => { box.hidden = false; };
    if (hpInstallEvent) show(); else document.addEventListener('hp:installable', show, { once: true });
    box.querySelector('[data-install-go]').addEventListener('click', () => { box.hidden = true; hpInstall(); });
})();

// Phone notifications (D128): any [data-push-topic] button turns one topic on or off for this browser,
// with or without an account ("account" = the signed-in reader's follows; "daily"; "serial:N"; "author:N").
const hpPush = (() => {
    const keyMeta = document.querySelector('meta[name="hp-push-key"]');
    const supported = !!keyMeta && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
    const post = async (path, body) => {
        const token = await hpFreshToken();
        const r = await fetch(path, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token || '' }, body: JSON.stringify(body || {}) });
        return r.ok ? r.json() : Promise.reject(r.status);
    };
    const key = () => {
        const s = keyMeta.content.replace(/-/g, '+').replace(/_/g, '/');
        return Uint8Array.from(atob(s + '='.repeat((4 - (s.length % 4)) % 4)), (c) => c.charCodeAt(0));
    };
    const subscription = async () => (await navigator.serviceWorker.ready).pushManager.getSubscription();
    /** Ask permission (needs a tap) and turn these topics on. Returns the browser's topics, or null if not allowed. */
    const on = async (add) => {
        if ((await Notification.requestPermission()) !== 'granted') return null;
        const sub = (await subscription()) || await (await navigator.serviceWorker.ready).pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key() });
        return (await post('/push/', { ...sub.toJSON(), add })).topics || [];
    };
    const off = async (topic) => {
        const sub = await subscription();
        if (!sub) return [];
        const topics = (await post('/push/off/', { endpoint: sub.endpoint, topics: [topic] })).topics || [];
        if (!topics.length) await sub.unsubscribe().catch(() => {});
        return topics;
    };
    const state = async () => {
        const sub = await subscription();
        return sub ? ((await post('/push/state/', { endpoint: sub.endpoint }).catch(() => ({ topics: [] }))).topics || []) : [];
    };
    return { supported, post, subscription, on, off, state };
})();

(() => {
    const buttons = [...document.querySelectorAll('[data-push-topic]')];
    if (!buttons.length || !document.querySelector('meta[name="hp-push-key"]')) return;
    const note = (sel, show) => document.querySelectorAll(sel).forEach((el) => { el.hidden = !show; });
    if (!hpPush.supported) {
        if (hpIos && !hpStandalone()) {
            // iPhone: notifications only after "Add to Home Screen". The button shows the way.
            buttons.forEach((b) => { b.hidden = false; b.addEventListener('click', () => { location.href = '/app/#iphone'; }); });
            note('[data-push-ios]', true);
        } else {
            note('[data-push-unsupported]', true);
        }
        return;
    }
    let topics = [];
    const testBtn = document.querySelector('[data-push-test]');
    const status = document.querySelector('[data-push-status]');
    const say = (t) => { if (status) status.textContent = t; };
    const paint = () => {
        buttons.forEach((b) => {
            const onNow = topics.includes(b.dataset.pushTopic);
            b.textContent = onNow ? b.dataset.on : b.dataset.off;
            b.setAttribute('aria-pressed', onNow ? 'true' : 'false');
            b.hidden = false;
            b.disabled = false;
        });
        if (testBtn) testBtn.hidden = !topics.length;
        if (Notification.permission === 'denied') say('এই ব্রাউজারে আগে "না" বলা আছে। ব্রাউজারের সেটিংসে hatpakha.com-এর Notifications চালু করে আবার আসুন।');
        else say(topics.length ? '✓ এই ফোনে খবর চালু আছে।' : 'এই ফোনে এখন বন্ধ।');
    };
    document.addEventListener('hp:push', (e) => { topics = e.detail; paint(); });
    buttons.forEach((b) => b.addEventListener('click', async () => {
        const topic = b.dataset.pushTopic;
        b.disabled = true;
        try {
            const r = topics.includes(topic) ? await hpPush.off(topic) : await hpPush.on([topic]);
            if (r) topics = r;
            paint();
        } catch (e) {
            b.disabled = false;
            say('এখন চালু করা গেল না। একটু পরে আবার চেষ্টা করুন।');
        }
    }));
    testBtn?.addEventListener('click', async () => {
        testBtn.disabled = true;
        const sub = await hpPush.subscription();
        const r = sub ? await hpPush.post('/push/test/', { endpoint: sub.endpoint }).catch(() => ({ ok: false })) : { ok: false };
        say(r.ok ? '✓ পাঠানো হল। কয়েক সেকেন্ডের মধ্যে খবরটি আসার কথা।' : 'পাঠানো গেল না। বন্ধ করে আবার চালু করে দেখুন।');
        testBtn.disabled = false;
    });
    hpPush.state().then((t) => { topics = t; paint(); }).catch(() => paint());
})();

// Asking about phone notifications, with our own small box first (the browser's own question comes only after a
// "yes" here, so a "no" costs nothing). When it is shown:
//   - right after adding Hatpakha to the phone, or on its first opening from the home screen (D128);
//   - D440, in an ordinary browser that can take notifications: on an episode of a running serial once the reader is
//     most of the way down ("tell me when the next episode is out"), or on any piece from the second one they read.
// "এখন না" is asked again once, after 30 days; a "yes", a browser-level "no", or two "এখন না" end it for good.
(() => {
    const box = document.querySelector('[data-push-ask]');
    if (!box || hpNoCards() || !hpPush.supported || window.hpBot) return;
    const DAY = 86400000;
    const asked = () => { try { return JSON.parse(hpStore.get('hp.push.ask') || '{}'); } catch (e) { return {}; } };
    const old = hpStore.get('hp.push.asked');   // the answer kept before D440
    const done = () => {
        if (Notification.permission !== 'default' || old === 'yes') return true;
        const a = asked();
        return a.yes || (a.no || (old === 'no' ? 1 : 0)) >= 2 || (a.at && Date.now() - a.at < 30 * DAY);
    };
    let topics = ['daily'];
    let okText = '✓ চালু হল। সন্ধ্যায় নতুন লেখা থাকলে খবর আসবে।';
    const show = async (serial) => {
        if (!box.hidden || done() || (await hpPush.state()).length) return;
        if (serial) {
            topics = ['serial:' + serial.id];
            box.querySelector('[data-push-ask-h]').textContent = '🔔 পরের পর্ব বেরোলে ফোনে জানাব?';
            box.querySelector('[data-push-ask-p]').textContent = '“' + serial.title + '”-এর নতুন পর্ব বেরোলে একটি খবর, আর কিছু নয়। ছুঁয়ে দিলেই পর্ব খুলবে। যে-কোনো সময় বন্ধ করা যায়।';
            okText = '✓ চালু হল। নতুন পর্ব বেরোলে খবর আসবে।';
        }
        document.querySelector('[data-install]')?.setAttribute('hidden', '');
        box.hidden = false;
    };
    box.querySelector('[data-push-ask-no]').addEventListener('click', () => {
        const a = asked();
        hpStore.set('hp.push.ask', JSON.stringify({ no: (a.no || (old === 'no' ? 1 : 0)) + 1, at: Date.now() }));
        box.hidden = true;
    });
    box.querySelector('[data-push-ask-yes]').addEventListener('click', async (e) => {
        e.currentTarget.disabled = true;
        hpStore.set('hp.push.ask', JSON.stringify({ yes: 1, at: Date.now() }));
        const got = await hpPush.on(box.hasAttribute('data-account') ? [...topics, 'account'] : topics).catch(() => null);
        box.querySelector('[data-push-ask-msg]').textContent = got ? okText : 'চালু হল না। পরে "ফোনে হাতপাখা" পাতা থেকে চালু করতে পারবেন।';
        if (got) document.dispatchEvent(new CustomEvent('hp:push', { detail: got }));
        setTimeout(() => { box.hidden = true; }, 2500);
    });
    window.addEventListener('appinstalled', () => setTimeout(show, 800));
    if (hpStandalone()) setTimeout(show, 1500);

    const article = document.querySelector('article[data-view]');
    if (!article || done()) return;
    const serial = article.dataset.pushSerial ? { id: article.dataset.pushSerial, title: article.dataset.pushSerialTitle || '' } : null;
    let seen = [];
    try { seen = JSON.parse(hpStore.get('hp.push.read') || '[]'); } catch (e) { seen = []; }
    if (!seen.includes(article.dataset.view)) { seen = [...seen, article.dataset.view].slice(-5); hpStore.set('hp.push.read', JSON.stringify(seen)); }
    if (!serial && seen.length < 2) return;
    const onScroll = () => {
        const r = article.getBoundingClientRect();
        if (r.height < 200 || (window.innerHeight - r.top) / r.height < 0.7) return;
        window.removeEventListener('scroll', onScroll);
        show(serial);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
})();

// D440: a piece marked "পরে পড়ব" on a notification (kept by the service worker in a list only this browser holds) is
// offered once on the next page; opening it or closing the bar takes it off the list.
(() => {
    const bar = document.querySelector('[data-later]');
    if (!bar || hpNoCards() || !('caches' in window)) return;
    const KEY = '/__later';
    (async () => {
        const cache = await caches.open('hp-later-v1');
        const hit = await cache.match(KEY);
        const list = hit ? await hit.json().catch(() => []) : [];
        const item = Array.isArray(list) ? list.find((x) => x && typeof x.url === 'string' && x.url.startsWith(location.origin + '/')) : null;
        const drop = (url) => cache.put(KEY, new Response(JSON.stringify(list.filter((x) => x && x.url !== url)), { headers: { 'Content-Type': 'application/json' } }));
        if (!item) return;
        if (item.url === location.origin + location.pathname) { drop(item.url); return; }   // already reading it
        bar.querySelector('[data-later-link]').href = item.url;
        bar.querySelector('[data-later-title]').textContent = item.title || 'একটি লেখা';
        bar.querySelector('[data-later-link]').addEventListener('click', () => { drop(item.url); });
        bar.querySelector('[data-later-close]').addEventListener('click', () => { drop(item.url); bar.hidden = true; });
        if (document.querySelector('[data-push-ask]:not([hidden]), [data-install]:not([hidden])')) return;
        bar.hidden = false;
    })().catch(() => {});
})();

// D166, D369: the phone's bottom-bar sheets (পড়ুন, লিখুন, আরও). One open at a time. Each closes with ✕, the dim area,
// Esc, its tab again, or the phone's back button (opening adds a history step, so back closes the sheet, not the page).
// The centre "লিখুন" is a real link to the form: without this script it simply opens the form.
(() => {
    const sheets = new Map([...document.querySelectorAll('[data-sheet]')].map((el) => [el.dataset.sheet, el]));
    if (!sheets.size) return;
    let current = null;
    let opener = null;
    const panelOf = (el) => el.querySelector('[role=dialog]');
    const openersOf = (name) => document.querySelectorAll(`[data-sheet-open="${name}"]`);
    const show = (name, from) => {
        const el = sheets.get(name);
        if (!el) return;
        if (current === name) { hide(false); return; }
        const switching = !!current;
        if (current) hide(true, true);
        current = name;
        opener = from;
        el.hidden = false;
        const sc = panelOf(el).querySelector('.overflow-y-auto');
        if (sc) { try { sc.scrollTop = Number(sessionStorage.getItem('hp.sheet.' + name) || 0); } catch (e) { /* storage off */ } }   // the আরও menu opens where it was left
        openersOf(name).forEach((b) => b.setAttribute('aria-expanded', 'true'));
        document.documentElement.style.overflow = 'hidden';
        document.querySelectorAll('[data-install]').forEach((i) => { i.dataset.wasHidden = i.hidden ? '1' : ''; i.hidden = true; });
        // switching from one sheet to another replaces the step instead of adding a second one
        history[switching ? 'replaceState' : 'pushState']({ ...(history.state || {}), hpSheet: name }, '');
        panelOf(el).querySelector('[data-sheet-close]:not([tabindex="-1"])')?.focus();
    };
    const hide = (fromHistory, keepStep) => {
        if (!current) return;
        const el = sheets.get(current);
        const sc = panelOf(el).querySelector('.overflow-y-auto');
        if (sc) { try { sessionStorage.setItem('hp.sheet.' + current, String(Math.round(sc.scrollTop))); } catch (e) { /* storage off */ } }
        el.hidden = true;
        openersOf(current).forEach((b) => b.setAttribute('aria-expanded', 'false'));
        current = null;
        document.documentElement.style.overflow = '';
        document.querySelectorAll('[data-install]').forEach((i) => { if (i.dataset.wasHidden === '') i.hidden = false; });
        if (!fromHistory && !keepStep && history.state && history.state.hpSheet) history.back();
        opener?.focus();
    };
    document.querySelectorAll('[data-sheet-open]').forEach((b) => b.addEventListener('click', (e) => {
        if (e.metaKey || e.ctrlKey || e.shiftKey) return;
        e.preventDefault();
        show(b.dataset.sheetOpen, b);
    }));
    sheets.forEach((el) => {
        el.querySelectorAll('[data-sheet-close]').forEach((b) => b.addEventListener('click', () => hide(false)));
        // Swipe down to close (UX review): only when the list is at its top, so scrolling the list still works.
        const panel = panelOf(el);
        const sc = panel.querySelector('.overflow-y-auto');
        let y0 = null;
        let dy = 0;
        panel.addEventListener('touchstart', (e) => { y0 = (!sc || sc.scrollTop <= 0 || !sc.contains(e.target)) ? e.touches[0].clientY : null; dy = 0; }, { passive: true });
        panel.addEventListener('touchmove', (e) => {
            if (y0 === null) return;
            dy = e.touches[0].clientY - y0;
            if (dy > 0) panel.style.transform = `translateY(${dy}px)`;
        }, { passive: true });
        panel.addEventListener('touchend', () => {
            panel.style.transform = '';
            if (y0 !== null && dy > 90) hide(false);
            y0 = null;
        });
        // Following a link inside a sheet: first take back the history step the sheet added, then go (so "back" on
        // the next page returns to this page, not to this page with the sheet).
        panelOf(el).addEventListener('click', (e) => {
            const a = e.target.closest('a[href]');
            if (!a || e.metaKey || e.ctrlKey || e.shiftKey || !(history.state && history.state.hpSheet)) return;
            e.preventDefault();
            try { sessionStorage.setItem('hp.sheet.' + el.dataset.sheet, String(Math.round(sc?.scrollTop || 0))); } catch (x) { /* storage off */ }
            current = null;
            addEventListener('popstate', () => location.assign(a.href), { once: true });
            history.back();
        });
    });
    addEventListener('popstate', () => { if (current) hide(true); });
    addEventListener('keydown', (e) => {
        if (!current) return;
        if (e.key === 'Escape') hide(false);
        if (e.key === 'Tab') {
            const f = [...panelOf(sheets.get(current)).querySelectorAll('a[href], button, input, summary, [tabindex]:not([tabindex="-1"])')].filter((x) => x.offsetParent !== null);
            if (!f.length) return;
            if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
            else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
        }
    });
})();

// D379 (UX review): a tool form's empty or wrong date says so in Bengali, not in the browser's English bubble
document.querySelectorAll('form[data-bn-required]').forEach((f) => f.querySelectorAll('input[required], input[min]').forEach((i) => {
    i.addEventListener('invalid', () => i.setCustomValidity(i.validity.valueMissing ? (i.type === 'date' ? 'তারিখটা বেছে নিন।' : 'এই ঘরটা ভরুন।') : 'ঠিক মাপের সংখ্যা বা তারিখ দিন।'));
    i.addEventListener('input', () => i.setCustomValidity(''));
}));

// D379 (UX review): on a tool page, while the phone keyboard is up, the bottom menu steps aside so the box being typed in has room
(() => {
    const nav = document.querySelector('[data-bottom-nav]');
    if (!nav || !document.querySelector('[data-tool]')) return;
    const small = matchMedia('(max-width: 767px)');
    const typing = (t) => t?.matches?.('textarea, input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]):not([type="date"]), select') && t.closest('[data-tool]');
    document.addEventListener('focusin', (e) => { if (small.matches && typing(e.target)) { nav.style.translate = '0 110%'; nav.inert = true; } });
    document.addEventListener('focusout', (e) => { if (typing(e.target)) { nav.style.translate = ''; nav.inert = false; } });
})();

// D166: "লিংক কপি" (the writer page's address): copy, then say so on the button.
document.querySelectorAll('[data-copy]').forEach((b) => b.addEventListener('click', () => {
    const done = () => { const t = b.textContent; b.textContent = b.dataset.copied || '✓'; setTimeout(() => { b.textContent = t; }, 2500); };
    if (navigator.clipboard) navigator.clipboard.writeText(b.dataset.copy).then(done).catch(() => {});
}));

// D173 (owner): "share this line". A reader selects a line in a piece; we draw a Hatpakha quote card on a canvas
// (plain canvas text, so it works on iPhones too) and hand it to the phone's share sheet, or download it.
(() => {
    const article = document.querySelector('article[data-quote-url]');
    const pill = document.querySelector('[data-quote-pill]');
    const dialog = document.querySelector('[data-quote-dialog]');
    if (!article || !pill || !dialog) return;
    const canvas = dialog.querySelector('[data-quote-canvas]');
    const msg = dialog.querySelector('[data-quote-msg]');
    const { quoteBy: by, quoteTitle: title, quoteUrl: url } = article.dataset;
    const MAX = 280;
    let quote = '';
    let opener = null;

    const picked = () => {
        const sel = getSelection();
        if (!sel || sel.isCollapsed || !sel.rangeCount) return '';
        const body = sel.getRangeAt(0).commonAncestorContainer;
        const el = body.nodeType === 1 ? body : body.parentElement;
        if (!el || !el.closest('.prose-bn, .poem-bn') || !article.contains(el)) return '';
        const text = sel.toString().replace(/[ \t ]+/g, ' ').replace(/\s*\n\s*/g, '\n').trim();
        if (text.length > MAX) return 'long';
        return text.length >= 8 ? text : '';
    };
    const label = pill.innerHTML;
    let timer;
    document.addEventListener('selectionchange', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            if (!dialog.hidden) return;
            const p = picked();
            pill.hidden = !p;
            if (keep) { keep.hidden = !p || p === 'long'; if (!keep.hidden && keep.dataset.label) keep.textContent = keep.dataset.label; }
            if (p === 'long') pill.textContent = 'একটু ছোট অংশ বেছে নিন (২-৪ লাইন)'; else pill.innerHTML = label;
        }, 250);
    });

    // C6: "রাখুন" keeps the chosen line in the reader's library (signed-in readers; for guests the pill is a sign-in link)
    const keep = document.querySelector('button[data-keep-pill]') || document.querySelector('a[data-keep-pill]');
    const keepMsg = document.querySelector('[data-keep-msg]');
    keep?.tagName === 'BUTTON' && keep.addEventListener('click', async () => {
        const line = picked();
        if (!line || line === 'long' || keep.disabled) return;
        keep.dataset.label ||= keep.textContent;
        keep.disabled = true;
        const say = (t) => { keep.textContent = t; if (keepMsg) keepMsg.textContent = t; };
        try {
            const body = new FormData();
            body.append('text', line);
            const tok = (await hpFreshToken()) || '';
            const r = await fetch(keep.dataset.keepUrl, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': tok }, body });
            const j = await r.json().catch(() => ({}));
            say(r.ok ? keep.dataset.kept : (j.message || 'রাখা গেল না, আবার চেষ্টা করুন'));
        } catch (e) { say('রাখা গেল না, আবার চেষ্টা করুন'); }
        setTimeout(() => { keep.disabled = false; keep.textContent = keep.dataset.label; keep.hidden = !picked() || picked() === 'long'; }, 2500);
    });

    const wrap = (g, text, width) => {
        const lines = [];
        for (const para of text.split('\n')) {
            let line = '';
            for (const word of para.split(' ')) {
                const next = line ? line + ' ' + word : word;
                if (line && g.measureText(next).width > width) { lines.push(line); line = word; } else line = next;
            }
            lines.push(line);
        }
        return lines;
    };
    const draw = async () => {
        const g = canvas.getContext('2d');
        const W = 1080;
        try {
            await Promise.all([document.fonts.load("600 60px 'Noto Serif Bengali'", quote), document.fonts.load("64px 'Galada'", 'হাতপাখা'), document.fonts.load("700 30px 'Anek Bangla'", by + title)]);
        } catch (e) { /* the system's Bengali font is used */ }
        g.fillStyle = '#FBEBD8'; g.fillRect(0, 0, W, W);
        g.textBaseline = 'alphabetic';
        g.fillStyle = '#CB1B32'; g.font = "64px 'Galada', 'Anek Bangla', sans-serif"; g.fillText('হাতপাখা', 64, 124);
        let size = 68; let lines = [];
        for (; size >= 34; size -= 4) {
            g.font = `600 ${size}px 'Noto Serif Bengali', serif`;
            lines = wrap(g, quote, W - 176);
            if (lines.length * size * 1.5 <= 600) break;
        }
        const lh = size * 1.5;
        let y = 230 + (600 - lines.length * lh) / 2 + size;
        g.fillStyle = '#CB1B32'; g.font = "700 150px 'Noto Serif Bengali', serif"; g.fillText('“', 76, y - size * 0.35);
        g.fillStyle = '#13212C'; g.font = `600 ${size}px 'Noto Serif Bengali', serif`;
        for (const l of lines) { g.fillText(l, 88, y); y += lh; }
        g.fillStyle = '#CB1B32'; g.fillRect(88, 880, W - 176, 4);
        g.fillStyle = '#13212C'; g.font = "700 32px 'Anek Bangla', sans-serif";
        let credit = by ? by + ' · ' + title : title;
        while (g.measureText(credit).width > W - 176 && credit.length > 10) credit = credit.slice(0, -2).trimEnd() + '…';
        g.fillText(credit, 88, 940);
        g.fillStyle = '#4D5A63'; g.font = "600 26px 'Anek Bangla', sans-serif";
        g.fillText('hatpakha.com', 88, 1010);
        const issn = 'ISSN 2321-3035'; g.fillText(issn, W - 88 - g.measureText(issn).width, 1010);
    };
    const text = () => `“${quote.replace(/\n/g, ' / ')}”\n— ${by ? by + ', ' : ''}${title}\n${url}`;
    const file = () => new Promise((ok) => canvas.toBlob((b) => ok(b ? new File([b], 'hatpakha-line.png', { type: 'image/png' }) : null), 'image/png'));
    const close = () => { dialog.hidden = true; document.documentElement.style.overflow = ''; opener?.focus?.(); };

    pill.addEventListener('click', async () => {
        quote = picked();
        if (quote === 'long') return;
        if (!quote) { pill.hidden = true; return; }
        opener = pill; pill.hidden = true; msg.textContent = '';
        dialog.querySelector('[data-quote-wa]').href = 'https://wa.me/?text=' + encodeURIComponent(text());
        dialog.hidden = false; document.documentElement.style.overflow = 'hidden';
        await draw();
        dialog.querySelector('[data-quote-share]').focus();
    });
    dialog.addEventListener('click', (e) => { if (e.target === dialog) close(); });
    dialog.querySelector('[data-quote-close]').addEventListener('click', close);
    addEventListener('keydown', (e) => { if (e.key === 'Escape' && !dialog.hidden) close(); });
    const download = async () => {
        const a = document.createElement('a');
        a.download = 'hatpakha-line.png'; a.href = canvas.toDataURL('image/png'); a.click();
        msg.textContent = 'ছবিটি নামানো হয়েছে। WhatsApp, ফেসবুক বা ইনস্টাগ্রামে দিন।';
    };
    dialog.querySelector('[data-quote-download]').addEventListener('click', download);
    dialog.querySelector('[data-quote-share]').addEventListener('click', async () => {
        const f = await file();
        if (f && navigator.canShare && navigator.canShare({ files: [f] })) {
            try { await navigator.share({ files: [f], text: text() }); } catch (e) { /* closed the sheet */ }
            return;
        }
        if (navigator.share) {
            try { await navigator.share({ text: text(), url }); return; } catch (e) { return; }
        }
        download();
    });
})();

// D180 (owner): share a badge. The medal (our own SVG) and the words are drawn on a canvas, then shared or downloaded.
(() => {
    const dialog = document.querySelector('[data-badge-dialog]');
    if (!dialog) return;
    const canvas = dialog.querySelector('[data-badge-canvas]');
    const msg = dialog.querySelector('[data-badge-msg]');
    let text = '';
    let opener = null;
    const close = () => { dialog.hidden = true; document.documentElement.style.overflow = ''; opener?.focus?.(); };
    const fit = (g, t, max) => { let s = t; while (g.measureText(s).width > max && s.length > 6) s = s.slice(0, -2).trimEnd() + '…'; return s; };
    const draw = async (btn) => {
        const g = canvas.getContext('2d');
        const W = 1080;
        const { name, tier, who, line } = btn.dataset;
        try { await Promise.all([document.fonts.load("800 80px 'Anek Bangla'", name + tier + who + line), document.fonts.load("64px 'Galada'", 'হাতপাখা')]); } catch (e) { /* system font */ }
        g.fillStyle = '#FFFBF4'; g.fillRect(0, 0, W, W);
        g.fillStyle = '#FBEBD8'; g.fillRect(0, 0, W, 520);
        g.textBaseline = 'alphabetic'; g.textAlign = 'left';
        g.fillStyle = '#CB1B32'; g.font = "64px 'Galada', 'Anek Bangla', sans-serif"; g.fillText('হাতপাখা', 64, 124);
        const li = btn.closest('li');
        const svg = (li.querySelector('[data-medal-full]')?.content.querySelector('svg') || li.querySelector('[data-medal] svg')).cloneNode(true);   // the large medal carries the badge's name
        svg.setAttribute('width', '480'); svg.setAttribute('height', '520');
        try {   // the words inside the medal need our font inside the picture too
            const font = await fetch('/fonts/anek-bangla-bengali.woff2').then((r) => r.blob()).then((b) => new Promise((ok) => { const fr = new FileReader(); fr.onload = () => ok(fr.result); fr.readAsDataURL(b); }));
            const latin = await fetch('/fonts/anek-bangla-latin.woff2').then((r) => r.blob()).then((b) => new Promise((ok) => { const fr = new FileReader(); fr.onload = () => ok(fr.result); fr.readAsDataURL(b); }));
            const style = document.createElementNS('http://www.w3.org/2000/svg', 'style');
            style.textContent = `@font-face{font-family:'Anek Bangla';font-weight:400 800;src:url(${font}) format('woff2');unicode-range:U+0980-09FF,U+200C-200D,U+25CC}@font-face{font-family:'Anek Bangla';font-weight:400 800;src:url(${latin}) format('woff2')}`;
            svg.insertBefore(style, svg.firstChild);
        } catch (e) { /* the phone's own Bengali font */ }
        const img = new Image();
        img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(new XMLSerializer().serializeToString(svg));
        try { await img.decode(); await new Promise((r) => setTimeout(r, 120)); g.drawImage(img, (W - 480) / 2, 150, 480, 520); } catch (e) { /* the words alone */ }
        // D181: the medal says which badge; the words under it say what was done, who did it, and the tier
        g.textAlign = 'center'; g.fillStyle = '#13212C';
        g.font = "800 72px 'Anek Bangla', sans-serif"; g.fillText(fit(g, line, W - 140), W / 2, 790);
        if (who) { g.font = "600 46px 'Anek Bangla', sans-serif"; g.fillText(fit(g, who, W - 160), W / 2, 862); }
        g.fillStyle = '#CB1B32'; g.font = "700 44px 'Anek Bangla', sans-serif"; g.fillText(tier, W / 2, who ? 934 : 880);
        g.fillStyle = '#4D5A63'; g.font = "600 28px 'Anek Bangla', sans-serif";
        g.textAlign = 'left'; g.fillText('hatpakha.com', 64, 1024);
        g.textAlign = 'right'; g.fillText('ISSN 2321-3035', W - 64, 1024);
        g.textAlign = 'left';
    };
    document.querySelectorAll('[data-badge-share]').forEach((btn) => btn.addEventListener('click', async () => {
        opener = btn; msg.textContent = '';
        text = msg.dataset.text.replace(':name', btn.dataset.name).replace(':tier', btn.dataset.tierName) + '\n' + btn.dataset.line + '\n' + msg.dataset.url;
        dialog.querySelector('[data-badge-wa]').href = 'https://wa.me/?text=' + encodeURIComponent(text);
        dialog.hidden = false; document.documentElement.style.overflow = 'hidden';
        await draw(btn);
        dialog.querySelector('[data-badge-send]').focus();
    }));
    dialog.addEventListener('click', (e) => { if (e.target === dialog) close(); });
    dialog.querySelector('[data-badge-close]').addEventListener('click', close);
    addEventListener('keydown', (e) => { if (e.key === 'Escape' && !dialog.hidden) close(); });
    const download = () => {
        const a = document.createElement('a');
        a.download = 'hatpakha-badge.png'; a.href = canvas.toDataURL('image/png'); a.click();
        msg.textContent = msg.dataset.done;
    };
    dialog.querySelector('[data-badge-download]').addEventListener('click', download);
    dialog.querySelector('[data-badge-send]').addEventListener('click', async () => {
        const f = await new Promise((ok) => canvas.toBlob((b) => ok(b ? new File([b], 'hatpakha-badge.png', { type: 'image/png' }) : null), 'image/png'));
        if (f && navigator.canShare && navigator.canShare({ files: [f] })) { try { await navigator.share({ files: [f], text }); } catch (e) { /* closed */ } return; }
        if (navigator.share) { try { await navigator.share({ text }); } catch (e) { /* closed */ } return; }
        download();
    });
})();

// D453 (owner: "more share options, which will share this as a card"): a picked entry of পাঠকের কলম as a picture card.
// Drawn on a canvas in logo colours with our own fonts, then shared with the phone's share sheet, saved, or sent by link.
(() => {
    const dialog = document.querySelector('[data-kolom-dialog]');
    if (!dialog) return;
    const canvas = dialog.querySelector('[data-kolom-canvas]');
    const msg = dialog.querySelector('[data-kolom-msg]');
    let text = '';
    let url = '';
    let opener = null;
    const close = () => { dialog.hidden = true; document.documentElement.style.overflow = ''; opener?.focus?.(); };
    // lines that fit the width: by words, keeping the writer's own line breaks
    const wrap = (g, body, max) => body.split(/\n/).flatMap((para) => {
        const out = [];
        let line = '';
        para.split(/\s+/).filter(Boolean).forEach((w) => {
            const next = line ? line + ' ' + w : w;
            if (g.measureText(next).width > max && line) { out.push(line); line = w; } else line = next;
        });
        out.push(line);
        return out;
    });
    const draw = async ({ theme, body, name }) => {
        const g = canvas.getContext('2d');
        const W = 1080;
        try { await Promise.all([document.fonts.load("600 60px 'Noto Serif Bengali'", body), document.fonts.load("800 48px 'Anek Bangla'", theme + name), document.fonts.load("64px 'Galada'", 'হাতপাখা পাঠকের কলম')]); } catch (e) { /* the phone's own Bengali font */ }
        g.fillStyle = '#13212C'; g.fillRect(0, 0, W, W);
        g.fillStyle = '#CB1B32'; g.fillRect(64, 64, W - 96, W - 96);            // the red offset shadow
        g.fillStyle = '#FFFBF4'; g.fillRect(40, 40, W - 96, W - 96);            // the paper
        g.textBaseline = 'alphabetic'; g.textAlign = 'left';
        g.fillStyle = '#CB1B32'; g.font = "58px 'Galada', 'Anek Bangla', sans-serif"; g.fillText('পাঠকের কলম', 96, 150);
        g.fillStyle = '#13212C'; g.font = "800 40px 'Anek Bangla', sans-serif";
        let th = 'বিষয়: ' + theme;
        while (g.measureText(th).width > W - 250 && th.length > 8) th = th.slice(0, -2).trimEnd() + '…';
        g.fillText(th, 96, 214);
        g.fillStyle = '#CB1B32'; g.font = "800 150px 'Noto Serif Bengali', serif"; g.fillText('“', 88, 370);
        // the largest letters with which the whole entry fits; a very long letter is cut with "…" and the page has the rest
        const top = 330, bottom = 800, width = W - 250;
        let lines = [], size = 68, lh = 0;
        for (const s of [68, 58, 50, 43, 37, 32, 28]) {
            size = s; lh = Math.round(s * 1.62);
            g.font = `600 ${s}px 'Noto Serif Bengali', 'Anek Bangla', serif`;
            lines = wrap(g, body, width);
            if (lines.length * lh <= bottom - top) break;
        }
        const fit = Math.floor((bottom - top) / lh);
        if (lines.length > fit) { lines = lines.slice(0, fit); lines[fit - 1] = lines[fit - 1].replace(/.{0,3}$/u, '…'); }
        g.fillStyle = '#13212C';
        const y0 = top + Math.max(0, (bottom - top - lines.length * lh) / 2) + size;
        lines.forEach((l, i) => g.fillText(l, 130, y0 + i * lh));
        g.font = "800 46px 'Anek Bangla', sans-serif";
        let who = '— ' + name;
        while (g.measureText(who).width > W - 250 && who.length > 8) who = who.slice(0, -2).trimEnd() + '…';
        g.fillText(who, 130, 880);
        g.fillStyle = '#CB1B32'; g.font = "56px 'Galada', 'Anek Bangla', sans-serif"; g.fillText('হাতপাখা', 96, 968);
        g.fillStyle = '#13212C'; g.font = "600 30px 'Anek Bangla', sans-serif"; g.textAlign = 'right'; g.fillText('hatpakha.com/kolom', W - 96, 962);
        g.textAlign = 'left';
    };
    document.querySelectorAll('[data-kolom-share]').forEach((btn) => btn.addEventListener('click', async (e) => {
        e.preventDefault();
        opener = btn; msg.textContent = '';
        const { theme, body, name } = btn.dataset;
        url = btn.dataset.url;
        const flat = body.replace(/\s+/g, ' ');
        text = '“' + (flat.length > 300 ? flat.slice(0, 299) + '…' : flat) + '” — ' + name + '\nহাতপাখার পাঠকের কলম: ' + url;
        dialog.querySelector('[data-kolom-wa]').href = 'https://wa.me/?text=' + encodeURIComponent(text);
        dialog.querySelector('[data-kolom-fb]').href = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url);
        dialog.hidden = false; document.documentElement.style.overflow = 'hidden';
        await draw({ theme, body, name });
        dialog.querySelector('[data-kolom-send]').focus();
    }));
    dialog.addEventListener('click', (e) => { if (e.target === dialog) close(); });
    dialog.querySelector('[data-kolom-close]').addEventListener('click', close);
    addEventListener('keydown', (e) => { if (e.key === 'Escape' && !dialog.hidden) close(); });
    const download = () => {
        const a = document.createElement('a');
        a.download = 'hatpakha-kolom.png'; a.href = canvas.toDataURL('image/png'); a.click();
        msg.textContent = msg.dataset.done;
    };
    dialog.querySelector('[data-kolom-download]').addEventListener('click', download);
    dialog.querySelector('[data-kolom-copy]').addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(url); msg.textContent = msg.dataset.copied; } catch (e) { prompt('', url); }
    });
    dialog.querySelector('[data-kolom-send]').addEventListener('click', async () => {
        const f = await new Promise((ok) => canvas.toBlob((b) => ok(b ? new File([b], 'hatpakha-kolom.png', { type: 'image/png' }) : null), 'image/png'));
        if (f && navigator.canShare && navigator.canShare({ files: [f] })) { try { await navigator.share({ files: [f], text }); } catch (e) { /* closed */ } return; }
        if (navigator.share) { try { await navigator.share({ text }); } catch (e) { /* closed */ } return; }
        download();
    });
})();

// D193, D206: the serial question on the submission form. The new-serial steps show only for that choice; choosing the
// ধারাবাহিক section brings the question into view, so nobody sends an episode as an ordinary piece.
document.querySelectorAll('[data-serial-box]').forEach((box) => {
    const choices = [...box.querySelectorAll('[data-serial-choice]')];
    const fresh = box.querySelector('[data-serial-new]');
    const next = box.querySelector('[data-serial-next]');
    const title = box.closest('form')?.querySelector('input[name="title"]');
    const value = () => (choices.find((c) => c.checked) || {}).value || '';
    const paint = () => {
        const v = value();
        if (fresh) fresh.hidden = v !== 'new';
        if (next) next.hidden = v === '' || v === 'new';
        if (title) title.placeholder = v === '' ? 'লেখার নাম (শিরোনাম)' : 'এই পর্বের নাম';
    };
    choices.forEach((c) => c.addEventListener('change', paint));
    paint();
    const sectionId = box.dataset.serialSection;
    box.closest('form')?.querySelectorAll('input[name="section_id"]').forEach((r) => r.addEventListener('change', () => {
        if (r.checked && r.value === sectionId && value() === '') {
            box.classList.add('border-red');
            box.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    }));
});

// D266: পাঠকের কলম. A live count under the box (words for a six-word story, characters otherwise), and a shared link
// to one entry opens its folded letter.
document.querySelectorAll('[data-kolom-count]').forEach((box) => {
    const out = document.getElementById(box.getAttribute('aria-describedby'));
    const bn = (n) => String(n).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
    const show = () => {
        const text = box.value.trim();
        if (box.dataset.kind === 'six') {
            const words = text ? text.split(/\s+/u).length : 0;
            out.textContent = `${bn(words)}/৬ শব্দ`;
            out.classList.toggle('text-red', words > 6);
        } else {
            const max = Number(box.dataset.max);
            out.textContent = `${bn([...box.value].length)}/${bn(max)} অক্ষর${box.dataset.kind === 'memory' ? ', এক-দুই লাইনে' : ''}`;
        }
    };
    box.addEventListener('input', show);
    if (box.value) show();
});
const hpOpenEntry = () => {
    const id = location.hash.match(/^#(e\d+)$/)?.[1];
    document.getElementById(id ?? '')?.querySelector('details[data-kolom-more]')?.setAttribute('open', '');
};
hpOpenEntry();
window.addEventListener('hashchange', hpOpenEntry);


// C2/C3: text size (three steps) and the night page on a piece, from the "অ অ" panel or the side rail. The choice is kept
// in this browser; the layout's first script applies it before the page draws. Night is only offered, never switched on.
(() => {
    if (!document.querySelector('[data-reading]')) return;
    const root = document.documentElement;
    const theme = document.querySelector('meta[name="theme-color"]');
    const sync = () => {
        const size = root.getAttribute('data-read-size') || '0';
        const night = root.hasAttribute('data-read-night');
        document.querySelectorAll('[data-read-size-set]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.readSizeSet === size ? 'true' : 'false'));
        document.querySelectorAll('[data-read-night-set="toggle"]').forEach((b) => b.setAttribute('aria-pressed', night ? 'true' : 'false'));
        if (theme) theme.content = night ? '#13212C' : '#FFFBF4';
    };
    // Keep the reader's place when the text grows or shrinks: the paragraph at the top of the screen stays there.
    const keepPlace = (change) => {
        const paras = [...document.querySelectorAll('[data-reading] :is(.prose-bn, .poem-bn) > *')];
        const at = paras.find((p) => p.getBoundingClientRect().bottom > 80);
        const before = at ? at.getBoundingClientRect().top : 0;
        change();
        if (at && before > -innerHeight && before < innerHeight) scrollBy(0, at.getBoundingClientRect().top - before);
    };
    const panel = document.getElementById('read-panel');
    const opener = document.querySelector('[data-read-open]');
    const openPanel = (open) => { if (!panel || !opener) return; panel.hidden = !open; opener.setAttribute('aria-expanded', open ? 'true' : 'false'); };
    opener?.addEventListener('click', () => openPanel(panel.hidden));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && panel && !panel.hidden) { openPanel(false); opener.focus(); } });
    document.addEventListener('click', (e) => {
        if (panel && !panel.hidden && !e.target.closest('[data-read-controls]')) openPanel(false);
        const s = e.target.closest('[data-read-size-set]');
        if (s) {
            const v = s.dataset.readSizeSet;
            keepPlace(() => { if (v === '0') root.removeAttribute('data-read-size'); else root.setAttribute('data-read-size', v); });
            hpStore.set('hp.size', v);
            sync();
            return;
        }
        const n = e.target.closest('[data-read-night-set]');
        if (n) {
            const want = n.dataset.readNightSet;
            const on = want === 'toggle' ? !root.hasAttribute('data-read-night') : want === '1';
            root.toggleAttribute('data-read-night', on);
            hpStore.set('hp.night', on ? '1' : '0');
            document.querySelectorAll('[data-night-offer]').forEach((o) => { o.hidden = true; });
            sync();
        }
    });
    // A device set to dark colours: offer the night page (until the reader answers either way)
    const offer = document.querySelector('[data-night-offer]');
    if (offer && hpStore.get('hp.night') === null && window.matchMedia?.('(prefers-color-scheme: dark)').matches) offer.hidden = false;
    sync();

    // C3: the progress ring in the side rail (the same measure as the thin bar at the top)
    const ring = document.querySelector('[data-progress-ring]');
    const pct = document.querySelector('[data-progress-pct]');
    const art = document.querySelector('article[data-reading]');
    if (ring && art) {
        const C = 125.66;
        const bn = new Intl.NumberFormat('bn-BD');
        let busy = false;
        const draw = () => {
            busy = false;
            const r = art.getBoundingClientRect();
            const total = r.height - innerHeight;
            const done = total > 0 ? Math.min(1, Math.max(0, -r.top / total)) : 0;
            ring.style.strokeDashoffset = String(C * (1 - done));
            if (pct) pct.textContent = bn.format(Math.round(done * 100)) + '%';
        };
        addEventListener('scroll', () => { if (!busy) { busy = true; requestAnimationFrame(draw); } }, { passive: true });
        draw();
    }
})();

// C9 (research 2026-11): the sign-in page puts the cursor in the e-mail box on a computer only; on a phone the
// keyboard would jump up and hide the page (and the Google button) before the reader has looked at it.
const focusWide = document.querySelector('[data-focus-wide]');
if (focusWide && window.matchMedia('(min-width: 768px)').matches) {
    focusWide.focus();
}

// Letters left (owner, 2026-11-29: limits people can see). Every text box with a maxlength says how much room is
// left once three quarters is used, in Bengali digits, so nobody is surprised when typing stops.
document.querySelectorAll('textarea[maxlength]').forEach((box) => {
    const max = parseInt(box.getAttribute('maxlength'), 10);
    if (!max || max < 50) return;
    const note = document.createElement('span');
    note.className = 'mt-1 block text-base font-bold text-ink2';
    note.setAttribute('aria-live', 'polite');
    note.hidden = true;
    box.insertAdjacentElement('afterend', note);
    const bn = (n) => String(n).replace(/[0-9]/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
    const en = box.closest('[lang]')?.getAttribute('lang') === 'en';   // D432: the English printables say it in English
    const show = () => {
        const left = max - box.value.length;
        note.hidden = box.value.length < max * 0.75;
        note.textContent = en ? (left > 0 ? `${left} characters left` : 'No room left; please shorten it')
            : (left > 0 ? `আর ${bn(left)} অক্ষর লেখা যাবে` : 'আর লেখা যাবে না; একটু ছোট করুন');
        note.classList.toggle('text-red', left <= Math.max(20, max * 0.05));
    };
    box.addEventListener('input', show);
    show();
});


// D356: the response card right under the last line. Until a feeling is chosen only the five feelings show; after it, one
// sentence in that feeling's own words and the comment box with a question that fits it. Nothing is focused (no keyboard pops
// up); a guest's name field appears once they start typing. Without JavaScript the whole form is simply there.
(() => {
    const card = document.querySelector('[data-reaction-card]');
    if (!card) return;
    const form = card.querySelector('#comment-form');
    const area = form?.querySelector('textarea');
    const show = (sel, on) => card.querySelectorAll(sel).forEach((el) => { el.hidden = !on; });
    const typing = (on) => show('[data-when-typing]', on);
    const open = () => { show('[data-after-feel]', true); show('[data-before-feel]', false); };
    if (card.querySelector('button[data-feeling][aria-pressed="true"]')) card.setAttribute('data-felt', '');   // a guest's earlier answer, from this phone
    const needed = form && (form.querySelector('[role="alert"]') || area?.value.trim() || location.hash === '#comment-form');
    if (card.hasAttribute('data-felt') || needed) open(); else { show('[data-after-feel]', false); show('[data-before-feel]', true); }
    if (!(area?.value.trim() || form?.querySelector('[role="alert"]'))) typing(false);
    area?.addEventListener('focus', () => typing(true));
    area?.addEventListener('input', () => typing(true));
    card.querySelector('[data-open-comment]')?.addEventListener('click', () => { open(); area?.focus(); });
    window.hpAfterFeel = (d, total) => {
        const thanks = card.querySelector('[data-feel-thanks]');
        const btn = d.feeling ? card.querySelector(`button[data-feeling="${d.feeling}"]`) : null;
        if (!btn) { card.removeAttribute('data-felt'); if (thanks) thanks.hidden = true; return; }
        card.setAttribute('data-felt', '');
        const n = (d.counts || {})[d.feeling] || 0;
        const bn = (x) => new Intl.NumberFormat(hpEn ? 'en' : 'bn-BD').format(x);
        const sees = !!card.dataset.writerSees;   // desk pieces and old poets: nobody to tell
        let first;
        let rest = sees ? (hpEn ? ' The writer will be told.' : ' লেখক জানতে পারবেন।') : '';
        if (hpEn) {   // D485: an English piece answers in English
            if (n <= 1) { first = 'You are the first to say so.'; rest = sees ? ' Thank you, the writer will be told.' : ' Thank you!'; }
            else if (total >= 5) first = btn.dataset.said.replace(':n', bn(n)) + ', you among them.';
            else first = 'Thank you!';
        } else if (n <= 1) { first = 'আপনিই প্রথম জানালেন।'; rest = sees ? ' ধন্যবাদ, লেখক জানতে পারবেন।' : ' ধন্যবাদ!'; }
        else if (total >= 5) first = 'আপনিসহ ' + btn.dataset.said.replace(':n', bn(n)) + '।';
        else first = 'ধন্যবাদ!';
        if (thanks) {
            const b = document.createElement('strong');
            b.className = 'font-extrabold';
            b.textContent = first;
            thanks.replaceChildren(b, document.createTextNode(rest));
            thanks.hidden = false;
        }
        const ask = card.querySelector('[data-ask-here]');
        if (ask && btn.dataset.ask) ask.textContent = btn.dataset.ask;
        open();
    };
})();

// D359 "Your name in Bengali": the share card, drawn on a canvas like the quote card (D173); saved or shared from the phone.
(() => {
    const box = document.querySelector('[data-yn-card]');
    if (!box) return;
    const canvas = box.querySelector('[data-yn-canvas]');
    const msg = box.querySelector('[data-yn-msg]');
    const { bn, en, url } = box.dataset;
    const W = 1080;
    const draw = async () => {
        const g = canvas.getContext('2d');
        try {
            await Promise.all([document.fonts.load("700 160px 'Noto Serif Bengali'", bn), document.fonts.load("64px 'Galada'", 'আমার নাম বাংলায়'), document.fonts.load("700 40px 'Anek Bangla'", en + 'হাতপাখা')]);
        } catch (e) { /* the system's Bengali font is used */ }
        g.fillStyle = '#FBEBD8'; g.fillRect(0, 0, W, W);
        // the fan, top right
        const cx = W + 40; const cy = -40; const r = 560;
        for (let a = 0; a < 360; a += 7) {
            g.beginPath(); g.moveTo(cx, cy); g.arc(cx, cy, r, (a * Math.PI) / 180, ((a + 7) * Math.PI) / 180); g.closePath();
            g.fillStyle = (a / 7) % 2 ? '#F08D90' : '#CB1B32'; g.fill();
        }
        for (let a = 0; a < 360; a += 7) {
            g.beginPath(); g.moveTo(cx, cy); g.arc(cx, cy, 200, (a * Math.PI) / 180, ((a + 7) * Math.PI) / 180); g.closePath();
            g.fillStyle = (a / 7) % 2 ? '#FFFBF4' : '#EFC08D'; g.fill();
        }
        g.textBaseline = 'alphabetic';
        g.fillStyle = '#CB1B32'; g.font = "64px 'Galada', 'Anek Bangla', sans-serif"; g.fillText('আমার নাম বাংলায়', 80, 170);
        let size = 200;
        g.fillStyle = '#13212C';
        for (; size > 70; size -= 8) { g.font = `700 ${size}px 'Noto Serif Bengali', serif`; if (g.measureText(bn).width <= W - 160) break; }
        g.fillText(bn, 80, 560);
        g.font = "700 52px 'Anek Bangla', sans-serif";
        let line = en + ', in Bengali';
        while (g.measureText(line).width > W - 160 && line.length > 12) line = line.slice(0, -2);
        g.fillText(line, 84, 680);
        g.fillStyle = '#13212C'; g.fillRect(0, 930, W, 150);
        g.fillStyle = '#FFFBF4'; g.font = "64px 'Galada', 'Anek Bangla', sans-serif"; g.fillText('হাতপাখা', 80, 1030);
        g.font = "600 34px 'Anek Bangla', sans-serif";
        const site = 'hatpakha.com/your-name-in-bengali';
        g.fillText(site, W - 80 - g.measureText(site).width, 1022);
    };
    const file = () => new Promise((ok) => canvas.toBlob((b) => ok(b ? new File([b], 'my-name-in-bengali.png', { type: 'image/png' }) : null), 'image/png'));
    box.querySelector('[data-yn-download]').addEventListener('click', async () => {
        const f = await file();
        if (f && navigator.canShare && navigator.canShare({ files: [f] })) {
            try { await navigator.share({ files: [f], text: `My name in Bengali: ${bn}\n${url}` }); return; } catch (e) { return; }
        }
        const a = document.createElement('a');
        a.download = 'my-name-in-bengali.png'; a.href = canvas.toDataURL('image/png'); a.click();
        msg.textContent = 'Saved. Share it on WhatsApp, Instagram or Facebook.';
    });
    draw();
})();

// D369 (owner, after a UX review): going back, the reading toolbar, sheets that close with a swipe.
// Back: to the previous Hatpakha page when the reader came from one (its scroll position kept), otherwise up to the
// page's parent (a piece → its section or serial; elsewhere → home). location.replace for the parent, so no loop.
(() => {
    const st = history.state || {};
    if (st.hpDepth === undefined) {
        let fromUs = false;
        try { fromUs = !!document.referrer && new URL(document.referrer).origin === location.origin; } catch (e) { /* bad referrer */ }
        let prev = 0;
        try { prev = Number(sessionStorage.getItem('hp.depth') || 0); } catch (e) { /* storage off */ }
        st.hpDepth = fromUs ? prev + 1 : 0;
        try { history.replaceState(st, ''); } catch (e) { /* ignore */ }
    }
    try { sessionStorage.setItem('hp.depth', String(st.hpDepth)); } catch (e) { /* storage off */ }
    if (st.hpDepth > 0) document.querySelectorAll('[data-back-label]').forEach((l) => { l.textContent = 'ফিরুন'; });
    document.addEventListener('click', (e) => {
        const a = e.target.closest('[data-back]');
        if (!a || e.metaKey || e.ctrlKey || e.shiftKey) return;
        e.preventDefault();
        if ((history.state?.hpDepth || 0) > 0) history.back();
        else location.replace(a.dataset.parentUrl || document.querySelector('[data-back][data-parent-url]')?.dataset.parentUrl || '/');
    });
    // The installed app has no browser bar (iPhone has no back at all): a back and a share button in the header.
    if (hpStandalone()) {
        if (location.pathname !== '/') document.querySelectorAll('[data-app-back]').forEach((b) => { b.hidden = false; });
        document.querySelectorAll('[data-app-share]').forEach((b) => {
            b.hidden = false;
            b.addEventListener('click', () => {
                const url = location.origin + location.pathname;
                if (navigator.share) navigator.share({ title: document.title, url }).catch(() => {});
                else navigator.clipboard?.writeText(url);
            });
        });
        // হোম tapped on the home page: to the top and fresh (no pull-to-refresh on iPhone)
        document.querySelector('[data-bottom-nav] a[aria-current="page"]')?.addEventListener('click', (e) => {
            if (location.pathname !== '/') return;
            e.preventDefault();
            scrollTo({ top: 0 });
            location.reload();
        });
    }
})();

// D369: the reading toolbar. Inside the text of a piece (phones) the bottom bar gives way to it; scrolling down hides it,
// a small scroll up or stopping (D373) brings it back; it never shows over an ad (AdSense: nothing floats over an ad); at "সমাপ্ত" the
// bottom bar returns. A guest's unfinished piece is remembered on this device only (for "পড়া চালিয়ে যান").
(() => {
    const bar = document.querySelector('[data-read-bar]');
    const nav = document.querySelector('[data-bottom-nav]');
    const art = document.querySelector('[data-reading]');
    const text = art?.querySelector('.prose-bn, .poem-bn');
    if (!bar || !nav || !text) return;
    const end = art.querySelector('.hp-mark');
    const panel = document.querySelector('[data-read-bar-panel]');
    const sizeBtn = bar.querySelector('[data-read-bar-size-open]');
    const left = bar.querySelector('[data-read-left]');
    const minutes = Number(bar.dataset.minutes || 0);
    const bn = (n) => new Intl.NumberFormat('bn-BD').format(n);
    const small = matchMedia('(max-width: 767px)');
    const still = matchMedia('(prefers-reduced-motion: reduce)');
    let mode = 'nav';
    let hidden = false;
    let lastY = scrollY;
    let acc = 0;
    const closePanel = () => { if (panel && !panel.hidden) { panel.hidden = true; sizeBtn?.setAttribute('aria-expanded', 'false'); } };
    const set = (m, barHidden) => {
        const showBar = m === 'read' && !barHidden;
        if (still.matches) { nav.style.transition = 'none'; bar.style.transition = 'none'; }
        // the CSS `translate` property, not `transform`: the bar's class (translate-y-full) sets `translate`, and an inline
        // transform never undid it, so the toolbar stayed below the screen and a piece had no menu at all (D373)
        nav.style.translate = m === 'nav' ? '' : '0 110%';
        nav.inert = m !== 'nav';
        bar.style.translate = showBar ? '0 0' : '0 110%';
        bar.inert = !showBar;
        if (!showBar) closePanel();
        mode = m;
    };
    const adInBand = () => [...document.querySelectorAll('.hp-ad')].some((a) => {
        const r = a.getBoundingClientRect();
        return r.height > 0 && r.bottom > innerHeight - 96 && r.top < innerHeight;
    });
    const progress = () => {
        const r = text.getBoundingClientRect();
        const span = Math.max(1, r.height - innerHeight * 0.6);
        return Math.min(1, Math.max(0, -r.top / span));
    };
    const remember = (p) => {
        if (bar.dataset.guest === undefined) return;
        try {
            if (p > 0.97) localStorage.removeItem('hp.lastRead');
            else if (p > 0.05) localStorage.setItem('hp.lastRead', JSON.stringify({ u: location.pathname, t: bar.dataset.title, p: Math.round(p * 100), at: Date.now() }));
        } catch (e) { /* private window */ }
    };
    const tick = () => {
        if (!small.matches) { set('nav'); return; }
        const tTop = text.getBoundingClientRect().top;
        const eTop = end ? end.getBoundingClientRect().top : Infinity;
        const inText = tTop < innerHeight * 0.33 && eTop > innerHeight * 0.85;
        const y = scrollY;
        const d = y - lastY;
        lastY = y;
        const p = progress();
        if (left && minutes) left.textContent = p < 0.98 ? (hpEn ? `${Math.max(1, Math.ceil(minutes * (1 - p)))} min left` : `${bn(Math.max(1, Math.ceil(minutes * (1 - p))))} মিনিট বাকি`) : '';
        if (!inText) { acc = 0; hidden = false; set('nav'); return; }
        if (y < 0 || y + innerHeight > document.documentElement.scrollHeight) return;   // iPhone's bounce
        acc = (d > 0) === (acc > 0) ? acc + d : d;
        if (acc > 24) hidden = true;
        if (acc < -48) hidden = false;
        if (bar.contains(document.activeElement) || (panel && !panel.hidden)) hidden = false;
        set('read', hidden || adInBand());
    };
    // D373 (owner: "if I scroll and stop, there is no menu"): when the scrolling stops, the toolbar comes back
    // (still never over an ad: tick() keeps that rule)
    let idle = 0;
    let raf = 0;
    addEventListener('scroll', () => {
        if (!raf) raf = requestAnimationFrame(() => { raf = 0; tick(); });
        clearTimeout(idle);
        idle = setTimeout(() => { hidden = false; acc = 0; tick(); }, 450);
    }, { passive: true });
    addEventListener('resize', tick);
    addEventListener('pagehide', () => remember(progress()));
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') remember(progress()); });
    bar.addEventListener('focusin', () => { if (mode === 'read') set('read', false); });
    sizeBtn?.addEventListener('click', () => {
        if (!panel) return;
        panel.hidden = !panel.hidden;
        sizeBtn.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
    });
    const audioBtn = bar.querySelector('[data-read-audio]');
    const audio = document.querySelector('[data-reading] audio');
    if (audioBtn && audio) {
        const label = audioBtn.querySelector('[data-read-audio-label]');
        const sync = () => { label.textContent = audio.paused ? audioBtn.dataset.play : audioBtn.dataset.pause; };
        audioBtn.addEventListener('click', () => (audio.paused ? audio.play().catch(() => {}) : audio.pause()));
        audio.addEventListener('play', sync);
        audio.addEventListener('pause', sync);
    }
    // a guest's "পড়া চালিয়ে যান" (#resume-N): the signed-in reader's own code above handles theirs
    const rs = location.hash.match(/^#resume-(\d{1,3})$/);
    if (rs && !document.querySelector('[data-read-track]')) {
        const r = text.getBoundingClientRect();
        scrollTo({ top: Math.max(0, scrollY + r.top + (r.height * Math.min(95, +rs[1])) / 100 - innerHeight * 0.6) });
    }
    tick();
})();

// D369: a guest's "পড়া চালিয়ে যান" in the পড়ুন sheet, from this device only.
(() => {
    const slot = document.querySelector('[data-local-resume]');
    if (!slot) return;
    let last = null;
    try { last = JSON.parse(localStorage.getItem('hp.lastRead') || 'null'); } catch (e) { /* none */ }
    if (!last || !last.u || last.u === location.pathname || !/^\/[^/]/.test(last.u) || Date.now() - (last.at || 0) > 30 * 864e5) return;
    slot.href = `${last.u}#resume-${Number(last.p) || 0}`;
    slot.querySelector('[data-local-resume-title]').textContent = String(last.t || '').slice(0, 120);
    slot.querySelector('[data-local-resume-pct]').textContent = new Intl.NumberFormat('bn-BD').format(Number(last.p) || 0);
    slot.hidden = false;
})();
