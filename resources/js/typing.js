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
    // D376: the Bijoy tabs moved to their own page (/bijoy-converter/); only phonetic typing is left here
    const mode = 'phonetic';
    const bn = (n) => new Intl.NumberFormat('bn-BD').format(n);

    const render = () => {
        const text = input.value;
        store.set('hp.typing.draft.' + mode, text);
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
    input.value = store.get('hp.typing.draft.phonetic', store.get('hp.typing.draft', ''));
    render();
}
