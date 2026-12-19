// Presentation helpers only; existing PHP validates all submitted changes.
document.querySelectorAll('[data-admin-search]').forEach(input => {
    const scope = input.closest('main');
    const filter = scope.querySelector('[data-admin-category]');
    const rows = [...scope.querySelectorAll('[data-admin-row]')];
    const count = scope.querySelector('[data-admin-count]');
    const update = () => {
        const query = input.value.trim().toLocaleLowerCase('lt');
        let visible = 0;
        rows.forEach(row => {
            row.hidden = !(row.textContent.toLocaleLowerCase('lt').includes(query) && (!filter?.value || row.dataset.category === filter.value));
            if (!row.hidden) visible++;
        });
        if (count) count.textContent = `Rodoma: ${visible} iš ${rows.length}`;
    };
    input.addEventListener('input', update); filter?.addEventListener('change', update); update();
});
document.querySelectorAll('.admin-nav>a,.admin-tabs>a').forEach(link => {
    const target = new URL(link.href);
    if (!target.hash && target.pathname === location.pathname && target.search === location.search) link.setAttribute('aria-current', 'page');
});
