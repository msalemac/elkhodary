/* 🔒 وضع الأسعار (R-4) — بيشتغل بس لو فيه كوكي pm_until (يعني الموظف دخل بالرمز)
   الأسعار بتيجي من /price-mode/prices بالكوكي HttpOnly — مش موجودة في HTML الصفحة */
(() => {
    const until = +((document.cookie.match(/(?:^|;\s*)pm_until=(\d+)/) || [])[1] || 0);
    if (!until) return;
    const left = () => until - Math.floor(Date.now() / 1000);
    const back = encodeURIComponent(location.pathname + location.search);
    const end = (why) => { location.href = '/price-mode/end?why=' + (why || 'exit') + '&back=' + back; };
    if (left() <= 0) return end('timeout');

    const bar = document.createElement('div');
    bar.className = 'pm-bar';
    bar.innerHTML = '<span>💰 وضع الأسعار</span><b class="pm-t" dir="ltr"></b><button type="button">خروج</button>';
    bar.querySelector('button').addEventListener('click', () => end('exit'));
    document.body.prepend(bar);
    document.body.classList.add('pm-on');
    const t = bar.querySelector('.pm-t');
    const tick = () => {
        const s = left();
        if (s <= 0) return end('timeout');
        t.textContent = '⏱ ' + Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
    };
    tick();
    setInterval(tick, 1000);

    // الأكواد اللي في الصفحة: كروت الأصناف + كود صفحة الصنف
    const re = /\b([A-Z]{1,5}-\d{1,7})\b/;
    const spots = [];
    document.querySelectorAll('.code').forEach((el) => {
        const m = (el.textContent || '').match(re);
        if (m && !el.dataset.pm) { el.dataset.pm = m[1]; spots.push([m[1], el]); }
    });
    if (!spots.length) return;
    const codes = [...new Set(spots.map((s) => s[0]))].slice(0, 80);
    const money = (v) => Math.round(v).toLocaleString('ar-EG');
    fetch('/price-mode/prices?codes=' + encodeURIComponent(codes.join(',')), { credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store' })
        .then((r) => (r.status === 401 ? end('timeout') : r.json()))
        .then((j) => {
            if (!j || !j.ok) return;
            spots.forEach(([code, el]) => {
                const it = j.items[code];
                const b = document.createElement('span');
                b.className = 'pm-badge';
                if (!it) { b.textContent = '—'; } else {
                    const p = it.price === null ? 'من غير سعر' : Array.isArray(it.price) ? money(it.price[0]) + ' – ' + money(it.price[1]) + ' ج' : money(it.price) + ' ج';
                    b.innerHTML = '<b></b><i></i>';
                    b.querySelector('b').textContent = p;
                    b.querySelector('i').textContent = it.status === 'sold' ? 'اتباع' : 'متاح ' + (+it.avail).toLocaleString('ar-EG');
                    // F-84: أقصى خصم وأقل سعر
                    if (it.min !== null && it.min !== undefined) {
                        const d = document.createElement('small');
                        d.className = 'pm-disc';
                        d.textContent = +it.disc > 0 ? 'خصم لحد ' + (+it.disc).toLocaleString('ar-EG') + '٪ · أقل ' + money(it.min) + ' ج' : 'من غير خصم';
                        b.appendChild(d);
                    }
                    if (it.status === 'sold' || +it.avail <= 0) b.classList.add('out');
                }
                el.after(b);
            });
        })
        .catch(() => {});
})();
