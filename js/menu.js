/* Progressive UI only: PHP configuredItem() remains authoritative for all prices/rules. */
(() => {
    const strings = JSON.parse(document.getElementById('ui-translations')?.textContent || '{}');
    const tr = (key, values = {}) => Object.entries(values).reduce((s, [k, v]) => s.replaceAll(`{${k}}`, v), strings[key] || key);
    const price = cents => new Intl.NumberFormat(document.documentElement.lang === 'en' ? 'en-IE' : 'lt-LT', {minimumFractionDigits: 2, maximumFractionDigits: 2}).format(cents / 100) + ' €';
    const topbar = document.querySelector('.topbar');
    const links = [...document.querySelectorAll('.category-chips a')];
    const sections = links.map(link => document.getElementById(link.hash.slice(1)));
    if (links.length) {
        const bar = document.querySelector('.category-nav');
        const highlight = active => {
            links.forEach((link, index) => {
                if (index === active) link.setAttribute('aria-current', 'location');
                else link.removeAttribute('aria-current');
            });
        };
        const syncCategory = () => {
            const bottom = document.documentElement.scrollHeight - innerHeight;
            const target = links.findIndex(link => link.hash === location.hash);
            // Short sections can share the same final scroll position.
            if (target >= 0 && sections[target]) {
                const section = sections[target];
                const margin = parseFloat(getComputedStyle(section).scrollMarginTop);
                const destination = Math.min(bottom, scrollY + section.getBoundingClientRect().top - margin);
                if (Math.abs(scrollY - destination) < 2) return highlight(target);
            }
            const edge = (topbar?.offsetHeight || 0) + bar.offsetHeight + 36;
            let active = 0;
            sections.forEach((section, index) => {
                if (section && section.getBoundingClientRect().top <= edge) active = index;
            });
            highlight(scrollY >= bottom - 1 ? links.length - 1 : active);
        };
        links.forEach((link, index) => link.addEventListener('click', event => {
            if (!event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) highlight(index);
        }));
        addEventListener('scroll', syncCategory, {passive: true});
        addEventListener('hashchange', syncCategory);
        addEventListener('resize', syncCategory);
        syncCategory();
    }
    function bindProductDialogs() {
    let opener;
    document.querySelectorAll('[data-dialog]').forEach(button => button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.dialog);
        if (!dialog) return;
        opener = button;
        dialog.showModal(); document.body.classList.add('dialog-open');
        dialog.scrollTop = 0;
    }));
    document.querySelectorAll('.product-dialog').forEach(dialog => {
        dialog.addEventListener('click', event => { if (event.target === dialog) { const r = dialog.getBoundingClientRect(); if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close(); } });
        dialog.addEventListener('close', () => { document.body.classList.remove('dialog-open'); opener?.focus({preventScroll:true}); });
        const form = dialog.querySelector('form.configuration-form');
        const trigger = dialog.querySelector('.allergen-trigger');
        const popup = dialog.querySelector('.allergen-popup');
        if (trigger && popup) {
            const refreshAllergens = () => {
                const sources = new Set();
                form?.querySelectorAll('input:checked:enabled').forEach(input => {
                    if (input.value) sources.add((input.name === 'variant_id' ? 'variants-' : 'options-') + input.value);
                });
                popup.querySelectorAll('[data-sources]').forEach(chip => {
                    chip.hidden = !!form && !chip.dataset.sources.split(' ').some(key => sources.has(key));
                });
                const choices = popup.querySelector('.allergen-choices');
                if (choices) choices.hidden = !choices.querySelector('[data-sources]:not([hidden])');
            };
            trigger.addEventListener('click', () => { refreshAllergens(); popup.showModal(); });
            popup.querySelector('.allergen-dismiss').addEventListener('click', () => popup.close());
            popup.addEventListener('click', event => {
                if (event.target !== popup) return;
                const r = popup.getBoundingClientRect();
                if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) popup.close();
            });
            form?.addEventListener('change', refreshAllergens);
            refreshAllergens();
        }
        if (!form || form.dataset.orderingEnabled !== '1') return;
        const quantity = form.elements.quantity;
        const add = form.querySelector('.modal-add');
        const status = form.querySelector('.configuration-status');
        const update = () => {
            const serving = form.querySelector('[data-sauce-serving]');
            if (serving) {
                serving.hidden = !!form.querySelector('[data-no-sauce]:checked');
                serving.disabled = serving.hidden;
            }
            let valid = true;
            const variant = form.querySelector('[name="variant_id"]:checked');
            let cents = variant ? Number(variant.dataset.cents) : Number(form.dataset.baseCents);
            form.querySelectorAll('.option-group').forEach(group => {
                const selected = [...group.querySelectorAll('input:checked')].filter(i => i.value !== '' && !i.disabled);
                const min = Number(group.dataset.min), max = Number(group.dataset.max);
                if (selected.length < min || selected.length > max) valid = false;
                group.querySelectorAll('input[type="checkbox"]').forEach(input => {
                    if (!input.dataset.initialDisabled) input.dataset.initialDisabled = input.disabled ? 'yes' : 'no';
                    input.disabled = input.dataset.initialDisabled === 'yes' || (!input.checked && selected.length >= max);
                });
            });
            form.querySelectorAll('input[name^="options["]:checked').forEach(input => { if (!input.disabled && input.value) cents += Number(input.dataset.cents); });
            form.querySelectorAll('.other-sauces').forEach(section => {
                const summary = section.querySelector('summary');
                summary.dataset.title ??= summary.textContent;
                const selected = section.querySelector('input:checked + span');
                summary.textContent = summary.dataset.title + (!section.open && selected ? ' · ' + selected.textContent : '');
            });
            const qty = Number(quantity.value);
            valid = valid && Number.isInteger(qty) && qty >= 1 && qty <= 99;
            form.querySelector('.live-total').textContent = valid ? price(cents * qty) : form.dataset.startLabel;
            add.disabled = !valid;
            status.textContent = valid ? '' : tr('menu.complete');
            form.querySelector('[data-step="-1"]').disabled = qty <= 1;
            form.querySelector('[data-step="1"]').disabled = qty >= 99;
        };
        form.addEventListener('change', event => {
            const source = event.target.dataset.image;
            if (source) {
                const image = dialog.querySelector('.dialog-image');
                const responsiveSource = image.closest('picture')?.querySelector('source[type="image/webp"]');
                if (responsiveSource) {
                    if (event.target.dataset.imageSrcset) responsiveSource.srcset = event.target.dataset.imageSrcset;
                    else responsiveSource.removeAttribute('srcset');
                }
                image.classList.add('image-changing');
                setTimeout(() => { image.src = source; image.onload = () => image.classList.remove('image-changing'); }, matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 160);
            }
            update();
        });
        quantity.addEventListener('input', update);
        form.querySelectorAll('.other-sauces').forEach(section => section.addEventListener('toggle', update));
        form.querySelectorAll('[data-step]').forEach(button => button.addEventListener('click', () => { quantity.value = Math.min(99, Math.max(1, Number(quantity.value || 1) + Number(button.dataset.step))); quantity.setCustomValidity(''); update(); }));
        form.addEventListener('submit', async event => {
            if (form.querySelector('[name="line_id"]')) return;
            event.preventDefault();
            if (form.dataset.busy) return;
            update();
            if (add.disabled) return;
            form.dataset.busy = '1';
            add.disabled = true;
            try {
                const response = await fetch(form.action, {
                    method:'POST', headers:{Accept:'application/json'}, body:new FormData(form)
                });
                const data = await response.json();
                if (!response.ok) { status.textContent = data.error || tr('server.retry'); return; }
                document.querySelectorAll('[data-cart-count]').forEach(node => node.textContent = data.count);
                const cart = document.querySelector('.floating-cart');
                if (cart) {
                    cart.querySelector('span').textContent = data.summary;
                    cart.hidden = false;
                }
                dialog.close();
                quantity.value = '1';
                form.elements.item_note.value = '';
                update();
            } catch {
                status.textContent = tr('server.retry');
            } finally {
                delete form.dataset.busy;
                add.disabled = false;
            }
        });
        update();
    });
    }
    bindProductDialogs();
    document.querySelector('[data-cart]')?.addEventListener('cart-rendered',bindProductDialogs);
    if (new URLSearchParams(location.search).has('preview')) document.querySelector('[data-dialog]')?.click();
})();
