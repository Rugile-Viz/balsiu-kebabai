(() => {
    const cart = document.querySelector('[data-cart]');
    if (!cart) return;
    const strings = JSON.parse(document.getElementById('ui-translations').textContent);
    let queue = Promise.resolve();
    let replacing = false;
    let pending = 0;
    let failed = false;

    function save(form, data) {
        const input = form.elements.quantity;
        const row = form.closest('tr');
        const structural = !row || data.get('action') !== 'update' || Number(data.get('quantity')) === 0;
        if (structural) replacing = true;
        pending++;
        cart.setAttribute('aria-busy','true');
        queue = queue.then(async () => {
            const response = await fetch(form.getAttribute("action") || location.href, {
                method:'POST', headers:{'X-Cart':'inline'}, body:data
            });
            if (response.headers.get('content-type')?.includes('application/json')) {
                const result = await response.json();
                if (result.error) throw new Error(result.error);
                if (!response.ok || !row) throw new Error();
                row.querySelector('.cart-line-total').textContent = result.line;
                cart.querySelector('[data-cart-total]').textContent = result.total;
                document.querySelectorAll('[data-cart-count]').forEach(node => node.textContent = result.count);
                input.defaultValue = result.quantity;
            } else {
                const doc = new DOMParser().parseFromString(await response.text(),'text/html');
                if (!response.ok) throw new Error(doc.querySelector('main [role=status]')?.textContent);
                const fresh = doc.querySelector('[data-cart]');
                if (!fresh) throw new Error();
                const dialog = cart.querySelector('dialog[open]');
                if (dialog) dialog.close();
                cart.replaceChildren(...fresh.childNodes);
                document.querySelector('[data-cart-count]').textContent = doc.querySelector('[data-cart-count]').textContent;
                cart.dispatchEvent(new Event('cart-rendered'));
            }
            failed = false;
        }).catch(error => {
            failed = true;
            if (row && input) {
                input.value = input.defaultValue;
                syncQuantity(form);
            }
            const status = form.querySelector('.configuration-status');
            const message = error instanceof TypeError ? strings['server.retry'] : error.message || strings['server.retry'];
            if (status) status.textContent = message;
            else alert(message);
        }).finally(() => {
            if (structural) replacing = false;
            if (!--pending) cart.removeAttribute('aria-busy');
        });
    }

    function syncQuantity(form) {
        const value = form.elements.quantity.value;
        form.querySelector('[value=increase]').disabled = Number(value) >= 99;
        const edit = document.getElementById('edit-' + form.elements.line_id.value);
        const field = edit?.querySelector('[name=quantity]');
        if (field) {
            field.value = value;
            field.dispatchEvent(new Event('input'));
        }
    }

    function setQuantity(form) {
        const input = form.elements.quantity;
        if (!input.validity.valid || replacing) return;
        syncQuantity(form);
        const data = new FormData(form);
        data.set('action','update');
        save(form,data);
    }

    cart.addEventListener('input',event => {
        if (event.target.matches('.quantity-form [name=quantity]') && Number(event.target.value)>0)
            setQuantity(event.target.form);
    });
    cart.addEventListener('change',event => {
        if (event.target.matches('.quantity-form [name=quantity]') && event.target.value==='0')
            setQuantity(event.target.form);
    });
    cart.addEventListener('submit',event => {
        const form=event.target;
        if (form.method !== 'post') return;
        event.preventDefault();
        if (replacing) return;
        if (form.matches('.quantity-form')) {
            const input=form.elements.quantity;
            const action=event.submitter?.value;
            if (action==='increase') input.stepUp();
            if (action==='decrease') input.stepDown();
            input.setCustomValidity('');
            setQuantity(form);
            return;
        }
        const data=new FormData(form);
        if (event.submitter?.name) data.set(event.submitter.name,event.submitter.value);
        save(form,data);
    });
    cart.addEventListener('click',event => {
        const link=event.target.closest('.cart-next');
        if (link && pending) {
            event.preventDefault();
            queue.then(() => { if (!failed && cart.querySelector('.cart-next')) location.assign(link.href); });
        }
    });
})();
