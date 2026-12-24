{{-- D473: what a page with a "pay" form needs. A form marked data-pay is sent in the background to its own address;
     the server answers with an order made at ITS price; Razorpay Checkout opens (its script is fetched only now); the
     three signed fields Checkout returns go to /pay/verify/, and only the server's "ok" counts. The page that includes
     this says so to the security headers (hp.pay), which then, and only then, let Razorpay's script and frame load.
     data-pay-lang: bn | en. A [data-pay-status] inside the form says what is happening; a [data-pay-done] sibling
     replaces the form when the payment is confirmed. --}}
@once
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (() => {
            const T = {
                bn: { wait: 'একটু অপেক্ষা করুন…', open: 'টাকা দেওয়ার জানলা খুলছে…', check: 'টাকা এসেছে কি না দেখা হচ্ছে…', closed: 'টাকা দেওয়া হয়নি। আবার চেষ্টা করতে পারেন।',
                    fail: 'কিছু একটা ঠিক হল না। একটু পরে আবার চেষ্টা করুন।', failed: 'টাকা দেওয়াটা হয়নি। অন্য উপায়ে আবার চেষ্টা করতে পারেন।' },
                en: { wait: 'One moment…', open: 'Opening the payment window…', check: 'Checking the payment…', closed: 'No payment was made. You can try again.',
                    fail: 'Something went wrong. Please try again in a little while.', failed: 'The payment did not go through. You can try again another way.' },
            };
            const script = () => window.Razorpay ? Promise.resolve() : new Promise((ok, no) => {
                const s = document.createElement('script'); s.src = @json(\App\Support\Razorpay::CHECKOUT_JS); s.onload = ok; s.onerror = no; document.head.appendChild(s);
            });
            const send = async (url, body) => {
                const t = await fetch('/csrf-token', { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then((r) => r.json());
                const r = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': t.token, Accept: 'application/json' }, body });
                try { return await r.json(); } catch (e) { return {}; }
            };
            document.querySelectorAll('form[data-pay]').forEach((form) => {
                const t = T[form.dataset.payLang === 'en' ? 'en' : 'bn'];
                const status = form.querySelector('[data-pay-status]');
                const button = form.querySelector('[data-pay-button]');
                const done = form.parentElement.querySelector('[data-pay-done]');
                const say = (m, bad) => { if (status) { status.textContent = m || ''; status.classList.toggle('text-red-dark', !!bad); status.classList.toggle('text-sky-night', !bad); } };
                const busy = (on) => { if (button) button.disabled = on; form.setAttribute('aria-busy', on ? 'true' : 'false'); };
                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    if (form.getAttribute('aria-busy') === 'true') return;
                    if (!form.reportValidity()) return;
                    busy(true); say(t.wait);
                    try {
                        const d = await send(form.action, new FormData(form));
                        if (!d.ok && d.next) { location.href = d.next; return; }   // sign in first, then back here
                        if (!d.ok || !d.checkout) {
                            busy(false); say(d.message || t.fail, true);
                            form.dispatchEvent(new CustomEvent('pay:refused', { detail: d }));
                            return;
                        }
                        say(t.open);
                        await script();
                        const rz = new window.Razorpay(Object.assign({}, d.checkout, {
                            handler: async (answer) => {
                                say(t.check);
                                const body = new FormData();
                                ['razorpay_payment_id', 'razorpay_order_id', 'razorpay_subscription_id', 'razorpay_signature'].forEach((k) => { if (answer[k]) body.append(k, answer[k]); });
                                const v = await send(@json(\App\Support\Url::to('/pay/verify')), body).catch(() => ({}));
                                if (!v.ok) { busy(false); say(v.message || t.fail, true); return; }
                                if (v.next) { say(v.message || ''); location.href = v.next; return; }
                                if (v.reload) { say(v.message || ''); setTimeout(() => location.reload(), 1800); return; }
                                form.hidden = true;
                                if (done) { done.textContent = v.message || ''; done.hidden = false; done.focus(); }
                            },
                            modal: { ondismiss: () => { busy(false); say(t.closed); } },
                        }));
                        rz.on('payment.failed', () => say(t.failed, true));
                        rz.open();
                    } catch (err) { busy(false); say(t.fail, true); }
                });
            });
        })();
    </script>
@endonce
