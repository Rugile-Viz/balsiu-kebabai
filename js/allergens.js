const editName = document.querySelector('#allergy-edit');
editName.addEventListener('change', () => {
    const option = editName.selectedOptions[0];
    editName.form.elements.namedItem('name').value = editName.value === '0' ? '' : option.textContent;
    editName.form.elements.namedItem('name_en').value = option.dataset.en || '';
});
const kind = document.querySelector('#allergy-kind');
if (kind) {
    const search = document.querySelector('#allergy-query');
    const includeHidden = document.querySelector('#allergy-hidden');
    const list = document.querySelector('.allergy-list');
    const rows = [...list.querySelectorAll('a')];
    const filter = () => {
        let count = 0;
        const query = search.value.trim().toLocaleLowerCase('lt');
        for (const row of rows) {
            row.hidden = row.dataset.type !== kind.value ||
                (!includeHidden.checked && row.dataset.inactive === '1') ||
                !row.textContent.toLocaleLowerCase('lt').includes(query);
            if (!row.hidden) count++;
        }
        list.querySelector('p').hidden = count > 0;
    };
    search.addEventListener('input', filter);
    includeHidden.addEventListener('change', filter);
    kind.addEventListener('change', () => { search.value = ''; filter(); list.scrollTop = 0; });
    filter();
    const current = list.querySelector('[aria-current]');
    if (current) list.scrollTop = current.offsetTop;
    const form = document.querySelector('#allergy-form');
    const review = document.querySelector('.allergy-review');
    const boxes = [...form.querySelectorAll('input[type=checkbox]')];
    const dirty = () => boxes.some(box => box.checked !== box.defaultChecked);
    const refresh = () => {
        if (review) review.hidden = dirty();
        form.querySelector('button').textContent = dirty() ? 'Išsaugoti pakeitimus' : 'Išsaugoti';
    };
    form.addEventListener('change', refresh);
    window.addEventListener('pageshow', () => {filter(); refresh();});
    document.addEventListener('click', event => {
        if (event.target.closest('a[href*="target="]') && dirty() &&
            !confirm('Pakeitimai neišsaugoti. Tęsti be išsaugojimo?')) event.preventDefault();
    });
    editName.form.addEventListener('submit', event => {
        if (dirty()) {
            event.preventDefault();
            alert('Pirmiausia išsaugokite pažymėtus alergenus.');
        }
    });
}
