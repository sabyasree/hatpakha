/* D494, D505: sharing a result of a খেলাঘর game. Fetched when a result sheet opens (so a tap on "শেয়ার করুন" does not wait).
   A picture card drawn on a canvas in the browser, so Bengali letters join correctly (as public/js/hp-my-card.js does):
   the player's name (a member's own name, which they can change or clear; a guest's only if they type one; never an
   invented one), the game, the score struck on a coin, the stars, the day, a challenge and the game's address. The card
   is shown before anything is sent. Spoiler-free words for WhatsApp, Facebook and X, a copy button, and the phone's own
   share sheet where it has one. The link carries the score to beat (?c=…) and nothing about the person. Logo palette
   only. Nothing leaves the phone until its owner shares it; without a connection the panel says so and offers the link. */

const W = 1080, H = 1080, PX = 80;
const FONT = '"Anek Bangla", "Noto Sans Bengali", sans-serif';
const fit = (ctx, text, weight, size, max, min) => { do { ctx.font = `${weight} ${size}px ${FONT}`; size -= 4; } while (ctx.measureText(text).width > max && size > min); };
/* a name is cut by whole letters (a consonant with its signs), never in the middle of one */
const letters = (text, n) => { try { return [...new Intl.Segmenter(undefined, { granularity: 'grapheme' }).segment(text)].slice(0, n).map((s) => s.segment).join(''); } catch (e) { return text.slice(0, n * 2); } };

/* the looks, earned with stars (free), logo palette only; the first is the dark one (the owner: share cards stay dark).
   [ground, rays, coin, coin's number, ribbon, ribbon's words, game's name and stars, words, soft words] */
const LOOK = {
    raat: ['#13212C', '#12304A', '#EFC08D', '#13212C', '#CB1B32', '#FFFFFF', '#EFC08D', '#FFFFFF', '#7CCBEE'],
    pakha: ['#FFFBF4', '#FBEBD8', '#EFC08D', '#13212C', '#CB1B32', '#FFFFFF', '#CB1B32', '#13212C', '#4D5A63'],
    bhor: ['#DDF1FA', '#FFFFFF', '#EFC08D', '#13212C', '#13212C', '#FFFFFF', '#13212C', '#13212C', '#4D5A63'],
    utsob: ['#CB1B32', '#B0162B', '#FBEBD8', '#13212C', '#13212C', '#FFFFFF', '#FFFFFF', '#FFFFFF', '#FFFFFF'],
};

const draw = async (cv, d) => {
    const ctx = cv.getContext('2d');
    try { await Promise.all(['800 90px "Anek Bangla"', '700 44px "Anek Bangla"'].map((f) => document.fonts?.load(f, d.game + d.score + d.name + 'hatpakha.com'))); } catch (e) { /* the device's own letters */ }
    const logo = new Image();
    logo.src = '/images/app/icon-192.png';
    await new Promise((r) => { logo.onload = logo.onerror = r; setTimeout(r, 1500); });
    const K = LOOK[d.look] || LOOK.raat;
    const cx = 300, cy = 610, R = 196;
    ctx.fillStyle = K[0]; ctx.fillRect(0, 0, W, H);
    // the fan's rays behind the coin
    ctx.fillStyle = K[1];
    for (let i = 0; i < 18; i++) { ctx.beginPath(); ctx.moveTo(cx, cy); ctx.arc(cx, cy, 1500, i * Math.PI / 9, i * Math.PI / 9 + Math.PI / 18); ctx.closePath(); ctx.fill(); }
    ctx.textBaseline = 'alphabetic';
    // where this is from
    ctx.fillStyle = K[8]; ctx.font = `800 44px ${FONT}`; ctx.fillText(d.band, PX, 104);
    if (logo.naturalWidth) ctx.drawImage(logo, W - PX - 96, 40, 96, 96);
    // whose result, of which game
    let y = 216;
    if (d.name) { ctx.fillStyle = K[7]; fit(ctx, d.name, 800, 72, W - 2 * PX - 120, 40); ctx.fillText(d.name, PX, y); y += 104; } else y += 40;
    ctx.fillStyle = K[6]; fit(ctx, d.game, 800, d.name ? 84 : 104, W - 2 * PX, 48); ctx.fillText(d.game, PX, y);
    if (d.level) { ctx.fillStyle = K[8]; ctx.font = `700 40px ${FONT}`; ctx.fillText(d.level, PX, y + 58); }
    // the coin: the score struck on it
    ctx.beginPath(); ctx.arc(cx + 10, cy + 12, R, 0, Math.PI * 2); ctx.fillStyle = d.look === 'raat' ? '#2DAAE2' : '#13212C'; ctx.fill();
    ctx.beginPath(); ctx.arc(cx, cy, R, 0, Math.PI * 2); ctx.fillStyle = K[2]; ctx.fill();
    ctx.lineWidth = 6; ctx.strokeStyle = '#13212C'; ctx.stroke();
    ctx.beginPath(); ctx.arc(cx, cy, R - 24, 0, Math.PI * 2); ctx.setLineDash([14, 12]); ctx.lineWidth = 4; ctx.stroke(); ctx.setLineDash([]);
    ctx.fillStyle = K[3]; ctx.textAlign = 'center';
    fit(ctx, d.number, 800, 170, 2 * R - 90, 60); ctx.fillText(d.number, cx, cy + 36);
    fit(ctx, d.unit, 700, 44, 2 * R - 110, 28); ctx.fillText(d.unit, cx, cy + 104);
    ctx.textAlign = 'left';
    // beside it: the stars, a new best, the day
    const x = cx + R + 60;
    let ty = cy - 70;
    if (d.stars) { ctx.fillStyle = K[6]; ctx.font = `800 112px ${FONT}`; ctx.fillText('★'.repeat(d.stars) + '☆'.repeat(3 - d.stars), x, ty); ty += 96; }
    if (d.best) {
        ctx.save(); ctx.translate(x, ty - 56); ctx.rotate(-.05);
        ctx.font = `800 52px ${FONT}`;
        const w = ctx.measureText(d.best).width + 56;
        ctx.fillStyle = K[4]; ctx.beginPath(); ctx.roundRect(0, 0, w, 84, 16); ctx.fill();
        ctx.fillStyle = K[5]; ctx.fillText(d.best, 28, 60);
        ctx.restore(); ty += 110;
    }
    if (d.line) { ctx.fillStyle = K[7]; fit(ctx, d.line, 700, 46, W - x - PX, 28); ctx.fillText(d.line, x, ty); ty += 62; }
    ctx.fillStyle = K[8]; fit(ctx, d.date, 700, 40, W - x - PX, 26); ctx.fillText(d.date, x, ty);
    // the challenge, on a ribbon; then where to play
    ctx.save(); ctx.translate(W / 2, 900); ctx.rotate(-.025);
    ctx.fillStyle = d.look === 'raat' ? '#2DAAE2' : '#13212C'; ctx.beginPath(); ctx.roundRect(-(W - 2 * PX) / 2 + 10, -50, W - 2 * PX, 112, 22); ctx.fill();
    ctx.fillStyle = K[4]; ctx.beginPath(); ctx.roundRect(-(W - 2 * PX) / 2, -62, W - 2 * PX, 112, 22); ctx.fill();
    ctx.fillStyle = K[5]; ctx.textAlign = 'center'; fit(ctx, d.dare, 800, 64, W - 2 * PX - 80, 36); ctx.fillText(d.dare, 0, 16);
    ctx.restore();
    ctx.textAlign = 'center'; ctx.fillStyle = K[7]; fit(ctx, d.address, 800, 42, W - 2 * PX, 26); ctx.fillText(d.address, W / 2, H - 44);
    ctx.textAlign = 'left';
};

export const open = ({ cfg, level, result, t, digits, unit, el, host, looks = [], earned = 0, stars = 0, record = false, look = 'raat', setLook = () => {}, name: given = '', setName = () => {}, opener = null }) => {
    document.querySelector('.hp-arc-share')?.remove();
    const en = cfg.lang === 'en';
    const score = Math.max(0, Math.round(Number(result.score) || 0));
    const link = cfg.url + '?c=' + score;
    const levelLabel = cfg.levels.length > 1 ? cfg.levels.find((l) => l.key === level)?.label || '' : '';
    const dare = t('আমাকে হারাতে পারবেন?', 'Can you beat me?');
    // spoiler-free: the score and the day, never the answer; a game may add its own line (result.share), e.g. a grid of squares
    const words = () => [
        (name.value.trim() ? name.value.trim() + ' · ' : '') + t('হাতপাখার খেলাঘর · ', 'Hatpakha games · ') + cfg.name + (levelLabel ? ' (' + levelLabel + ')' : ''),
        // one number, not two: a game's own line that already says a number ("৭.৯ সেকেন্ডে") stands in place of the shell's score
        [cfg.kind === 'daily' ? cfg.dayLabel : '', [/[0-9০-৯]/.test(result.share || '') ? '' : unit(score), stars ? '★'.repeat(stars) : ''].filter(Boolean).join(' ')].filter(Boolean).join(' · '),
        result.share || '',
        dare,
    ].filter(Boolean).join('\n');
    const cv = el('canvas', { width: W, height: H, class: 'hp-arc-share-cv', role: 'img', 'aria-label': t('ফলের ছবি-কার্ড: পাঠানোর আগে দেখে নিন', 'The picture card of your result: look before you send') });
    const name = el('input', { type: 'text', maxlength: 60, class: 'hp-arc-share-name', value: letters(given, 28), autocomplete: 'nickname', placeholder: t('নাম লিখলে কার্ডে থাকবে (না লিখলেও চলে)', 'Your name on the card (optional)'), 'aria-label': t('কার্ডে আপনার নাম', 'Your name on the card') });
    const msg = el('p', { class: 'hp-arc-share-msg', role: 'status' });
    const [number, ...rest] = unit(score).split(' ');
    const card = () => ({
        band: t('হাতপাখার খেলাঘর', 'Hatpakha games'), game: cfg.name, level: levelLabel, score: unit(score), number, unit: rest.join(' '), stars, best: record ? t('নিজের সেরা!', 'A new best!') : '',
        line: result.card || (cfg.kind === 'daily' ? t('আজকের খেলা', "Today's game") : ''), dare,
        look, name: letters(name.value.trim(), 28), date: cfg.dayLabel, address: cfg.url.replace(/^https?:\/\//, '').replace(/\/$/, ''),
    });
    let timer = 0;
    name.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => { setName(letters(name.value.trim(), 28)); draw(cv, card()); }, 250); });
    const blob = () => new Promise((res) => cv.toBlob(res, 'image/png'));
    const file = async () => new File([await blob()], 'hatpakha-' + cfg.slug + '.png', { type: 'image/png' });
    const enc = encodeURIComponent;
    const tg = (s) => (window.hpTag ? window.hpTag(s) : s);   // D520: the page's hashtags on the last line (partials/share-tags decides them)
    const say = (text, loud) => { msg.textContent = text; msg.classList.toggle('is-loud', Boolean(loud)); if (loud) msg.scrollIntoView({ block: 'nearest' }); };
    /* no connection: said in words, with the link to keep; never a button that does nothing */
    const offline = () => {
        if (navigator.onLine !== false) return false;
        say(t('এখন নেট নেই, তাই পাঠানো গেল না। ছবিটা নামিয়ে রাখুন বা লিংকটা কপি করুন; নেট ফিরলে পাঠান।', 'You are offline, so this could not be sent. Download the picture or copy the link, and send it when you are back online.'), true);
        linkRow.hidden = false;
        return true;
    };
    const copy = async (text, done) => { try { await navigator.clipboard.writeText(text); say(done); } catch (e) { linkRow.hidden = false; linkField.focus(); say(t('কপি করা গেল না: নিচের লিংকটা বেছে নিয়ে কপি করুন।', 'Could not copy: select the link below and copy it.'), true); } };
    const out = (label, href) => el('a', { class: 'hp-arc-btn', href: href(), target: '_blank', rel: 'noopener', text: label, onclick: (e) => { if (offline()) e.preventDefault(); else e.currentTarget.href = href(); } });
    const linkField = el('input', { class: 'hp-arc-share-name', readonly: true, value: link, 'aria-label': t('খেলার লিংক', 'Link to the game'), onfocus: (e) => e.target.select() });
    const linkRow = el('div', { class: 'hp-arc-share-link', hidden: true }, [linkField, el('button', { type: 'button', class: 'hp-arc-btn', text: t('লিংক কপি করুন', 'Copy the link'), onclick: () => copy(link, t('লিংক কপি হয়েছে ✓', 'Link copied ✓')) })]);
    const main = navigator.share ? el('button', { type: 'button', class: 'hp-arc-btn is-main', text: t('ছবিটা শেয়ার করুন', 'Share the picture'), onclick: async () => {
        if (offline()) return;
        try {
            const f = await file();
            if (navigator.canShare?.({ files: [f] })) await navigator.share({ files: [f], text: tg(words() + '\n' + link) });
            else await navigator.share({ text: tg(words()), url: link });
        } catch (e) {
            if (e?.name !== 'AbortError') { linkRow.hidden = false; say(t('শেয়ার করা গেল না। ছবিটা নামিয়ে নিন বা লিংকটা কপি করে পাঠান।', 'Sharing did not work. Download the picture or copy the link and send it yourself.'), true); }
        }
    } }) : null;
    const grid = el('div', { class: 'hp-arc-share-g' }, [
        out('WhatsApp', () => 'https://wa.me/?text=' + enc(tg(words() + '\n' + link))),
        out('Facebook', () => (window.hpTag ? window.hpTag.fb(link) : 'https://www.facebook.com/sharer/sharer.php?u=' + enc(link))),
        out('X', () => (window.hpTag ? window.hpTag.x(words(), link) : 'https://twitter.com/intent/tweet?text=' + enc(words()) + '&url=' + enc(link))),
        el('button', { type: 'button', class: 'hp-arc-btn', text: t('লেখা কপি', 'Copy text'), onclick: () => copy(tg(words() + '\n' + link), t('কপি হয়েছে ✓', 'Copied ✓')) }),
        el('button', { type: 'button', class: 'hp-arc-btn', text: t('ছবি নামান', 'Download'), onclick: async () => {
            const a = el('a', { href: URL.createObjectURL(await blob()), download: 'hatpakha-' + cfg.slug + '.png' });
            document.body.append(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 4000);
            say(t('ছবিটা নামানো হল ✓', 'The picture is saved ✓'));
        } }),
        el('button', { type: 'button', class: 'hp-arc-btn', text: t('লিংক কপি', 'Copy link'), onclick: () => copy(link, t('লিংক কপি হয়েছে ✓', 'Link copied ✓')) }),
    ]);
    // the looks: those earned can be chosen; the next one says how many stars it takes
    const lookRow = looks.length > 1 ? el('div', { class: 'hp-arc-row hp-arc-looks', role: 'group', 'aria-label': t('কার্ডের সাজ', 'Card style') }, looks.map((l) => el('button', {
        type: 'button', class: 'hp-arc-k is-soft', 'aria-pressed': String(l.key === look), disabled: earned < l.need,
        text: (en ? l.en : l.bn) + (earned < l.need ? ' · ' + digits(l.need) + '★' : ''),
        onclick: (e) => { look = l.key; setLook(look); lookRow.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b === e.currentTarget))); draw(cv, card()); },
    }))) : null;
    const shut = () => { panel.remove(); if (opener?.isConnected) opener.focus({ preventScroll: true }); };
    const close = el('button', { type: 'button', class: 'hp-arc-link', text: t('বন্ধ করুন', 'Close'), onclick: shut });
    const panel = el('div', { class: 'hp-arc-share', tabindex: '-1', role: 'region', 'aria-labelledby': 'hp-arc-share-h', onkeydown: (e) => { if (e.key === 'Escape') { e.stopPropagation(); shut(); } } }, [
        el('h3', { id: 'hp-arc-share-h', text: t('এই কার্ডটা যাবে: দেখে নিন', 'This card will go out: have a look') }), cv, name, lookRow, main, grid, msg, linkRow, close,
    ]);
    host.append(panel);
    draw(cv, card());
    panel.focus({ preventScroll: true });
    panel.scrollIntoView({ block: 'nearest' });
    if (navigator.onLine === false) offline();
};
