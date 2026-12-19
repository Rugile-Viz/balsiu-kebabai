const search = document.querySelector('#availability-search');
const categoryField = document.querySelector('#resource-category');
if (categoryField) {
    const list = document.querySelector('#categories');
    const show = open => {
        list.hidden = !open;
        categoryField.setAttribute('aria-expanded', String(open));
    };
    categoryField.addEventListener('focus', () => show(true));
    categoryField.addEventListener('click', () => show(true));
    categoryField.addEventListener('input', () => show(false));
    list.addEventListener('click', event => {
        if (!event.target.matches('button')) return;
        categoryField.value = event.target.textContent;
        categoryField.focus();
        show(false);
    });
    for (const type of ['click','focusin']) document.addEventListener(type, event => {
        if (event.target !== categoryField && !list.contains(event.target)) show(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !list.hidden) {
            categoryField.focus();
            show(false);
        }
    });
    const picker = document.querySelector('.stock-picker');
    picker.querySelector('input').addEventListener('input', event => {
        let group;
        let found = false;
        for (const item of picker.querySelector('.stock-menu').children) {
            if (item.matches('strong')) {
                group = item;
                group.hidden = true;
            } else {
                item.hidden = !matches(item,event.target.value) && !matches(group,event.target.value);
                if (!item.hidden) { group.hidden = false; found = true; }
            }
        }
        picker.querySelector('p').hidden = found;
    });
}
function matches(element, query) {
    return element.textContent.toLocaleLowerCase('lt').includes(query.trim().toLocaleLowerCase('lt'));
}
function filterStock() {
    let count = 0;
    document.querySelectorAll('.stock-group').forEach(section => {
        let visible = false;
        section.querySelectorAll('.stock-row').forEach(row => {
            row.hidden = !matches(row.querySelector('strong'), search.value);
            if (!row.hidden) { visible = true; count++; }
        });
        section.hidden = !visible;
    });
    document.querySelector('#stock-empty').hidden = count > 0;
}
if (search) {
    search.addEventListener('input', filterStock);
    window.addEventListener('pageshow', filterStock);
}
document.querySelector('#link-search')?.addEventListener('input', e => {
    document.querySelectorAll('.stock-links').forEach(section => {
        let found = false;
        section.querySelectorAll('label').forEach(label => {
            label.hidden = !matches(label, e.target.value);
            if (!label.hidden) found = true;
        });
        section.open = found && !!e.target.value;
    });
});
document.addEventListener('click', async event => {
    if (!event.target.closest('#copy-stock')) return;
    const field = document.querySelector('#stock-text');
    const result = document.querySelector('#copy-result');
    try {
        await navigator.clipboard.writeText(field.value.trim());
        result.textContent = 'Sąrašas nukopijuotas.';
    } catch {
        field.hidden = false;
        field.select();
        result.textContent = 'Nukopijuokite pažymėtą sąrašą.';
    }
});

if (search) {
    let saving = false;
    document.addEventListener('submit', async event => {
        const row = event.target;
        const button = event.submitter;
        if (!row.matches('.stock-row') || !button) return;
        if (saving) { event.preventDefault(); return; }
        if (button.value === 'OUT') return; // Keep the impact confirmation.
        event.preventDefault();
        saving = true;
        const data = new FormData(row);
        data.set('status', button.value);
        const fromList = !!button.closest('#needs');
        row.setAttribute('aria-busy','true');
        try {
            const response = await fetch(row.action, {method:'POST', body:data});
            const page = new DOMParser().parseFromString(await response.text(),'text/html');
            const updated = page.getElementById(row.id);
            if (!response.ok || !response.redirected || !page.querySelector('#needs') ||
                updated?.querySelector('[aria-pressed=true]')?.value !== button.value) {
                throw new Error('Status not confirmed');
            }
            const top = row.getBoundingClientRect().top;
            document.querySelector('#needs').replaceWith(page.querySelector('#needs'));
            document.querySelector('.stock-actions').replaceWith(page.querySelector('.stock-actions'));
            document.querySelectorAll('.stock-row').forEach(current => {
                const active = page.getElementById(current.id)?.querySelector('[aria-pressed=true]');
                if (!active) return;
                current.querySelectorAll('button').forEach(control => {
                    control.disabled = control.value === active.value;
                    control.setAttribute('aria-pressed',String(control.disabled));
                });
            });
            if (!fromList) window.scrollBy({top:row.getBoundingClientRect().top-top,behavior:'instant'});
        } catch {
            alert('Nepavyko patvirtinti pakeitimo. Atnaujinkite puslapį ir patikrinkite būseną.');
        } finally {
            row.removeAttribute('aria-busy');
            saving = false;
        }
    });
}
