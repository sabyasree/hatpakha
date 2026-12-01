// D360 বাংলা টাইপিং: the page's behaviour. The rules are in bangla-phonetic.js; nothing typed is sent anywhere.
import { convert, word, alternatives } from './bangla-phonetic.js';

const root = document.querySelector('[data-typing]');
if (root) {
    const input = root.querySelector('[data-typing-in]');
    const out = root.querySelector('[data-typing-out]');
    const alts = root.querySelector('[data-typing-alts]');
    const count = root.querySelector('[data-typing-count]');
    const msg = root.querySelector('[data-typing-msg]');
    const store = {
        get: (k, d) => { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch (e) { return d; } },
        set: (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* private window */ } },
    };
    let choices = store.get('hp.typing.choices', {});
    // D360: three modes; Bijoy conversion loads only when its tab is first used
    const MODES = {
        phonetic: { inLabel: 'আপনি লিখছেন (ইংরেজি অক্ষরে)', outLabel: 'বাংলা', placeholder: 'ami banglay gan gai', outFont: 'font-serif text-2xl' },
        bijoy: { inLabel: 'বিজয়ের লেখা এখানে পেস্ট করুন', outLabel: 'ইউনিকোড বাংলা', placeholder: 'Avwg evsjvq Mvb MvB', outFont: 'font-serif text-2xl' },
        unicode: { inLabel: 'ইউনিকোড বাংলা এখানে দিন', outLabel: 'বিজয় (ওয়ার্ডে SutonnyMJ ফন্টে দেখুন)', placeholder: 'আমি বাংলায় গান গাই', outFont: 'font-mono text-lg' },
    };
    let mode = MODES[store.get('hp.typing.mode', 'phonetic')] ? store.get('hp.typing.mode', 'phonetic') : 'phonetic';
    let bijoy = null;   // the converter module, once loaded
    const loadBijoy = async () => (bijoy ??= await import('unicode2ascii'));
    const bn = (n) => new Intl.NumberFormat('bn-BD').format(n);

    const render = () => {
        const text = input.value;
        store.set('hp.typing.draft.' + mode, text);
        if (mode !== 'phonetic') {
            alts.replaceChildren();
            if (!bijoy) { loadBijoy().then(render); return; }
            let result = '';
            try { result = mode === 'bijoy' ? bijoy.ConvertToUnicode('bijoy', text) : bijoy.ConvertToASCII('bijoy', text); } catch (e) { result = ''; }
            out.textContent = result;
            const n = result.trim() ? result.trim().split(/\s+/).length : 0;
            count.textContent = n ? `${bn(n)}টি শব্দ` : '';
            return;
        }
        const result = convert(text, choices);
        out.textContent = result;
        const words = result.trim() ? result.trim().split(/\s+/).length : 0;
        count.textContent = words ? `${bn(words)}টি শব্দ` : '';
        // other spellings of the word being typed (the last one)
        const last = (text.match(/[A-Za-z`^:]+\.?$/) || [''])[0].replace(/\.$/, '');
        alts.replaceChildren();
        if (!last) return;
        const own = choices[last] ?? word(last);
        const options = [own, ...alternatives(word(last)), word(last)].filter((v, i, a) => v && a.indexOf(v) === i);
        if (options.length < 2) return;
        const label = document.createElement('span');
        label.textContent = 'এই শব্দের বানান:';
        alts.append(label);
        for (const o of options) {
            const b = document.createElement('button');
            b.type = 'button';
            b.lang = 'bn';
            b.textContent = o;
            b.className = 'min-h-10 rounded-full border-2 px-3 font-serif text-lg ' + (o === own ? 'border-red text-red' : 'border-rule');
            b.setAttribute('aria-pressed', o === own ? 'true' : 'false');
            b.addEventListener('click', () => {
                if (o === word(last)) delete choices[last]; else choices[last] = o;
                store.set('hp.typing.choices', choices);
                render();
                input.focus();
            });
            alts.append(b);
        }
    };

    const setMode = (m) => {
        mode = m;
        store.set('hp.typing.mode', m);
        const c = MODES[m];
        root.querySelector('[data-typing-in-label]').textContent = c.inLabel;
        root.querySelector('[data-typing-out-label]').textContent = c.outLabel;
        input.placeholder = c.placeholder;
        input.lang = m === 'unicode' ? 'bn' : 'en';
        out.className = out.className.replace(/\b(font-serif|font-mono|text-2xl|text-lg)\b/g, '').trim() + ' ' + c.outFont;
        out.lang = m === 'unicode' ? 'en' : 'bn';
        root.querySelectorAll('[data-typing-mode]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.typingMode === m ? 'true' : 'false'));
        input.value = store.get('hp.typing.draft.' + m, m === 'phonetic' ? store.get('hp.typing.draft', '') : '');
        render();
    };
    root.querySelectorAll('[data-typing-mode]').forEach((b) => b.addEventListener('click', () => { setMode(b.dataset.typingMode); input.focus(); }));
    input.addEventListener('input', render);
    root.querySelector('[data-typing-clear]').addEventListener('click', () => { input.value = ''; render(); input.focus(); });
    root.querySelector('[data-typing-copy]').addEventListener('click', async () => {
        const text = out.textContent;
        if (!text.trim()) return;
        try {
            await navigator.clipboard.writeText(text);
            msg.textContent = 'কপি হয়েছে। এবার যেখানে চান পেস্ট করুন।';
        } catch (e) {
            const r = document.createRange(); r.selectNodeContents(out);
            const s = getSelection(); s.removeAllRanges(); s.addRange(r);
            msg.textContent = 'লেখাটা বেছে রাখা হয়েছে: এবার কপি করুন (Ctrl+C বা আঙুল চেপে ধরে)।';
        }
    });
    setMode(mode);
}
