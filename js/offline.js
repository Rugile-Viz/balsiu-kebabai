(() => {
    let lang = 'lt';
    try { if (localStorage.getItem('balsiu-language') === 'en') lang = 'en'; } catch (_) { /* Lithuanian default */ }
    document.documentElement.lang = lang;
    document.querySelectorAll('[data-language]').forEach(section => { section.hidden = section.dataset.language !== lang; });
    const active = document.querySelector(`[data-language="${lang}"]`);
    if (active) document.title = active.querySelector('h1').textContent + ' – Balsių kebabai';
})();
