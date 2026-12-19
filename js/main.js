const uiStrings = JSON.parse(document.getElementById('ui-translations')?.textContent || '{}');
const uiText = (key, values = {}) => Object.entries(values).reduce((s, [k, v]) => s.replaceAll(`{${k}}`, v), uiStrings[key] || key);
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('img[data-fallback-src]').forEach(function (image) {
        function useFallback() {
            const fallback = image.dataset.fallbackSrc;
            if (fallback) {
                delete image.dataset.fallbackSrc;
                image.closest('picture')?.querySelectorAll('source').forEach(source => source.remove());
                image.src = fallback;
            }
        }

        image.addEventListener('error', useFallback, { once: true });
        // An image may fail before this script starts.
        if (image.complete && image.naturalWidth === 0) {
            useFallback();
        }
    });

    document.querySelectorAll('.public-page input, .public-page textarea').forEach(input => {
        if (input.id === 'customer_phone') return;
        input.addEventListener('invalid', () => input.setCustomValidity(uiText(input.validity.valueMissing ? 'error.required' : 'error.generic')));
        input.addEventListener('input', () => input.setCustomValidity(''));
    });
    try { if (document.body.classList.contains('public-page')) localStorage.setItem('balsiu-language', document.documentElement.lang); } catch (_) { /* storage may be disabled */ }
    const topbar = document.querySelector('.topbar');
    if (topbar && 'ResizeObserver' in window) new ResizeObserver(() => document.documentElement.style.setProperty('--header-height', `${topbar.offsetHeight}px`)).observe(topbar);

    const qtyInputs = document.querySelectorAll('input[type="number"]');

    qtyInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            if (Number(this.value) < 0) {
                this.value = 0;
            }
        });
    });
});
// Tracking never caches personal responses and never reports success without the server.
const tracking = document.querySelector('[data-tracking-url]');
if (tracking) {
    let estimate = '';
    const poll = async () => {
        try {
            const response = await fetch(tracking.dataset.trackingUrl, {cache: 'no-store'});
            if (!response.ok) throw new Error('Ryšys nutrūko');
            const order = await response.json();
            tracking.textContent = order.message;
            const text = order.estimated_ready_at ? (estimate && estimate !== order.estimated_ready_at ? uiText('tracking.changed') : '') + uiText('tracking.estimate', {time: order.estimated_ready_at}) : uiText('tracking.wait');
            document.getElementById('tracking-estimate').textContent = text;
            estimate = order.estimated_ready_at;
        } catch { tracking.textContent = uiText('tracking.connection'); }
    };
    setInterval(poll, 9000);
}
const board = document.getElementById('order-dashboard');
board?.addEventListener('submit',event => {
    if (!event.target.matches('.kitchen-reject')) return;
    const number=event.target.closest('article').querySelector('h3').firstChild.textContent.trim();
    if (!confirm('Atmesti užsakymą '+number+'?')) event.preventDefault();
});
const dashboard = document.querySelector('[data-poll-url]');
if (dashboard) {
    let sound = null;
    let known = new Set([...dashboard.querySelectorAll('[data-order-id]')].map(card => card.dataset.orderId));
    document.getElementById('enable-sound').addEventListener('click', async (event) => {
        if (!sound) sound = new AudioContext();
        await sound.resume();
        event.target.setAttribute('aria-pressed', 'true');
        event.target.textContent = 'Garsas įjungtas';
    });
    let snapshot = dashboard.innerHTML;
    let revision = 0;
    async function refreshBoard() {
        const request = ++revision;
        try {
            const response = await fetch(dashboard.dataset.pollUrl, {cache: 'no-store'});
            if (response.status === 403) { location.reload(); return; }
            if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) throw new Error();
            const data = await response.json();
            if (request !== revision) return;
            if (snapshot !== data.html) {
                // Validate server-rendered cards before inserting them.
                const doc = new DOMParser().parseFromString(data.html, 'text/html');
                for (const el of doc.body.querySelectorAll('*')) {
                    if (!el.matches('section,h2,div,article,h3,a,p,br,strong,ul,li,small,form,input,label,button,details,summary') ||
                        el.namespaceURI !== 'http://www.w3.org/1999/xhtml') throw Error('Unexpected order markup');
                    for (const attr of Array.from(el.attributes)) {
                        if (['class','data-order-id','data-order-status'].includes(attr.name)) continue;
                        if (el.matches('input') && ['name','value','type','min','max','required'].includes(attr.name)) continue;
                        if (el.matches('button') && attr.name==='type') continue;
                        if (el.matches('form') && attr.name==='method' && attr.value==='post') continue;
                        if (el.matches('form') && attr.name==='action') {
                            const target = new URL(attr.value, location.href);
                            if (target.origin !== location.origin || !target.pathname.endsWith('/admin/order.php') ||
                                !/^\?id=\d+$/.test(target.search)) throw Error('Invalid order action');
                            continue;
                        }
                        if (attr.name === 'href' && el.matches('a')) {
                            const url = new URL(attr.value, location.href);
                            if (/^tel:[+0-9]+$/.test(attr.value) || (url.origin === location.origin &&
                                url.pathname.endsWith('/admin/order.php') && /^\?id=\d+$/.test(url.search))) continue;
                        }
                        el.removeAttribute(attr.name);
                    }
                }
                const previous = new Map([...dashboard.querySelectorAll('article')].map(card => [card.dataset.orderId,card]));
                for (const card of doc.body.querySelectorAll('article')) {
                    const old = previous.get(card.dataset.orderId);
                    if (old && old.querySelector('[name=version]').value === card.querySelector('[name=version]').value) card.replaceWith(old);
                }
                if (dashboard.querySelector('details[open]')) doc.querySelector('details')?.setAttribute('open','');
                dashboard.replaceChildren(...doc.body.childNodes);
                snapshot = data.html;
            }
            const ids = new Set([...dashboard.querySelectorAll('[data-order-id]')].map(card => card.dataset.orderId));
            if (sound && [...ids].some(id => !known.has(id))) {
                const oscillator = sound.createOscillator();
                const gain = sound.createGain(); gain.gain.value = 0.08;
                oscillator.connect(gain).connect(sound.destination); oscillator.start(); oscillator.stop(sound.currentTime + 0.25);
            }
            known = ids;
            document.getElementById('sync-status').textContent = `Ryšys veikia · Nauji (${data.pending}) · Atnaujinta ${data.sync}`;
        } catch { document.getElementById('sync-status').textContent = 'Ryšys nutrūko arba sesija baigėsi. Patikrinkite prisijungimą.'; }
    }
    setInterval(refreshBoard, 7000);
    dashboard.addEventListener('submit',async event => {
        const form=event.target;
        if(event.defaultPrevented || !form.matches('.kitchen-action')) return;
        event.preventDefault();
        const buttons=form.closest('article').querySelectorAll('button');
        if([...buttons].some(button=>button.disabled)) return;
        buttons.forEach(button=>button.disabled=true);
        ++revision;
        try {
            const response=await fetch(form.action,{method:'POST',headers:{Accept:'application/json'},body:new FormData(form)});
            if(response.status===422) alert((await response.json()).error);
            else if(response.status!==204) throw Error();
        } catch {
            alert('Nepavyko patvirtinti pakeitimo. Patikrinkite užsakymo būseną.');
        } finally {
            await refreshBoard();
            buttons.forEach(button=>button.disabled=false);
        }
    });
}
if ('serviceWorker' in navigator && document.body.dataset.workerUrl) {
    navigator.serviceWorker.register(document.body.dataset.workerUrl).catch(() => {});
}

const productFile = document.querySelector('#photo-file');
if (productFile) {
    const preview = document.querySelector('#photo .image-preview');
    const original = preview.hidden ? '' : preview.src;
    let url;
    productFile.addEventListener('change', () => {
        if (url) URL.revokeObjectURL(url);
        const file = productFile.files[0];
        const invalid = file && (file.size > 5242880 || !['image/jpeg','image/webp','image/png'].includes(file.type));
        productFile.setCustomValidity(invalid ? 'Pasirinkite JPG, PNG arba WebP iki 5 MB.' : '');
        url = file && !invalid ? URL.createObjectURL(file) : '';
        preview.hidden = !(url || original);
        if (!preview.hidden) preview.src = url || original;
        if (invalid) productFile.reportValidity();
    });
}

const checkoutForm = document.querySelector('[data-checkout]');
if (checkoutForm) {
    const remember = document.getElementById('remember-details');
    const phone = checkoutForm.elements.customer_phone;
    const prefix = checkoutForm.elements.phone_prefix;
    const error = document.getElementById('phone-error');
    const parsePhone = value => /^(\+370|370|0)?(6[0-9]{7})$/.exec(value.replace(/[\s-]+/g,''));
    function validatePhone(show) {
        const match = parsePhone(phone.value);
        if (match) {
            if (match[1]) prefix.value = match[1] === '0' ? '0' : '+370';
            if (phone.value !== match[2]) phone.value = match[2];
        }
        phone.setCustomValidity(match ? '' : error.textContent);
        error.hidden = !!match || !show;
        phone.setAttribute('aria-invalid', String(!error.hidden));
        return !!match;
    }
    try {
        const saved = JSON.parse(localStorage.getItem('balsiu-contact') || '{}');
        if (saved.expires > Date.now() && typeof saved.customer_phone === 'string' && parsePhone(saved.customer_phone)) {
            remember.checked = true;
            if (!phone.value) phone.value = saved.customer_phone;
        } else localStorage.removeItem('balsiu-contact');
    } catch {}
    validatePhone(false);
    phone.addEventListener('input', () => validatePhone(!error.hidden));
    phone.addEventListener('blur', () => validatePhone(!!phone.value));
    phone.addEventListener('invalid', () => validatePhone(true));
    const saveContact = () => {
        try {
            if (remember.checked && validatePhone(!!phone.value)) {
                localStorage.setItem('balsiu-contact', JSON.stringify({customer_phone:'+370'+phone.value,expires:Date.now()+30*86400000}));
            } else localStorage.removeItem('balsiu-contact');
        } catch {}
    };
    checkoutForm.addEventListener('submit', saveContact);
    remember.addEventListener('change', saveContact);
    phone.addEventListener('change', saveContact);
    document.querySelector('[data-forget]').addEventListener('click', () => { remember.checked = false; phone.value = ''; validatePhone(false); saveContact(); });
}

// Tracking secrets stay on this origin/device, and are never part of push payloads.
const pushPanel = document.querySelector('[data-push]');
if (pushPanel) {
    try { localStorage.setItem('balsiu-order-' + pushPanel.dataset.orderId, pushPanel.dataset.token); } catch {}
    const enable = pushPanel.querySelector('[data-push-enable]');
    const disable = pushPanel.querySelector('[data-push-disable]');
    const status = pushPanel.querySelector('[data-push-status]');
    const supported = isSecureContext && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window && pushPanel.dataset.key;
    if (!supported) { enable.disabled = true; status.textContent = uiText('push.unavailable'); }
    const send = async (action, subscription) => {
        const response = await fetch(pushPanel.dataset.endpoint, {method: 'POST', headers: {'Content-Type': 'application/json'}, cache: 'no-store', body: JSON.stringify({action, subscription: subscription.toJSON(), token: pushPanel.dataset.token, csrf: pushPanel.dataset.csrf})});
        if (!response.ok) throw new Error('Subscription failed');
        return response.json();
    };
    if (supported) navigator.serviceWorker.ready.then(async registration => {
        const subscription = await registration.pushManager.getSubscription();
        if (subscription && (await send('status', subscription)).subscribed) { enable.hidden = true; disable.hidden = false; status.textContent = uiText('push.enabled'); }
    }).catch(() => {});
    enable.addEventListener('click', async () => {
        enable.disabled = true;
        try {
            if (await Notification.requestPermission() !== 'granted') { status.textContent = uiText('push.denied'); return; }
            const registration = await navigator.serviceWorker.ready;
            const raw = atob(pushPanel.dataset.key.replaceAll('-', '+').replaceAll('_', '/') + '='.repeat((4 - pushPanel.dataset.key.length % 4) % 4));
            const key = Uint8Array.from(raw, c => c.charCodeAt(0));
            const subscription = await registration.pushManager.getSubscription() || await registration.pushManager.subscribe({userVisibleOnly: true, applicationServerKey: key});
            await send('subscribe', subscription);
            disable.hidden = false; enable.hidden = true; status.textContent = uiText('push.enabled');
        } catch { status.textContent = uiText('push.failed'); }
        finally { enable.disabled = false; }
    });
    disable.addEventListener('click', async () => {
        disable.disabled = true;
        try {
            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.getSubscription();
            if (subscription) await send('remove', subscription);
            // Other orders on this device may still use the same browser subscription.
            enable.hidden = false; disable.hidden = true; status.textContent = uiText('push.disabled');
        } catch { status.textContent = uiText('push.failed'); }
        finally { disable.disabled = false; }
    });
} else if (location.pathname.endsWith('/order-success.php')) {
    const params = new URLSearchParams(location.search);
    const id = params.get('order_id');
    if (id && /^\d+$/.test(id) && !params.has('token')) {
        try { const token = localStorage.getItem('balsiu-order-' + id); if (/^[a-f0-9]{64}$/.test(token || '')) { params.set('token', token); location.replace(location.pathname + '?' + params); } } catch {}
    }
}
