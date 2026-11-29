// লেখকের ঘর (D337). On the writer's profile: switch the piece and see its lines, search them; copy the short address;
// draw the share pictures in this browser (our own fonts shape Bengali correctly; the server cannot), with the QR
// code from the page. On the writer page: copy the ticked citations, switch them to English.
(function () {
    'use strict';

    // ---- copy anything with data-copy ------------------------------------------------------------------------
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-copy]');
        if (!b) return;
        var text = b.getAttribute('data-copy');
        var done = function () { var old = b.textContent; b.textContent = b.getAttribute('data-done') || '✓'; setTimeout(function () { b.textContent = old; }, 1800); };
        if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, function () {}); else window.prompt('', text);
    });

    // ---- the steps of "লেখকের ঘর সাজান": an address like #pins or #boi opens its card (after a save, or a link)
    function openHash() {
        var id = decodeURIComponent(location.hash.slice(1));
        var el = id && document.getElementById(id);
        var step = el && el.closest('[data-ghor-step]');
        if (!step) return;
        step.open = true;
        el.scrollIntoView({ block: 'start' });
    }
    openHash();
    window.addEventListener('hashchange', openHash);

    // a change not saved yet: say so on the card, and ask before leaving the page (each card saves only itself)
    var unsaved = new Set();
    document.querySelectorAll('[data-ghor-step] form').forEach(function (f) {
        var step = f.closest('[data-ghor-step]');
        var mark = function () { unsaved.add(f); var u = step.querySelector('[data-unsaved]'); if (u) u.classList.remove('hidden'); };
        f.addEventListener('input', mark);
        f.addEventListener('change', mark);
        f.addEventListener('submit', function () { unsaved.clear(); });
    });
    window.addEventListener('beforeunload', function (e) { if (unsaved.size) { e.preventDefault(); e.returnValue = ''; } });

    // ---- the line picker ---------------------------------------------------------------------------------------
    var piece = document.querySelector('[data-ghor-piece]');
    var list = document.querySelector('[data-ghor-lines]');
    var search = document.querySelector('[data-ghor-search]');
    function filter() {
        if (!list || !search) return;
        var q = search.value.trim().toLowerCase();
        list.querySelectorAll('label').forEach(function (l) { l.hidden = q !== '' && l.textContent.toLowerCase().indexOf(q) === -1; });
    }
    if (search) search.addEventListener('input', filter);
    if (piece && list) {
        piece.addEventListener('change', function () {
            fetch(piece.getAttribute('data-lines-url') + '/' + encodeURIComponent(piece.value), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : { lines: [] }; })
                .then(function (d) {
                    list.textContent = '';
                    (d.lines || []).forEach(function (line) {
                        var label = document.createElement('label');
                        label.className = 'flex min-h-12 cursor-pointer items-start gap-3 px-4 py-3 has-[:checked]:bg-peach-light';
                        var input = document.createElement('input');
                        input.type = 'radio'; input.name = 'home_line'; input.value = line; input.className = 'mt-1.5 h-5 w-5 flex-none accent-red';
                        var span = document.createElement('span');
                        span.className = 'font-serif text-lg leading-relaxed'; span.textContent = line;
                        label.append(input, span); list.append(label);
                    });
                    filter();
                });
        });
    }

    // ---- share pictures --------------------------------------------------------------------------------------
    var draw = document.querySelector('[data-ghor-draw]');
    function wrap(ctx, text, width) {
        var words = text.split(/\s+/), lines = [], cur = '';
        words.forEach(function (w) { var t = cur ? cur + ' ' + w : w; if (ctx.measureText(t).width > width && cur) { lines.push(cur); cur = w; } else cur = t; });
        if (cur) lines.push(cur);
        return lines;
    }
    function qr(ctx, rows, x, y, size) {
        if (!rows.length) return;
        var n = rows.length, cell = size / n;
        ctx.fillStyle = '#13212C';
        rows.forEach(function (row, r) { for (var c = 0; c < row.length; c++) if (row[c] === '1') ctx.fillRect(Math.floor(x + c * cell), Math.floor(y + r * cell), Math.ceil(cell), Math.ceil(cell)); });
    }
    function picture(kind) {
        var d = draw.dataset, W = 1080, H = kind === 'story' ? 1920 : 1080;
        var c = document.createElement('canvas'); c.width = W; c.height = H;
        var ctx = c.getContext('2d');
        var rows = (d.qr || '').split(',').filter(Boolean);
        var logo = new Image();
        logo.src = d.logo;
        return Promise.all([document.fonts.load('80px Galada'), document.fonts.load('800 60px "Anek Bangla"'), new Promise(function (ok) { logo.onload = ok; logo.onerror = ok; })]).then(function () {
            if (kind === 'story') {
                ctx.fillStyle = '#CB1B32'; ctx.fillRect(0, 0, W, H);
                // the logo on a white pill
                ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.roundRect(80, 110, 360, 96, 48); ctx.fill();
                if (logo.naturalWidth) ctx.drawImage(logo, 110, 128, 300, 300 * logo.naturalHeight / logo.naturalWidth);
                ctx.fillStyle = '#fff'; ctx.font = '92px Galada'; ctx.textBaseline = 'top';
                var y = 330;
                wrap(ctx, '“' + (d.line || '') + '”', W - 180).slice(0, 7).forEach(function (l) { ctx.fillText(l, 80, y); y += 128; });
                ctx.font = '800 64px "Anek Bangla"'; ctx.fillText(d.name, 80, y + 50);
                // the torn paper slip with the QR code
                var top = H - 470;
                ctx.fillStyle = '#FFFBF4'; ctx.beginPath(); ctx.moveTo(0, top);
                for (var i = 0; i <= 20; i++) ctx.lineTo(i * W / 20, top + (i % 2 ? 26 : 0));
                ctx.lineTo(W, H); ctx.lineTo(0, H); ctx.closePath(); ctx.fill();
                qr(ctx, rows, 80, top + 90, 300);
                ctx.fillStyle = '#13212C'; ctx.font = '800 52px "Anek Bangla"'; ctx.fillText(d.sub, 420, top + 110);
                ctx.font = '700 44px "Anek Bangla"'; ctx.fillText(d.url, 420, top + 200);
            } else {
                ctx.fillStyle = '#FBEBD8'; ctx.fillRect(0, 0, W, H);
                ctx.strokeStyle = '#13212C'; ctx.lineWidth = 6; ctx.strokeRect(40, 40, W - 80, H - 80);
                ctx.fillStyle = '#CB1B32'; ctx.font = '84px Galada'; ctx.textBaseline = 'top';
                var y2 = 130;
                wrap(ctx, '“' + (d.line || '') + '”', W - 240).slice(0, 5).forEach(function (l) { ctx.fillText(l, 110, y2); y2 += 116; });
                ctx.fillStyle = '#13212C'; ctx.font = '800 66px "Anek Bangla"'; ctx.fillText(d.name, 110, H - 300);
                ctx.fillStyle = '#4D5A63'; ctx.font = '700 40px "Anek Bangla"'; ctx.fillText(d.url, 110, H - 210);
                qr(ctx, rows, W - 330, H - 330, 200);
                if (logo.naturalWidth) ctx.drawImage(logo, 110, H - 150, 260, 260 * logo.naturalHeight / logo.naturalWidth);
            }
            return new Promise(function (ok) { c.toBlob(ok, 'image/png'); });
        });
    }
    if (draw) {
        draw.addEventListener('click', function (e) {
            var b = e.target.closest('[data-draw]');
            if (!b) return;
            if (!draw.dataset.line) { b.blur(); return; }
            var kind = b.getAttribute('data-draw');
            picture(kind).then(function (blob) {
                if (!blob) return;
                var name = 'hatpakha-' + (draw.dataset.file || 'ghor') + '-' + kind + '.png';
                var file = window.File ? new File([blob], name, { type: 'image/png' }) : null;
                if (file && navigator.canShare && navigator.canShare({ files: [file] })) {
                    navigator.share({ files: [file] }).catch(function () {});
                    return;
                }
                var a = document.createElement('a');
                a.href = URL.createObjectURL(blob); a.download = name; document.body.append(a); a.click();
                setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
            });
        });
    }

    // ---- the writer page: the tab of the part being read is marked --------------------------------------------
    var tabs = document.querySelectorAll('[data-ghor-tab]');
    if (tabs.length && 'IntersectionObserver' in window) {
        var mark = function (id) { tabs.forEach(function (t) { t.setAttribute('aria-current', t.getAttribute('href') === '#' + id ? 'true' : 'false'); }); };
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) { if (en.isIntersecting) mark(en.target.id); });
        }, { rootMargin: '-30% 0px -60% 0px' });
        tabs.forEach(function (t) { var s = document.querySelector(t.getAttribute('href')); if (s) io.observe(s); });
        mark(tabs[0].getAttribute('href').slice(1));
    }

    // ---- the writer page: all the issues ---------------------------------------------------------------------
    var more = document.querySelector('[data-show-issues]');
    var moreC = document.querySelector('[data-show-cites]');
    if (moreC) moreC.addEventListener('click', function () { document.querySelectorAll('[data-more-cite]').forEach(function (li) { li.hidden = false; }); moreC.remove(); });
    if (more) more.addEventListener('click', function () { document.querySelectorAll('[data-more-issue]').forEach(function (li) { li.hidden = false; }); more.remove(); });

    // ---- the writer page: copy the ticked pieces, in Bengali or English ----------------------------------------
    var reg = document.querySelector('[data-ghor-list]');
    if (reg) {
        var lang = 'bn';
        var toggle = reg.querySelector('[data-ghor-lang]');
        var copy = reg.querySelector('[data-ghor-copy]');
        var count = function () { return reg.querySelectorAll('[data-cite] input:checked').length; };
        var label = function () { if (copy) copy.textContent = (copy.getAttribute('data-label') || '').replace(':n', count()); };
        reg.addEventListener('change', label);
        if (toggle) toggle.addEventListener('click', function () {
            lang = lang === 'bn' ? 'en' : 'bn';
            reg.querySelectorAll('[data-cite]').forEach(function (row) { row.querySelector('[data-text]').textContent = row.getAttribute('data-' + lang); });
            toggle.textContent = toggle.getAttribute(lang === 'bn' ? 'data-to-en' : 'data-to-bn');
            toggle.setAttribute('aria-pressed', lang === 'en' ? 'true' : 'false');
        });
        if (copy) copy.addEventListener('click', function () {
            var text = [];
            reg.querySelectorAll('[data-cite]').forEach(function (row) {
                if (row.querySelector('input').checked) text.push(row.getAttribute('data-' + lang) + ' ' + row.getAttribute('data-url'));
            });
            if (!text.length) return;
            var done = function () { var old = copy.textContent; copy.textContent = copy.getAttribute('data-done') || '✓'; setTimeout(function () { copy.textContent = old; label(); }, 1800); };
            if (navigator.clipboard) navigator.clipboard.writeText(text.join('\n')).then(done, function () {}); else window.prompt('', text.join('\n'));
        });
        label();
    }
})();
