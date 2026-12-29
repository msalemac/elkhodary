// 🛞 واجهة المعرض (STEP 14+) — JS عادي من غير build ولا مكتبات.
// استفسر (data-ask) · التكبير (data-zoom) · تابات البحث (data-search) · معرض الصفحة (data-gallery) · فورمات AJAX (data-ajax)
(() => {
    const $ = (id) => document.getElementById(id);
    let lastFocus = null;

    const open = (id) => {
        const ov = $(id);
        if (!ov) return;
        lastFocus = document.activeElement;
        ov.hidden = false;
        ov.classList.add('open');
        ov.querySelector('[data-close]')?.focus();
    };
    const closeAll = () => {
        document.querySelectorAll('.ov.open').forEach((o) => { o.classList.remove('open'); o.hidden = true; });
        $('lbin')?.classList.remove('z');
        const img = $('lbImg');
        if (img) img.style.transform = '';
        lastFocus?.focus?.();
    };
    const parse = (s) => { try { return JSON.parse(s); } catch (e) { return null; } };

    // ── استفسر
    const ask = (d) => {
        $('askTitle').textContent = d.title || '';
        $('askCode').textContent = d.code || '';
        $('askThumb').innerHTML = d.img ? `<img src="${d.img}" alt="">` : '';
        const wa = $('askWa');
        if (wa) { wa.href = d.wa || '#'; wa.hidden = !d.wa; }
        const form = $('cbForm');
        if (form) {
            form.reset();
            form.querySelector('[name=item_id]') && (form.querySelector('[name=item_id]').value = d.item || '');
            form.querySelector('[name=subject]') && (form.querySelector('[name=subject]').value = d.title || '');
            form.querySelectorAll('.ok,.err').forEach((m) => { m.hidden = true; });
        }
        open('ask');
    };

    // ── التكبير
    let lbList = [], lbI = 0;
    const drawLb = () => {
        $('lbImg').src = lbList[lbI] || '';
        $('lbCount').textContent = lbList.length > 1 ? `${lbI + 1} / ${lbList.length}` : '';
        $('lbin').classList.remove('z');
        $('lbImg').style.transform = '';
    };
    const zoom = (list, i = 0) => { lbList = list.filter(Boolean); lbI = i; if (!lbList.length) return; drawLb(); open('lb'); };
    const step = (n) => { if (lbList.length < 2) return; lbI = (lbI + n + lbList.length) % lbList.length; drawLb(); };
    $('lbPrev')?.addEventListener('click', () => step(-1));
    $('lbNext')?.addEventListener('click', () => step(1));
    $('lbin')?.addEventListener('click', (e) => {
        const box = $('lbin'), img = $('lbImg');
        if (box.classList.toggle('z')) {
            const r = box.getBoundingClientRect();
            img.style.transformOrigin = `${(e.clientX - r.left) / r.width * 100}% ${(e.clientY - r.top) / r.height * 100}%`;
            img.style.transform = 'scale(2.2)';
        } else img.style.transform = '';
    });
    // سحب للتقليب على الموبايل
    let sx = null;
    $('lbin')?.addEventListener('touchstart', (e) => { sx = e.touches[0].clientX; }, { passive: true });
    $('lbin')?.addEventListener('touchend', (e) => {
        if (sx === null || $('lbin').classList.contains('z')) return;
        const dx = e.changedTouches[0].clientX - sx; sx = null;
        if (Math.abs(dx) > 40) step(dx < 0 ? 1 : -1);
    });

    document.addEventListener('click', (e) => {
        const t = e.target.closest('[data-ask],[data-zoom],[data-close],[data-open]');
        if (!t) { if (e.target.classList?.contains('ov')) closeAll(); return; }
        if (t.dataset.open) { open(t.dataset.open); return; }
        if (t.dataset.ask) { const d = parse(t.dataset.ask); if (d) ask(d); }
        else if (t.dataset.zoom) { const d = parse(t.dataset.zoom); if (d) zoom(d, +(t.dataset.index || 0)); }
        else if (t.hasAttribute('data-close')) closeAll();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAll();
        if ($('lb')?.classList.contains('open')) { if (e.key === 'ArrowLeft') step(1); if (e.key === 'ArrowRight') step(-1); }
    });

    // ── تابات (البحث وغيره): [data-tabs] > [data-tab=x] + [data-panel=x]
    document.querySelectorAll('[data-tabs]').forEach((box) => {
        const tabs = box.querySelectorAll('[data-tab]');
        tabs.forEach((tab) => tab.addEventListener('click', () => {
            tabs.forEach((t) => t.setAttribute('aria-selected', t === tab ? 'true' : 'false'));
            box.querySelectorAll('[data-panel]').forEach((p) => {
                const on = p.dataset.panel === tab.dataset.tab;
                p.hidden = !on;
                p.querySelectorAll('select,input').forEach((f) => { f.disabled = !on; });
            });
        }));
        tabs[0]?.click();
    });

    // ── قوائم مرتبطة: <select data-depends="id-الأب" data-map='{"قيمة الأب":["…"]}'>
    document.querySelectorAll('select[data-depends]').forEach((sel) => {
        const parent = $(sel.dataset.depends), map = parse(sel.dataset.map) || {}, first = sel.options[0]?.outerHTML || '';
        parent?.addEventListener('change', () => {
            sel.innerHTML = first + (map[parent.value] || []).map((v) => `<option>${v}</option>`).join('');
        });
    });

    // ── معرض صفحة الصنف: [data-gallery] — الصور المصغّرة بتغيّر الكبيرة، والكبيرة بتكبّر
    document.querySelectorAll('[data-gallery]').forEach((g) => {
        const list = parse(g.dataset.gallery) || [];
        const main = g.querySelector('[data-main]');
        let i = 0;
        const show = (n) => {
            i = n;
            main.querySelector('img').src = list[i].web;
            g.querySelectorAll('[data-thumb]').forEach((b) => b.classList.toggle('on', +b.dataset.thumb === i));
        };
        g.querySelectorAll('[data-thumb]').forEach((b) => b.addEventListener('click', () => show(+b.dataset.thumb)));
        main?.addEventListener('click', () => zoom(list.map((x) => x.large || x.web), i));
        let gx = null;
        main?.addEventListener('touchstart', (e) => { gx = e.touches[0].clientX; }, { passive: true });
        main?.addEventListener('touchend', (e) => {
            if (gx === null || list.length < 2) return;
            const dx = e.changedTouches[0].clientX - gx; gx = null;
            if (Math.abs(dx) > 40) show((i + (dx < 0 ? 1 : -1) + list.length) % list.length);
        });
    });

    // ── فورمات AJAX (اطلب نكلمك · بلّغني): data-ajax ← JSON {ok, message}
    document.addEventListener('submit', async (e) => {
        const f = e.target.closest('form[data-ajax]');
        if (!f) return;
        e.preventDefault();
        const ok = f.querySelector('.ok') || f.parentElement.querySelector(':scope > .ok'), err = f.querySelector('.err') || f.parentElement.querySelector(':scope > .err'), btn = f.querySelector('[type=submit]');
        ok && (ok.hidden = true); err && (err.hidden = true); btn && (btn.disabled = true);
        try {
            const res = await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json().catch(() => ({}));
            if (res.ok) { f.reset(); if (ok) { ok.textContent = data.message || ok.textContent; ok.hidden = false; } }
            else if (err) { err.textContent = data.message || Object.values(data.errors || {})[0]?.[0] || err.textContent; err.hidden = false; }
        } catch (x) { err && (err.hidden = false); }
        btn && (btn.disabled = false);
    });

    // ── فلاتر القسم: أي تغيير ← تتبعت لوحدها (والخانات الفاضية ما بتدخلش الرابط)
    document.addEventListener('change', (e) => {
        const el = e.target.closest('select, input');
        const f = el?.form;
        if (!f || !(f.hasAttribute('data-autosubmit') || el.hasAttribute('data-autosubmit'))) return;
        [...f.elements].forEach((x) => { if (x.name && x.value === '') x.disabled = true; });
        f.querySelectorAll('[name=page]').forEach((x) => x.remove());
        f.submit();
    });

    // ── مشاركة الصنف: data-share='{"url","text"}' ← مشاركة الموبايل، أو نسخ الرابط
    document.addEventListener('click', async (e) => {
        const b = e.target.closest('[data-share]');
        if (!b) return;
        const d = parse(b.dataset.share) || {};
        if (navigator.share) { try { await navigator.share({ title: d.text, text: d.text, url: d.url }); } catch (x) {} return; }
        try {
            await navigator.clipboard.writeText(d.url);
            const old = b.lastChild.textContent; b.lastChild.textContent = ' ✓';
            setTimeout(() => { b.lastChild.textContent = old; }, 1600);
        } catch (x) { window.prompt('', d.url); }
    });

    // ── ملحوظة الشرح تحت الهيدر (STEP 21b): "فهمت" ← ما تظهرش تاني على الجهاز ده
    const store = { get: (k) => { try { return localStorage.getItem(k); } catch (x) { return null; } },
                    set: (k, v) => { try { localStorage.setItem(k, v); } catch (x) {} } };
    const hb = $('helpBar');
    if (hb && !store.get('helpbar_ok')) hb.hidden = false;
    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-helpbar-ok]')) return;
        store.set('helpbar_ok', '1');
        if (hb) hb.hidden = true;
    });

    // ── التطبيق (STEP 21b — PWA): service worker + "سطّب" من تاني زيارة (ومش بيتكرر لو رفض)
    const sw = document.body.dataset.sw;
    if (sw && 'serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register(sw, { scope: '/' }).catch(() => {}));
        let counted = true;
        try { counted = !!sessionStorage.getItem('visit_counted'); if (!counted) sessionStorage.setItem('visit_counted', '1'); } catch (x) {}
        const visits = (+store.get('visits') || 0) + (counted ? 0 : 1);
        if (!counted) store.set('visits', visits);
        const bar = $('installBar');
        const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
        const canAsk = bar && document.body.dataset.install === '1' && visits >= 2 && !standalone && !store.get('install_no');
        let deferred = null;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault(); deferred = e;
            if (canAsk) bar.hidden = false;
        });
        if (canAsk && (/iphone|ipad|ipod/i.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1))) {
            bar.querySelector('[data-ios]').hidden = false;
            bar.querySelector('[data-android]').hidden = true;
            bar.querySelector('[data-install-yes]').hidden = true;
            bar.hidden = false;
        }
        bar?.querySelector('[data-install-yes]')?.addEventListener('click', async () => {
            bar.hidden = true;
            if (deferred) { deferred.prompt(); await deferred.userChoice.catch(() => {}); deferred = null; }
        });
        bar?.querySelector('[data-install-no]')?.addEventListener('click', () => { store.set('install_no', '1'); bar.hidden = true; });
    }

    // ── ⓘ للعميل (FIX-41): فتح/قفل الشرح · واحد بس مفتوح · برّه أو Esc يقفل
    // CLOSE-4: 👍👎 على الشرح ← /help/f (GET، من غير بيانات شخصية)
    const helpFb = (q, t) => {
        const k = q.querySelector('[data-qh-key]')?.dataset.qhKey;
        if (!k) return;
        try { fetch(`/help/f?${new URLSearchParams({ k, a: 'customer', t })}`, { keepalive: true }); } catch (x) {}
    };
    document.addEventListener('click', (e) => {
        const v = e.target.closest('[data-qh-vote]');
        if (!v) return;
        e.preventDefault(); e.stopImmediatePropagation();   // FIX-112: الزرار بيتشال من الصفحة، فما يقفلش الشرح
        const fb = v.closest('.qh-fb');
        helpFb(v.closest('.qh-pop').qhHome, v.dataset.qhVote);
        fb.innerHTML = `<small>${fb.dataset.thanks || 'شكرًا ✓'}</small>`;
    }, true);
    // FIX-112: الشرح بيتنقل لآخر الصفحة وهو مفتوح (position:fixed) — كان بيتقص جوه الجداول والكروت (overflow:hidden)
    const qhPop = (q) => q.qhPop || (q.qhPop = Object.assign(q.querySelector('.qh-pop'), { qhHome: q }));
    const closeQh = (except) => document.querySelectorAll('.qh.is-open').forEach((q) => {
        if (q === except) return;
        const pop = qhPop(q);
        q.classList.remove('is-open'); pop.hidden = true; pop.classList.remove('qh-float'); q.appendChild(pop);
        q.querySelector('[data-qh-toggle]')?.setAttribute('aria-expanded', 'false');
    });
    const placeQh = (b, pop) => {
        const r = b.getBoundingClientRect(), w = Math.min(300, innerWidth - 16);
        pop.style.width = w + 'px';
        const left = Math.max(8, Math.min(innerWidth - 8 - w, (document.dir === 'rtl' ? r.right - w + 10 : r.left - 10)));
        const h = pop.offsetHeight, below = r.bottom + 8 + h <= innerHeight - 8;
        pop.style.left = left + 'px';
        pop.style.top = Math.max(8, below ? r.bottom + 8 : r.top - 8 - h) + 'px';
    };
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-qh-toggle]');
        if (!b) { if (!e.target.closest('.qh-pop')) closeQh(); return; }
        e.preventDefault(); e.stopPropagation();
        const q = b.closest('.qh'), pop = qhPop(q), opening = pop.hidden;
        closeQh(opening ? q : null);
        if (!opening) { closeQh(); return; }
        document.body.appendChild(pop); pop.classList.add('qh-float'); pop.hidden = false;
        q.classList.add('is-open'); b.setAttribute('aria-expanded', 'true');
        placeQh(b, pop);
        helpFb(q, 'view');   // CLOSE-4: عدّ الفتح
    }, true);
    addEventListener('scroll', () => closeQh(), { passive: true });
    addEventListener('resize', () => closeQh());
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeQh(); });

    // ── الفلاتر من تحت على الموبايل (FIX-41)
    const fp = $('filtPanel');
    const filt = (on) => { if (!fp) return; fp.classList.toggle('open', on); document.body.classList.toggle('filt-open', on); };
    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-filt-open]')) filt(true);
        else if (e.target.closest('[data-filt-close]') || (document.body.classList.contains('filt-open') && !e.target.closest('#filtPanel'))) filt(false);
    });

    // ── 🛞 "اختار لعربيتك" (STEP 25) + "هيركب على عربيتي؟" (STEP 26): الماركة ← الموديل ← السنة (← الفئة)
    //     form[data-fit-car] — جوه [data-fit-box] بيودّي لصفحة النتيجة · وبـ data-check بيفحص الطقم ده ويعرض النتيجة جنبه
    const esc2 = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    document.querySelectorAll('form[data-fit-car]').forEach((f) => {
        const holder = f.closest('[data-fit-box]');
        const api = f.dataset.api || holder?.dataset.api, base = holder?.dataset.result;
        const check = f.dataset.check, wrap = f.closest('.fit-check');
        const [mk, md, yr, tr] = ['make', 'model', 'year', 'car'].map((n) => f.elements[n]);
        const trimWrap = f.querySelector('.fit-trim'), btn = f.querySelector('button[type=submit]');
        const pick = mk.options[0]?.textContent || '';
        let single = null;
        const fill = (sel, rows, map) => {
            sel.innerHTML = `<option value="">${esc2(pick)}</option>` + rows.map((r) => { const [v, l] = map(r); return `<option value="${esc2(v)}">${esc2(l)}</option>`; }).join('');
            sel.disabled = !rows.length;
        };
        const get = (path, q) => fetch(`${api}/${path}?${new URLSearchParams(q)}`, { headers: { Accept: 'application/json' } }).then((r) => r.ok ? r.json() : []).catch(() => []);
        const ok = () => mk.value && md.value && yr.value && (trimWrap.hidden ? (!check || single) : tr.value);
        const ready = () => { btn.disabled = !ok(); };
        const reset = (...sels) => { sels.forEach((x) => fill(x, [], () => [])); trimWrap.hidden = true; tr.disabled = true; single = null; ready(); };
        mk.addEventListener('change', async () => { reset(md, yr); if (mk.value) fill(md, await get('models', { make: mk.value }), (r) => [r.slug, r.label]); });
        md.addEventListener('change', async () => { reset(yr); if (md.value) fill(yr, await get('years', { make: mk.value, model: md.value }), (y) => [y, y]); });
        yr.addEventListener('change', async () => {
            trimWrap.hidden = true; tr.disabled = true; single = null; ready();
            if (!yr.value) return;
            const trims = await get('trims', { make: mk.value, model: md.value, year: yr.value });
            if (trims.length > 1) {
                fill(tr, trims, (t) => [t.id, t.label]);
                if (!check) tr.insertAdjacentHTML('beforeend', `<option value="unsure">${esc2(f.dataset.unsure || 'مش متأكد')}</option>`);
                trimWrap.hidden = false;
            } else if (trims.length === 1) {
                single = trims[0].id;
            }
            ready();
        });
        tr.addEventListener('change', ready);

        // "هيركب على عربيتي؟" — النتيجة + العربية بتتفتكر على الجهاز ده
        const out = wrap?.querySelector('[data-fit-out]'), saved = wrap?.querySelector('[data-fit-saved]');
        const store2 = { get: () => { try { return JSON.parse(localStorage.getItem('fit_car') || 'null'); } catch (x) { return null; } },
                         set: (v) => { try { v ? localStorage.setItem('fit_car', JSON.stringify(v)) : localStorage.removeItem('fit_car'); } catch (x) {} } };
        const runCheck = async (carId) => {
            if (!out) return;
            const acc = wrap.querySelector('[data-fit-acc]'); if (acc) acc.open = true;   // FIX-101
            out.hidden = false; out.innerHTML = '…';
            const r = await fetch(`${check}?${new URLSearchParams({ item: f.dataset.item, car: carId })}`, { headers: { Accept: 'application/json' } }).then((x) => x.ok ? x.json() : null).catch(() => null);
            if (!r) { out.innerHTML = '⚠'; return; }
            out.className = `fit-check-out ${r.status}`;
            out.innerHTML = `<b>${esc2(r.title)}</b><small>${esc2(r.car)}</small>${(r.notes || []).length ? '<ul>' + r.notes.map((n) => `<li>${esc2(n)}</li>`).join('') + '</ul>' : ''}`
                + `<a href="${esc2(r.url)}">${esc2(wrap.dataset.more || 'شوف كل اللي يركب على عربيتك ←')}</a>`;
            store2.set({ id: carId, label: r.car });
            if (saved) { saved.hidden = false; saved.querySelector('[data-fit-saved-label]').textContent = r.car; f.hidden = true; }
        };
        if (check) {
            const mine = store2.get();
            if (mine?.id) runCheck(mine.id);
            wrap.querySelector('[data-fit-forget]')?.addEventListener('click', () => { store2.set(null); saved.hidden = true; out.hidden = true; f.hidden = false; });
        }

        f.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!ok()) { ready(); return; }
            const carId = !trimWrap.hidden ? tr.value : single;
            if (check) { runCheck(carId); return; }
            const q = !trimWrap.hidden && tr.value ? (tr.value === 'unsure' ? '?unsure=1' : `?car=${encodeURIComponent(tr.value)}`) : '';
            const url = `${base}/${encodeURIComponent(mk.value)}/${encodeURIComponent(md.value)}/${encodeURIComponent(yr.value)}${q}`;
            if (holder?.dataset.newtab) window.open(url, '_blank', 'noopener'); else location.href = url;   // FIX-69
        });
    });

    // ── 🔎 اقتراحات البحث (CLOSE-3): input[data-suggest] ← قايمة تحت الخانة (أسهم + Enter · Esc يقفل)
    document.querySelectorAll('input[data-suggest]').forEach((inp) => {
        const url = inp.dataset.suggest;
        if (!url) return;
        const box = document.createElement('div');
        box.className = 'sugg'; box.hidden = true; box.setAttribute('role', 'listbox');
        inp.parentElement.style.position = 'relative';
        inp.insertAdjacentElement('afterend', box);
        let t = null, idx = -1, last = '';
        const esc3 = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const close = () => { box.hidden = true; idx = -1; };
        const mark = () => box.querySelectorAll('a').forEach((a, i) => a.classList.toggle('on', i === idx));
        inp.addEventListener('input', () => {
            clearTimeout(t);
            const q = inp.value.trim();
            if (q.length < 2) { close(); return; }
            t = setTimeout(async () => {
                if (q === last) return;
                last = q;
                const rows = await fetch(`${url}?${new URLSearchParams({ q })}`, { headers: { Accept: 'application/json' } }).then((r) => r.ok ? r.json() : []).catch(() => []);
                if (inp.value.trim() !== q) return;
                box.innerHTML = rows.map((r) => `<a href="${esc3(r.u)}" role="option"><span>${esc3(r.t)}</span>${r.s ? `<small>${esc3(r.s)}</small>` : ''}</a>`).join('');
                box.hidden = !rows.length; idx = -1;
            }, 250);
        });
        inp.addEventListener('keydown', (e) => {
            const links = box.querySelectorAll('a');
            if (box.hidden || !links.length) return;
            if (e.key === 'ArrowDown') { idx = (idx + 1) % links.length; mark(); e.preventDefault(); }
            else if (e.key === 'ArrowUp') { idx = (idx - 1 + links.length) % links.length; mark(); e.preventDefault(); }
            else if (e.key === 'Enter' && idx >= 0) { location.href = links[idx].href; e.preventDefault(); }
            else if (e.key === 'Escape') close();
        });
        document.addEventListener('click', (e) => { if (!box.contains(e.target) && e.target !== inp) close(); });
    });

    // ── 📈 ضغطات واتساب (CLOSE-2): أي لينك wa.me ← /t/wa (الصفحة ونوعها بس — من غير بيانات شخصية)
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href*="wa.me/"], a[href*="api.whatsapp.com"]');
        if (!a) return;
        const path = location.pathname;
        const p = path === '/' ? 'home' : path.startsWith('/fitment') ? 'fitment' : path.startsWith('/contact') ? 'contact'
            : document.querySelector('[data-gallery]') ? 'item' : document.querySelector('#filtPanel, [data-filt-open]') ? 'category' : 'other';
        const i = p === 'item' ? (document.querySelector('input[name=item_id]')?.value || document.querySelector('[data-fit-car][data-item]')?.dataset.item || '') : '';
        try { fetch(`/t/wa?${new URLSearchParams({ p, i, u: path.slice(0, 200) })}`, { keepalive: true, credentials: 'omit' }); } catch (x) {}
    }, { capture: true });

    // ── فورم بيكوّن رسالة واتساب: <form data-wa="https://wa.me/…" data-template="عربيتي {make} {model} …">
    document.addEventListener('submit', (e) => {
        const f = e.target.closest('form[data-wa]');
        if (!f) return;
        e.preventDefault();
        // S-2: اختيارات الخدمة (radio/checkbox [data-opt]) ← "النوع: طنابير، ديسكات · المكان: أمامي"
        const opts = f.querySelector('input[type=hidden][name=opts]');
        if (opts) {
            const g = {};
            f.querySelectorAll('[data-opt]:checked').forEach((i) => { (g[i.dataset.group] ||= []).push(i.value); });
            opts.value = Object.entries(g).map(([k, v]) => `${k}: ${v.join('، ')}`).join(' · ');
        }
        const vals = Object.fromEntries(new FormData(f).entries());
        const text = (f.dataset.template || '').replace(/\{(\w+)\}/g, (_, k) => (vals[k] || '').trim()).replace(/\s{2,}/g, ' ').trim();
        window.open(`${f.dataset.wa}${f.dataset.wa.includes('?') ? '&' : '?'}text=${encodeURIComponent(text)}`, '_blank', 'noopener');
    });

    // ── صفحة الصنف: زرار ثابت تحت على الموبايل
    if (document.querySelector('.sticky-cta')) document.body.classList.add('has-cta');

    // ── H-1: فيديوهات — يوتيوب بيتحمّل لما تدوس بس · أسهم الشريط
    document.addEventListener('click', (e) => {
        const yt = e.target.closest('[data-yt]');
        if (yt) {
            const f = document.createElement('iframe');
            f.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(yt.dataset.yt) + '?autoplay=1&rel=0';
            f.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture';
            f.allowFullscreen = true;
            f.title = yt.getAttribute('aria-label') || 'video';
            yt.replaceWith(f);
            return;
        }
        const nav = e.target.closest('[data-vnav]');
        if (nav) {
            const track = nav.closest('[data-vbox]')?.querySelector('[data-vtrack]');
            if (!track) return;
            const rtl = getComputedStyle(track).direction === 'rtl';
            const dir = (nav.dataset.vnav === 'next' ? 1 : -1) * (rtl ? -1 : 1);
            track.scrollBy({ left: dir * track.clientWidth * 0.85, behavior: 'smooth' });
        }
    });

    // ── S-4: بحث فوري في /faq (من غير تشكيل/همزات) + فتح السؤال من #qID
    const fq = document.querySelector('[data-faq-search]');
    if (fq) {
        const norm = (t) => (t || '').toLowerCase().replace(/[\u064B-\u0652]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه');
        const items = [...document.querySelectorAll('[data-faq-item]')].map((d) => [d, norm(d.textContent)]);
        const empty = document.querySelector('[data-faq-empty]');
        fq.addEventListener('input', () => {
            const words = norm(fq.value).split(/\s+/).filter(Boolean);
            let shown = 0;
            items.forEach(([d, t]) => { const ok = words.every((w) => t.includes(w)); d.hidden = !ok; d.open = ok && words.length > 0; shown += ok; });
            document.querySelectorAll('[data-faq-group]').forEach((g) => { g.hidden = !g.querySelector('[data-faq-item]:not([hidden])'); });
            if (empty) empty.hidden = shown > 0;
        });
    }
    if (location.hash.startsWith('#q')) { const d = document.querySelector(location.hash + '[data-faq-item]'); if (d) d.open = true; }
})();

// ── FIX-69: صندوق "اختار لعربيتك" — مؤشر التابات · ظهور عند السكرول · النافذة · تاب جديد
(() => {
    const colors = { car: '#E31E24', tire: '#2563EB', rim: '#D97706' };
    document.querySelectorAll('.fit-tabs2').forEach((bar) => {
        const ink = bar.querySelector('.stabs-ink');
        const move = () => {
            const on = bar.querySelector('[aria-selected=true]');
            if (!on || !ink) return;
            const b = bar.getBoundingClientRect(), r = on.getBoundingClientRect();
            const start = getComputedStyle(bar).direction === 'rtl' ? b.right - r.right : r.left - b.left;
            ink.style.width = r.width + 'px';
            ink.style.transform = `translateX(${getComputedStyle(bar).direction === 'rtl' ? -start : start}px)`;
            ink.style.setProperty('--ink-c', colors[on.dataset.tab] || '');
        };
        bar.querySelectorAll('[data-tab]').forEach((t) => t.addEventListener('click', () => requestAnimationFrame(move)));
        new ResizeObserver(move).observe(bar);
        requestAnimationFrame(move);
    });

    if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const io = new IntersectionObserver((es) => es.forEach((e) => {
            if (e.isIntersecting) { e.target.classList.add('fw-show'); e.target.classList.remove('fw-hide'); io.unobserve(e.target); }
        }), { threshold: 0.15 });
        document.querySelectorAll('.fitbox').forEach((b) => {
            if (b.getBoundingClientRect().top > innerHeight) { b.classList.add('fw-hide'); io.observe(b); }
        });
    }

    const dlg = document.querySelector('[data-fw-dialog]');
    if (dlg) {
        document.querySelector('[data-fw-open]')?.addEventListener('click', () => {
            dlg.showModal();
            dlg.querySelectorAll('.fit-tabs2 [aria-selected=true]').forEach((t) => t.click());   // يحسب المؤشر بعد ما النافذة تبان
        });
        dlg.querySelector('[data-fw-close]')?.addEventListener('click', () => dlg.close());
        dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
    }
})();

/* FIX-76: الزرار العايم "اختار لعربيتك" بيتخفى لما الفوتر يبان (كان بيغطي مواعيد العمل) */
(() => {
    const foot = document.querySelector('.s-footer');
    if (!foot || !('IntersectionObserver' in window) || !document.querySelector('.fw-fab')) return;
    new IntersectionObserver(([e]) => document.body.classList.toggle('at-foot', e.isIntersecting), { rootMargin: '0px 0px -40px 0px' }).observe(foot);
})();

/* FIX-90: الجداول على الموبايل كارت لكل صف — اسم العمود بيتحط في data-th لكل خانة (حتى الصفوف اللي بتتبني بالـ JS) */
(() => {
    const label = (table) => {
        const heads = [...table.querySelectorAll('thead th')].map((th) => {
            const c = th.cloneNode(true);
            c.querySelectorAll('.qh').forEach((q) => q.remove());   // من غير زرار ⓘ
            return c.textContent.trim();
        });
        table.querySelectorAll('tbody tr').forEach((tr) => {
            let col = 0;
            [...tr.children].forEach((td) => {
                const span = td.colSpan || 1;
                if (!td.hasAttribute('data-th')) td.setAttribute('data-th', span > 1 ? '' : (heads[col] || ''));
                // الأرقام اللاتيني (205/55 R16) جوه span ltr — عشان الكارت نفسه يفضل يمين وشمال صح
                if (td.classList.contains('ltr') && !td.querySelector(':scope > .ltr-in')) {
                    const w = document.createElement('span');
                    w.className = 'ltr-in'; w.dir = 'ltr';
                    while (td.firstChild) w.appendChild(td.firstChild);
                    td.appendChild(w);
                }
                col += span;
            });
        });
    };
    document.querySelectorAll('table.fit-table.stack').forEach((t) => {
        label(t);
        const body = t.tBodies[0];
        if (body) new MutationObserver(() => label(t)).observe(body, { childList: true });
    });
})();

// FIX-96: الكروت في الرئيسية بتظهر بنعومة وإنت نازل — اللي باين أول ما الصفحة تفتح ما بيتخبّاش، ومفيش حركة مع "تقليل الحركة"
(() => {
    const home = document.querySelector('.home2');
    const still = matchMedia('(prefers-reduced-motion: reduce)');
    if (!home || !('IntersectionObserver' in window) || still.matches) return;
    const io = new IntersectionObserver((es) => es.forEach((e) => {
        if (!e.isIntersecting) return;
        e.target.classList.add('rv-in');
        io.unobserve(e.target);
        e.target.addEventListener('transitionend', () => e.target.classList.remove('rv', 'rv-in'), { once: true });
    }), { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });
    const els = [...home.querySelectorAll('.head, .cat, .grid > .card, .sbox, .why-i, .rvw, .vis')];
    els.forEach((el, i) => {
        if (el.getBoundingClientRect().top < innerHeight) return;
        el.classList.add('rv');
        el.style.setProperty('--rv-d', (i % 4) * 70 + 'ms');
        io.observe(el);
    });
    still.addEventListener('change', () => { if (still.matches) els.forEach((el) => el.classList.remove('rv', 'rv-in')); });
})();

// FIX-99: الهيدر بيبان أوضح (ظل وتغبيش) لما تنزل في الصفحة
(() => {
    const h = document.querySelector('.s-header');
    if (!h) return;
    let on = null;
    const tick = () => { const v = scrollY > 8; if (v !== on) { on = v; h.classList.toggle('is-scrolled', v); } };
    addEventListener('scroll', tick, { passive: true });
    tick();
})();

// FIX-116: "وصل حديثًا" على الموبايل — 4 أصناف في الصفحة وترقيم تحتها (بدل السحب بالعرض)
(() => {
    const mq = matchMedia('(max-width: 640px)'), PER = 4;
    const grids = [...document.querySelectorAll('.home2 .grid')].filter((g) => g.querySelectorAll(':scope > .card').length > PER);
    const show = (g, p) => {
        const cards = [...g.querySelectorAll(':scope > .card')];
        cards.forEach((c, i) => c.classList.toggle('hp-off', mq.matches && (i < p * PER || i >= (p + 1) * PER)));
        g.nextElementSibling?.querySelectorAll('button').forEach((b, i) => (i === p ? b.setAttribute('aria-current', 'page') : b.removeAttribute('aria-current')));
    };
    grids.forEach((g) => {
        const pages = Math.ceil(g.querySelectorAll(':scope > .card').length / PER);
        const nav = document.createElement('nav');
        nav.className = 'pager hpager'; nav.setAttribute('aria-label', 'الصفحات');
        for (let i = 0; i < pages; i++) {
            const b = document.createElement('button');
            b.type = 'button'; b.textContent = String(i + 1); b.setAttribute('aria-label', `صفحة ${i + 1}`);
            b.addEventListener('click', () => { show(g, i); g.scrollIntoView({ block: 'start', behavior: 'smooth' }); });
            nav.appendChild(b);
        }
        g.after(nav);
        const sync = () => { nav.hidden = !mq.matches; show(g, 0); };
        sync(); mq.addEventListener('change', sync);
    });
})();
