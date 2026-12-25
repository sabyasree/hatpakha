// Turnstile on the footer form (D60): loaded only when the visitor starts typing there, so ordinary
// page views never load Cloudflare's script. Explicit render keeps the widget's action.
// D491: its own file, so a page without app.js (a বাংলা শিখি print page) can wire the same check; a box is wired once.
export function wireLazyTurnstile(root = document) {
    root.querySelectorAll('.cf-turnstile-lazy').forEach((box) => {
        const form = box.closest('form');
        if (!form || box.dataset.wired) return;
        box.dataset.wired = '1';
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
}
