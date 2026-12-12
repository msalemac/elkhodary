/*
 * 🛞 أدوات المقاسات (STEP 22 — الملف 01 §9.4، §10) — نفس معادلات Modules\Catalog\Support\TireMath:
 *   القطر الكلي = قطر الجنط × 25.4 + 2 × (العرض × النسبة ÷ 100)
 *   العداد 100 = 100 × (الجديد ÷ الأصلي) · الارتفاع = (الفرق ÷ 2) مم · اللفّات/كم = 1,000,000 ÷ المحيط
 * الإعدادات والجداول من <script id="fitConfig"> (الحدود · المخزون · مؤشر الحمل · السرعة · النصوص).
 */
(() => {
    const cfgEl = document.getElementById('fitConfig');
    if (!cfgEl) return;
    const C = JSON.parse(cfgEl.textContent || '{}');
    const T = C.t || {};
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const digits = (s) => String(s || '').replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
    const fmt = (n, d = 1) => Number(n).toFixed(d).replace(/\.0+$/, '');
    const tr = (s, vars) => String(s || '').replace(/:(\w+)/g, (_, k) => (vars[k] ?? ''));

    const dia = (w, r, d) => d * 25.4 + 2 * (w * r / 100);
    const side = (w, r) => w * r / 100;
    const circ = (D) => Math.PI * D;
    const revs = (D) => 1e6 / circ(D);
    const sizeStr = (w, r, d) => `${w}/${r} R${d}`;
    const parse = (s) => {
        const m = digits(s).toUpperCase().match(/(\d{3})\s*[/\\\-\s]\s*(\d{2})\s*(?:Z?R|-|\/|\s)?\s*(\d{2})/);
        if (!m) return null;
        const [w, r, d] = [+m[1], +m[2], +m[3]];
        return (w >= 125 && w <= 355 && r >= 25 && r <= 85 && d >= 12 && d <= 26) ? [w, r, d] : null;
    };
    const rate = (pct) => {
        const a = Math.abs(pct);
        if (a <= C.excellent) return ['ok', T.excellent];
        if (a <= C.max) return ['warn', T.ok];
        return ['bad', '—'];
    };
    const heightTxt = (mm) => Math.abs(mm) < 0.5 ? T.same : `${mm > 0 ? T.higher : T.lower} ${fmt(Math.abs(mm))} ${T.mm}`;
    const stockCell = (w, r, d) => {
        if (!C.stock) return '';
        const hit = C.stock[`${w}/${r}/${d}`];
        if (hit) return `<a class="fit-stock yes" href="${esc(hit.url)}">✔ ${esc(T.in_stock)}</a>`;
        if (!C.notifyBase) return '';
        const q = new URLSearchParams({ 'f[tire_width]': w, 'f[tire_ratio]': r, 'f[tire_diameter]': d });
        return `<a class="fit-stock no" href="${esc(C.notifyBase)}?${q}">🔔 ${esc(T.notify)}</a>`;
    };
    let waText = '';
    document.addEventListener('click', (e) => {
        const a = e.target.closest('[data-fit-wa]');
        if (!a || !C.wa) return;
        e.preventDefault();
        window.open(C.wa + (C.wa.includes('?') ? '&' : '?') + 'text=' + encodeURIComponent(waText || ''), '_blank', 'noopener');
    });

    const tool = document.querySelector('[data-fit]')?.dataset.fit;

    // ───────────────────────── 🧮 الحاسبة
    if (tool === 'calculator') {
        const W = $('cW'), R = $('cR'), D = $('cD'), rims = $('cRims');
        let rim = +rims.dataset.rim;
        const drawRims = (d) => {
            const list = [];
            for (let x = Math.max(13, d - 1); x <= Math.min(24, d + 3); x++) list.push(x);
            if (!list.includes(rim)) rim = d;
            rims.innerHTML = list.map((x) => `<a href="#" data-rim="${x}" class="${x === rim ? 'on' : ''}">${x}"${x === d ? ' · ' + esc(T.original) : ''}</a>`).join('');
        };
        rims.addEventListener('click', (e) => {
            const a = e.target.closest('[data-rim]'); if (!a) return;
            e.preventDefault(); rim = +a.dataset.rim; run();
        });
        const run = () => {
            const [w, r, d] = [+W.value, +R.value, +D.value];
            const okSize = w >= 125 && w <= 355 && r >= 25 && r <= 85 && d >= 12 && d <= 26;
            $('cErr').hidden = okSize; $('cErr').textContent = T.bad_size;
            if (!okSize) return;
            drawRims(d);
            const D0 = dia(w, r, d);
            $('cStats').innerHTML = [
                [T.total, `${fmt(D0)} ${T.mm}`], [T.side, `${fmt(side(w, r))} ${T.mm}`],
                [T.circ, `${fmt(circ(D0), 0)} ${T.mm}`], [T.revs, fmt(revs(D0), 0)],
            ].map(([k, v]) => `<div><small>${esc(k)}</small><b class="ltr">${esc(v)}</b></div>`).join('');

            const out = [];
            for (let ww = Math.max(125, w - C.widthRange); ww <= Math.min(355, w + C.widthRange); ww += 10) {
                for (let rr = 25; rr <= 85; rr += 5) {
                    const D1 = dia(ww, rr, rim), pct = (D1 - D0) / D0 * 100;
                    if (Math.abs(pct) <= C.max) out.push({ ww, rr, D1, pct, same: ww === w && rr === r && rim === d });
                }
            }
            out.sort((a, b) => (b.same - a.same) || Math.abs(a.pct) - Math.abs(b.pct));
            $('cAlts').innerHTML = out.length ? out.slice(0, 14).map((o) => {
                const [cls, label] = rate(o.pct);
                return `<tr class="${o.same ? 'orig' : ''}"><td class="ltr"><b>${sizeStr(o.ww, o.rr, rim)}</b>${o.same ? ` <small>${esc(T.original)}</small>` : ''}</td>
                    <td class="ltr">${fmt(o.D1)}</td>
                    <td><span class="pill ${cls}">${o.pct >= 0 ? '+' : ''}${fmt(o.pct)}% · ${esc(label)}</span></td>
                    <td class="ltr">${fmt(100 * o.D1 / D0)}</td>
                    <td>${esc(heightTxt((o.D1 - D0) / 2))}</td>
                    <td>${stockCell(o.ww, o.rr, rim)}</td></tr>`;
            }).join('') : `<tr><td colspan="6">${esc(T.none)}</td></tr>`;
            waText = tr(T.wa_calc, { size: sizeStr(w, r, d), rim: rim + '"' });
            history.replaceState(null, '', `?size=${w}/${r}R${d}&rim=${rim}`);
        };
        [W, R, D].forEach((el) => el.addEventListener('input', run));
        run();
    }

    // ───────────────────────── ⚖️ المقارنة
    if (tool === 'compare') {
        const A = $('cmpA'), B = $('cmpB');
        const run = () => {
            const a = parse(A.value), b = parse(B.value);
            $('cmpErr').hidden = !!(a && b); $('cmpErr').textContent = T.bad_size;
            if (!a || !b) return;
            const Da = dia(...a), Db = dia(...b), pct = (Db - Da) / Da * 100, [cls, label] = rate(pct);
            const rows = [
                [T.total, Da, Db, T.mm], [T.side, side(a[0], a[1]), side(b[0], b[1]), T.mm],
                [T.width, a[0], b[0], T.mm], [T.rim_d, a[2] * 25.4, b[2] * 25.4, T.mm],
                [T.circ, circ(Da), circ(Db), T.mm], [T.revs, revs(Da), revs(Db), ''],
            ];
            $('cmpTable').innerHTML = rows.map(([k, x, y, u]) => `<tr><td>${esc(k)}</td><td class="ltr">${fmt(x)} ${esc(u)}</td><td class="ltr">${fmt(y)} ${esc(u)}</td><td class="ltr">${y - x >= 0 ? '+' : ''}${fmt(y - x)}</td></tr>`).join('')
                + `<tr><td>${esc(T.speedo)}</td><td class="ltr">100</td><td class="ltr">${fmt(100 * Db / Da)}</td><td></td></tr>`
                + `<tr><td>${esc(T.height)}</td><td colspan="3">${esc(heightTxt((Db - Da) / 2))}</td></tr>`;
            $('cmpVerdict').innerHTML = `<span class="pill ${cls}">${pct >= 0 ? '+' : ''}${fmt(pct)}% · ${esc(label)}</span>
                <span>${esc(heightTxt((Db - Da) / 2))}</span>${stockCell(...b)}`;
            // الرسمة بالحجم النسبي: الحالي رمادي والجديد أحمر فوقه
            const max = Math.max(Da, Db), sc = 220 / max, cx = 200, base = 245;
            const wheel = (w, D, rimIn, color, op) => {
                const R = D * sc / 2, r = rimIn * 25.4 * sc / 2, cy = base - R;
                return `<circle cx="${cx}" cy="${cy}" r="${R}" fill="${color}" opacity="${op}"/><circle cx="${cx}" cy="${cy}" r="${r}" fill="#9ca3af" opacity="${op}"/>`;
            };
            $('cmpSvg').innerHTML = `<line x1="20" y1="${base}" x2="380" y2="${base}" stroke="#555" stroke-width="2"/>`
                + wheel(a[0], Da, a[2], '#6b7280', .55) + wheel(b[0], Db, b[2], 'var(--red,#e31e24)', .45)
                + `<text x="20" y="20" font-size="14" fill="#9ca3af">${sizeStr(...a)}</text><text x="380" y="20" font-size="14" text-anchor="end" fill="var(--red,#e31e24)">${sizeStr(...b)}</text>`;
            waText = tr(T.wa_compare, { a: sizeStr(...a), b: sizeStr(...b), diff: `${pct >= 0 ? '+' : ''}${fmt(pct)}%`, speedo: fmt(100 * Db / Da) });
            history.replaceState(null, '', `?a=${a[0]}/${a[1]}R${a[2]}&b=${b[0]}/${b[1]}R${b[2]}`);
        };
        [A, B].forEach((el) => el.addEventListener('input', run));
        run();
    }

    // ───────────────────────── 🔎 اقرا كاوتشك
    if (tool === 'read') {
        const input = $('tireCode'), parts = $('tireParts'), box = $('tireExplain'), text = $('tireText');
        const USE = { P: 'عربية ملاكي (Passenger)', LT: 'نقل خفيف (Light Truck)', ST: 'مقطورة (Special Trailer)', T: 'استبن مؤقت (Temporary)' };
        const BUILD = { R: 'هيكل رادِيال (Radial) — المنتشر في كل العربيات الحديثة', ZR: 'رادِيال للسرعات العالية (ZR)', D: 'هيكل مايل (Diagonal) — قديم', B: 'هيكل بحزام مايل (Bias belted)' };
        const explain = (p) => {
            box.innerHTML = `<b>${esc(p.title)}</b><p>${esc(p.text)}</p>`;
            parts.querySelectorAll('button').forEach((b) => b.classList.toggle('on', b.dataset.k === p.k));
        };
        const run = () => {
            const raw = digits(input.value).toUpperCase().trim();
            const m = raw.match(/^(P|LT|ST|T)?\s*(\d{3})\s*\/\s*(\d{2})\s*(ZR|R|D|B)\s*(\d{2})\s*(?:(\d{2,3})(?:\/\d{2,3})?\s*\(?([A-Z])\)?)?/);
            const dot = raw.match(/DOT[\sA-Z0-9]*?(\d{4})\s*$/) || raw.match(/\b(\d{4})\s*$/);
            $('tireErr').hidden = !!m; $('tireErr').textContent = T.bad_size;
            if (!m) { parts.innerHTML = ''; return; }
            const [, use, w, r, build, d, li, sp] = m;
            const list = [];
            if (use) list.push({ k: 'use', label: use, title: 'نوع الاستخدام', text: USE[use] || use });
            list.push({ k: 'w', label: w, title: `العرض: ${w} مم`, text: `عرض الفردة من الجنب للجنب = ${w} مم (${fmt(w / 25.4)} بوصة).` });
            list.push({ k: 'r', label: '/' + r, title: `النسبة: ${r}%`, text: `ارتفاع الجنب = ${r}% من العرض = ${fmt(w * r / 100)} مم. كل ما الرقم يقل، الجنب يوطى والشكل يبقى رياضي والركوب أنشف.` });
            list.push({ k: 'b', label: build, title: `الهيكل: ${build}`, text: BUILD[build] || build });
            list.push({ k: 'd', label: d, title: `قطر الجنط: ${d} بوصة`, text: `الفردة دي بتتركب على جنط ${d} بوصة بالظبط. القطر الكلي للفردة ≈ ${fmt(dia(+w, +r, +d))} مم.` });
            if (li) list.push({ k: 'li', label: li, title: `مؤشر الحمل: ${li}`, text: C.load[li] ? `الفردة الواحدة تشيل لحد ${C.load[li]} كجم (الأربعة ≈ ${C.load[li] * 4} كجم). ما تركّبش مؤشر أقل من الأصلي.` : 'رقم الحمل — اسألنا عن قيمته.' });
            if (sp) list.push({ k: 'sp', label: sp, title: `مؤشر السرعة: ${sp}`, text: C.speed[sp] ? `أقصى سرعة آمنة للفردة ${sp === 'Z' ? 'أكتر من 240' : C.speed[sp]} كم/س.` : 'حرف السرعة — اسألنا عن قيمته.' });
            if (dot) {
                const wk = +dot[1].slice(0, 2), yr = 2000 + +dot[1].slice(2);
                const age = new Date().getFullYear() - yr;
                list.push({ k: 'dot', label: 'DOT ' + dot[1], title: `تاريخ الإنتاج: الأسبوع ${wk} من ${yr}`,
                    text: `آخر 4 أرقام بعد DOT = الأسبوع والسنة. عمر الفردة تقريبًا ${age} سنة${age >= 6 ? ' — أكتر من 6 سنين: يُفضّل تتغيّر حتى لو المداس كويس.' : '.'}` });
            }
            parts.innerHTML = list.map((p) => `<button type="button" data-k="${p.k}">${esc(p.label)}</button>`).join('');
            parts.querySelectorAll('button').forEach((b, i) => b.addEventListener('click', () => explain(list[i])));
            text.textContent = (use || '') + `${w}/${r}${build}${d}` + (li ? ` ${li}${sp || ''}` : '');
            explain(list.find((p) => p.k === 'w'));
            waText = tr(T.wa_read, { code: raw });
            history.replaceState(null, '', '?code=' + encodeURIComponent(raw));
        };
        input.addEventListener('input', run);
        run();
    }
})();
