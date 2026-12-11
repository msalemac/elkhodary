// الموقع العام — JS خفيف من غير مكتبات.

// الوضع الليلي: الزرار بيبدّل ويحفظ اختيار الزائر (الوضع الأولي بيتحدد في <head> قبل الرسم)
document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const dark = document.documentElement.classList.toggle('dark');
        try {
            localStorage.setItem('theme', dark ? 'dark' : 'light');
        } catch (e) {
            // التخزين مقفول (وضع خاص) — مش مشكلة
        }
    });
});

// قائمة الموبايل
document.querySelectorAll('[data-menu-toggle]').forEach((btn) => {
    const menu = document.getElementById(btn.dataset.menuToggle);
    if (!menu) return;
    btn.addEventListener('click', () => {
        const open = menu.classList.toggle('hidden') === false;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    menu.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => menu.classList.add('hidden')));
});

// ⓘ الشروحات في الموقع (<x-help>): فتح/قفل، وأي ضغطة برّه بتقفل
document.addEventListener('click', (e) => {
    const toggle = e.target.closest('[data-help-toggle]');
    document.querySelectorAll('[data-help-body]').forEach((body) => {
        if (!toggle || body.parentElement !== toggle.parentElement) body.hidden = true;
    });
    if (toggle) {
        const body = toggle.parentElement.querySelector('[data-help-body]');
        body.hidden = !body.hidden;
    }
});

// 🔎 البحث بالمقاس في الرئيسية (بلوك الواجهة): تابات + الرسالة بتتبعت على واتساب بالمقاس
// (لما صفحات الكتالوج تخلص، نفس الفورم هيروح لنتايج البحث)
document.querySelectorAll('[data-size-search]').forEach((form) => {
    const tabs = form.querySelectorAll('[data-search-tab]');
    const panels = form.querySelectorAll('[data-search-panel]');
    let active = tabs[0]?.dataset.searchTab;

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            active = tab.dataset.searchTab;
            tabs.forEach((t) => t.setAttribute('aria-selected', t === tab ? 'true' : 'false'));
            panels.forEach((p) => { p.hidden = p.dataset.searchPanel !== active; });
        });
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const panel = form.querySelector(`[data-search-panel="${active}"]`);
        if (!panel) return;
        const values = {};
        panel.querySelectorAll('select, input:not([type=hidden])').forEach((f) => { values[f.name] = f.value.trim(); });
        const required = panel.querySelector('input[required]');
        if (required && !required.value.trim()) { required.focus(); return; }
        const template = panel.querySelector('input[name=msg]')?.value || '';
        const text = template.replace(/\{(\w)\}/g, (_, k) => values[k] || '').replace(/\s{2,}/g, ' ').trim();
        const url = `${form.dataset.wa}?text=${encodeURIComponent(text)}`;
        window.open(url, '_blank', 'noopener');
    });
});
