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
