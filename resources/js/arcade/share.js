/* D494: sharing a result of a খেলাঘর game. Fetched only when a player taps "শেয়ার করুন".
   A picture card drawn on a canvas in the browser, so Bengali letters join correctly (as public/js/hp-my-card.js does):
   the fan, the game, the score, the date, the address; the player's name only if they type it. Spoiler-free words for
   WhatsApp, Facebook and X, a copy button, and the phone's own share sheet where it has one. The link carries the
   score to beat (?c=…) and nothing about the person. Logo palette only. Nothing leaves the phone until its owner shares it. */

const en = (cfg) => cfg.lang === 'en';
const W = 1080, H = 1080, PX = 80;
const FONT = '"Anek Bangla", "Noto Sans Bengali", sans-serif';

const fit = (ctx, text, weight, size, max, min) => { do { ctx.font = `${weight} ${size}px ${FONT}`; size -= 4; } while (ctx.measureText(text).width > max && size > min); };

const draw = async (cv, d) => {
    const ctx = cv.getContext('2d');
    try { await Promise.all(['800 90px "Anek Bangla"', '700 44px "Anek Bangla"'].map((f) => document.fonts?.load(f, d.game + d.score + 'hatpakha.com'))); } catch (e) { /* the device's own letters */ }
    const logo = new Image();
    logo.src = '/images/app/icon-192.png';
    await new Promise((r) => { logo.onload = logo.onerror = r; setTimeout(r, 1500); });
    // the look: earned with stars (free), logo palette only. [ground, fan a, fan b, hub, band, band text, game, text, soft text]
    const L = { pakha: ['#FFFBF4', '#CB1B32', '#F08D90', '#EFC08D', '#13212C', '#FFFBF4', '#CB1B32', '#13212C', '#4D5A63'],
        raat: ['#13212C', '#CB1B32', '#F08D90', '#EFC08D', '#CB1B32', '#FFFFFF', '#FFFFFF', '#FFFFFF', '#FFFFFF'],
        bhor: ['#FBEBD8', '#2DAAE2', '#7CCBEE', '#FFFBF4', '#13212C', '#FFFBF4', '#CB1B32', '#13212C', '#4D5A63'],
        utsob: ['#CB1B32', '#EFC08D', '#FBEBD8', '#13212C', '#13212C', '#FFFBF4', '#FFFFFF', '#FFFFFF', '#FFFFFF'] }[d.look] || null;
    const K = L || ['#FFFBF4', '#CB1B32', '#F08D90', '#EFC08D', '#13212C', '#FFFBF4', '#CB1B32', '#13212C', '#4D5A63'];
    ctx.fillStyle = K[0]; ctx.fillRect(0, 0, W, H);
    // the fan, opening from the corner
    const cx = W + 30, cy = H + 30, R = 470;
    for (let i = 0; i < 26; i++) {
        ctx.beginPath(); ctx.moveTo(cx, cy);
        ctx.arc(cx, cy, R, Math.PI + i * (Math.PI / 2 / 26), Math.PI + (i + 1) * (Math.PI / 2 / 26));
        ctx.closePath(); ctx.fillStyle = i % 2 ? K[2] : K[1]; ctx.fill();
    }
    ctx.beginPath(); ctx.arc(cx, cy, R * 0.3, 0, Math.PI * 2); ctx.fillStyle = K[3]; ctx.fill();
    // the band on top: where this is from
    ctx.fillStyle = K[4]; ctx.fillRect(0, 0, W, 170);
    ctx.fillStyle = K[5]; ctx.textBaseline = 'middle';
    fit(ctx, d.band, 800, 60, W - 2 * PX - 130, 36); ctx.fillText(d.band, PX, 88);
    if (logo.naturalWidth) ctx.drawImage(logo, W - PX - 106, 32, 106, 106);
    ctx.textBaseline = 'alphabetic';
    ctx.fillStyle = K[6]; fit(ctx, d.game, 800, 96, W - 2 * PX, 48); ctx.fillText(d.game, PX, 330);
    if (d.level) { ctx.fillStyle = K[8]; ctx.font = `700 44px ${FONT}`; ctx.fillText(d.level, PX, 400); }
    ctx.fillStyle = K[7]; fit(ctx, d.score, 800, 190, W - 2 * PX - 200, 80); ctx.fillText(d.score, PX, 620);
    ctx.font = `700 50px ${FONT}`; ctx.fillStyle = K[7];
    if (d.line) { fit(ctx, d.line, 700, 50, 620, 30); ctx.fillText(d.line, PX, 710); }
    if (d.name) { ctx.fillStyle = K[6]; fit(ctx, d.name, 800, 60, 600, 34); ctx.fillText(d.name, PX, 810); }
    ctx.fillStyle = K[8]; fit(ctx, d.date, 700, 40, 560, 28); ctx.fillText(d.date, PX, H - 140);
    ctx.fillStyle = K[7]; fit(ctx, d.address, 800, 46, 600, 28); ctx.fillText(d.address, PX, H - 76);
};

export const open = ({ cfg, level, result, t, digits, unit, el, host, looks = [], stars = 0, look = 'raat', setLook = () => {} }) => {
    document.querySelector('.hp-arc-share')?.remove();
    const score = Math.max(0, Math.round(Number(result.score) || 0));
    const link = cfg.url + '?c=' + score;
    const levelLabel = cfg.levels.find((l) => l.key === level)?.label || '';
    // spoiler-free: the score and the day, never the answer; a game may add its own line (result.share), e.g. a grid of squares
    const words = [
        t('হাতপাখার খেলাঘর · ', 'Hatpakha games · ') + cfg.name + (levelLabel ? ' (' + levelLabel + ')' : ''),
        (cfg.kind === 'daily' ? cfg.dayLabel + ' · ' : '') + unit(score),
        result.share || '',
        t('এই স্কোর হারাতে পারবেন?', 'Can you beat this score?'),
    ].filter(Boolean).join('\n');
    const cv = el('canvas', { width: W, height: H, class: 'hp-arc-share-cv', role: 'img', 'aria-label': t('ফলের ছবি-কার্ড', 'A picture card of the result') });
    const name = el('input', { type: 'text', maxlength: 30, class: 'hp-arc-share-name', placeholder: t('নাম লিখলে কার্ডে থাকবে (না লিখলেও চলে)', 'Your name on the card (optional)'), 'aria-label': t('কার্ডে আপনার নাম', 'Your name on the card') });
    const msg = el('p', { class: 'hp-arc-share-msg', role: 'status' });
    const card = () => ({
        band: t('হাতপাখার খেলাঘর', 'Hatpakha games'), game: cfg.name, level: levelLabel, score: unit(score),
        line: result.card || (cfg.kind === 'daily' ? t('আজকের ধাঁধা', 'Today\'s puzzle') : t('আমার স্কোর', 'My score')),
        look, name: name.value.trim(), date: cfg.dayLabel, address: cfg.url.replace(/^https?:\/\//, '').replace(/\/$/, ''),
    });
    let timer = 0;
    name.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => draw(cv, card()), 250); });
    const blob = () => new Promise((res) => cv.toBlob(res, 'image/png'));
    const file = async () => new File([await blob()], 'hatpakha-' + cfg.slug + '.png', { type: 'image/png' });
    const enc = encodeURIComponent;
    const say = (text) => { msg.textContent = text; };
    const buttons = [
        navigator.share ? el('button', { type: 'button', class: 'hp-arc-btn is-main', text: t('শেয়ার করুন', 'Share'), onclick: async () => {
            try {
                const f = await file();
                if (navigator.canShare?.({ files: [f] })) await navigator.share({ files: [f], text: words + '\n' + link });
                else await navigator.share({ text: words, url: link });
            } catch (e) { /* the player closed the sheet */ }
        } }) : null,
        el('a', { class: 'hp-arc-btn', href: 'https://wa.me/?text=' + enc(words + '\n' + link), target: '_blank', rel: 'noopener', text: 'WhatsApp' }),
        el('a', { class: 'hp-arc-btn', href: 'https://www.facebook.com/sharer/sharer.php?u=' + enc(link), target: '_blank', rel: 'noopener', text: 'Facebook' }),
        el('a', { class: 'hp-arc-btn', href: 'https://twitter.com/intent/tweet?text=' + enc(words) + '&url=' + enc(link), target: '_blank', rel: 'noopener', text: 'X' }),
        el('button', { type: 'button', class: 'hp-arc-btn', text: t('লেখাটা কপি করুন', 'Copy the text'), onclick: async () => {
            try { await navigator.clipboard.writeText(words + '\n' + link); say(t('কপি হয়েছে ✓', 'Copied ✓')); } catch (e) { say(words + '\n' + link); }
        } }),
        el('button', { type: 'button', class: 'hp-arc-btn', text: t('ছবিটা নামান', 'Download the picture'), onclick: async () => {
            const a = el('a', { href: URL.createObjectURL(await blob()), download: 'hatpakha-' + cfg.slug + '.png' });
            document.body.append(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 4000);
        } }),
    ];
    // the looks: those earned can be chosen; the next one says how many stars it takes
    const lookRow = looks.length > 1 ? el('div', { class: 'hp-arc-row hp-arc-looks', role: 'group', 'aria-label': t('কার্ডের সাজ', 'Card style') }, looks.map((l) => el('button', {
        type: 'button', class: 'hp-arc-k is-soft', 'aria-pressed': String(l.key === look), disabled: stars < l.need,
        text: (en(cfg) ? l.en : l.bn) + (stars < l.need ? ' · ' + digits(l.need) + '★' : ''),
        onclick: (e) => { look = l.key; setLook(look); lookRow.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b === e.currentTarget))); draw(cv, card()); },
    }))) : null;
    const close = el('button', { type: 'button', class: 'hp-arc-link', text: t('বন্ধ করুন', 'Close'), onclick: () => panel.remove() });
    const panel = el('div', { class: 'hp-arc-share', tabindex: '-1', role: 'group', 'aria-label': t('শেয়ার করুন', 'Share') }, [
        el('h3', { text: t('ফলটা দেখান', 'Show your result') }), cv, lookRow, name, el('div', { class: 'hp-arc-sheet-b' }, buttons), msg, close,
    ]);
    host.append(panel);
    draw(cv, card());
    panel.focus({ preventScroll: true });
    panel.scrollIntoView({ block: 'nearest' });
};
