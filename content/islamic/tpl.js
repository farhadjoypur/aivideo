'use strict';
/*
 * Scene templates for the Islamic shorts. A video is data:
 *   ISL.video({ id, slug, name, mood, pal, kind: 'শিক্ষণীয়' | 'মজার, কিন্তু সত্য', scenes: [...] })
 * Scene types:
 *   hook   { q: 'line 1|line 2', hi: [word indexes, counted over all lines], sub, cast, bg }
 *   skit   { bg, bgo, cast: [{ who, x, dir, s, pose, item, emote }], lines: [{ w, s, p, e, set, d, fx }], tag, extra, front }
 *          w = index of the speaker in cast, or -1 for a narration card. set = { index: { x, pose, dir, item, emote } }
 *   story  { bg, bgo, lines: ['…'], art(t, i, lt), badge }  – true stories; the Prophet (sa) and the companions are never drawn
 *   ref    { kind: 'quran' | 'hadith', text, src, ar }
 *   lesson { title, items: [[icon, text]] }
 *   end    { line }
 */
const ISL = (() => {
    const { C, FONT, cl, lerp, P, E, pop, box, circle, txt, width, at, pill } = DB;
    const c = () => DB.c, L = () => DB.L;
    const GOLD = '#e8b64c', CREAM = '#fff8ea', INK = '#1f2d33';

    // ---------- text ----------
    function wrap(s, size, maxW, w = 700) {
        const out = [];
        String(s).split('\n').forEach(par => {
            let cur = '';
            par.split(' ').forEach(word => {
                const tryS = cur ? cur + ' ' + word : word;
                if (width(tryS, size, w) <= maxW || !cur) cur = tryS; else { out.push(cur); cur = word; }
            });
            if (cur) out.push(cur);
        });
        return out;
    }
    const readTime = (s, base = 1.3, per = .058, lo = 2.2, hi = 4.6) => cl(base + String(s).length * per, lo, hi);

    function bubble(x, y, lines, size, o = {}) {
        const pad = 34, lh = size * 1.32, w = Math.max(...lines.map(l => width(l, size, 700))) + pad * 2, h = lines.length * lh + pad * 1.3;
        const ctx = c();
        ctx.save(); ctx.shadowColor = 'rgba(0,0,0,.25)'; ctx.shadowBlur = 30; ctx.shadowOffsetY = 10;
        DB.rr(x - w / 2, y - h / 2, w, h, 40); ctx.fillStyle = o.bg || '#fff'; ctx.fill();
        if (o.tx !== undefined) { const bx = cl(o.tx, x - w / 2 + 60, x + w / 2 - 60); ctx.beginPath(); ctx.moveTo(bx - 26, y + h / 2 - 4); ctx.lineTo(o.tx, o.ty); ctx.lineTo(bx + 26, y + h / 2 - 4); ctx.closePath(); ctx.fill(); }
        ctx.restore();
        if (o.label) pill(o.label, x - w / 2 + width(o.label, 28, 700) / 2 + 40, y - h / 2, 28, { bg: o.labelBg || GOLD, color: '#fff', shadow: 6 });
        lines.forEach((l, i) => txt(l, x, y - h / 2 + pad * .65 + lh * (i + .5), size, { color: o.color || INK, w: 700 }));
        return h;
    }
    function tag(s, bg = 'rgba(0,0,0,.35)', color = '#fff') {
        const l = L(), w = width(s, 30, 700) + 48;
        box(-l.hw + 40, -l.hh + 70, w, 56, 28, bg); txt(s, -l.hw + 40 + w / 2, -l.hh + 99, 30, { color, w: 700 });
    }

    // ---------- scene drawers ----------
    function drawHook(sc, V, t, d) {
        W.bg(sc.bg || 'islamic', t, { pal: V.pal, ...(sc.bgo || {}) });
        const kindBg = V.kind === 'শিক্ষণীয়' ? '#1f7a6c' : '#e07a3f';
        at(0, -720, pop(t, .05, .5), 0, () => pill(V.kind, 0, 0, 38, { bg: kindBg, color: '#fff' }));
        const lines = sc.q.split('|'); let idx = 0;
        const top = -470 - (lines.length - 1) * 60;
        lines.forEach((ln, i) => {
            const n = ln.split(' ').length, hi = (sc.hi || []).filter(k => k >= idx && k < idx + n).map(k => k - idx);
            K.words(t, ln, 0, top + i * 125, sc.size || 86, { at: .25 + idx * .11, gap: .11, hi, hb: GOLD, hc: INK, color: '#fff', shadow: 'rgba(0,0,0,.4)', max: 960 });
            idx += n;
        });
        if (sc.sub) K.rise(t, sc.sub, 0, top + lines.length * 125 + 20, 46, .5 + idx * .11, { color: '#ffe9a8', w: 700 });
        (sc.cast || []).forEach(m => PPL.draw(m.who, m.x, W.FLOOR, m.s || 1.1, m.pose || 'idle', t, { dir: m.dir, item: m.item, emote: m.emote, et: m.et ?? .9 }));
        if (sc.art) sc.art(t, d);
    }

    function skitState(sc, t) {
        const st = sc.cast.map(m => ({ ...m, x0: m.x, xt: -9, pose: m.pose || 'idle', emote: m.emote || null, et: 0 }));
        sc.lines.forEach(ln => {
            if (t < ln.st || !ln.set) return;
            Object.entries(ln.set).forEach(([i, ch]) => {
                const m = st[i];
                if (ch.x !== undefined && ch.x !== m.x) { const cur = lerp(m.x0, m.x, E.io(P(ln.st, m.xt, .8))); m.x0 = cur; m.x = ch.x; m.xt = ln.st; }
                ['pose', 'dir', 'item', 's'].forEach(k => { if (ch[k] !== undefined) m[k] = ch[k]; });
                if (ch.emote !== undefined) { m.emote = ch.emote; m.et = ln.st; }
            });
        });
        st.forEach(m => { const p = P(t, m.xt, .8); m.cx = lerp(m.x0, m.x, E.io(p)); m.walking = p > 0 && p < 1; });
        return st;
    }
    function drawSkit(sc, V, t, d) {
        W.bg(sc.bg || 'home', t, sc.bgo || {});
        if (sc.extra) sc.extra(t, d);
        const st = skitState(sc, t);
        let cur = -1; sc.lines.forEach((ln, i) => { if (t >= ln.st) cur = i; });
        const heads = [];
        st.forEach((m, i) => {
            const ln = sc.lines[cur], speaking = ln && ln.w === i;
            let pose = m.walking ? 'walk' : m.pose, emote = m.emote, et = m.et;
            if (speaking && !m.walking) { pose = ln.p || (m.pose === 'idle' ? 'talk' : m.pose); if (ln.e) { emote = ln.e; et = ln.st + .15; } }
            else if (ln && ln.em && ln.em[i]) { emote = ln.em[i]; et = ln.st + .2; }
            heads[i] = PPL.draw(m.who, m.cx, W.FLOOR + (m.y || 0), m.s || 1.2, pose, t + i * .37, { dir: m.dir, item: m.item, emote, et, walk: m.walking, angry: emote === 'anger' || emote === 'steam' });
        });
        if (sc.front) sc.front(t, d, st);
        if (sc.tag !== false) tag(sc.tag || 'উদাহরণ দৃশ্য');
        // speech bubbles: the current line, the one before it smaller above
        const show = [];
        if (cur >= 0) { if (cur > 0 && t - sc.lines[cur].st < 9) show.push([cur - 1, true]); show.push([cur, false]); }
        let baseY = sc.bubbleY ?? -170;
        const curLn = cur >= 0 ? sc.lines[cur] : null;
        if (curLn) {
            const size = 50, lines = wrap(curLn.s, size, 800), h = lines.length * size * 1.32 + 44;
            const sp = curLn.w >= 0 ? heads[curLn.w] : null, p = pop(t, curLn.st, .4);
            const bw = Math.max(...lines.map(l => width(l, size, 700))) + 68, lim = Math.max(0, 480 - bw / 2);
            const bx = sp ? cl(sp.headX * .6, -lim, lim) : 0, by = sp ? Math.min(baseY, sp.top - 70 - h / 2) : baseY;
            if (cur > 0) {
                const pv = sc.lines[cur - 1], pl = wrap(pv.s, 40, 760), ph = pl.length * 40 * 1.32 + 44, q = E.out(P(t, curLn.st, .4));
                at(0, lerp(by, by - h / 2 - ph / 2 - 40, q), lerp(1, .9, q), 0, () => bubble(0, 0, pl, 40, { bg: pv.w < 0 ? '#ffe9a8' : '#ffffff', color: '#56636a' }), lerp(1, .75, q));
            }
            at(bx, by, Math.max(.01, p), 0, () => bubble(0, 0, lines, size, curLn.w < 0 ? { bg: '#ffe9a8', label: curLn.label || 'তারপর…' }
                : { tx: sp.headX - bx, ty: sp.top - by + 10, label: curLn.name || sc.cast[curLn.w].name, labelBg: curLn.w % 2 ? '#e07a3f' : '#1f7a6c' }), Math.min(1, p * 2));
        }
    }

    function drawStory(sc, V, t, d) {
        W.bg(sc.bg || 'desert', t, sc.bgo || {});
        let cur = 0; sc.lines.forEach((ln, i) => { if (t >= ln.st) cur = i; });
        const ln = sc.lines[cur];
        if (sc.art) sc.art(t, cur, t - ln.st, d);
        tag(sc.badge || 'সত্য ঘটনা', GOLD, INK);
        const l = L(), size = 60, lines = wrap(ln.s, size, 880, 700), h = lines.length * size * 1.36 + 90, y = 540 - h / 2 + 60;
        const p = E.out(P(t, ln.st, .45));
        at(0, y + (1 - p) * 40, 1, 0, () => {
            const ctx = c(); ctx.save(); ctx.shadowColor = 'rgba(0,0,0,.35)'; ctx.shadowBlur = 40; DB.rr(-500, -h / 2, 1000, h, 44); ctx.fillStyle = 'rgba(10,30,28,.82)'; ctx.fill(); ctx.restore();
            DB.rr(-500, -h / 2, 1000, h, 44); ctx.strokeStyle = 'rgba(232,182,76,.7)'; ctx.lineWidth = 4; ctx.stroke();
            lines.forEach((s, i) => txt(s, 0, -h / 2 + 45 + size * 1.36 * (i + .5), size, { color: i === 0 && ln.q ? '#ffe9a8' : '#fff', w: 700 }));
        }, p);
        sc.lines.forEach((_, i) => circle(-((sc.lines.length - 1) * 30) / 2 + i * 30, 790, i === cur ? 10 : 7, i === cur ? GOLD : 'rgba(255,255,255,.45)'));
    }

    function drawRef(sc, V, t, d) {
        W.bg('islamic', t, { pal: V.pal, lanterns: false });
        const ctx = c(), cw = 900, size = sc.size || (sc.text.length > 170 ? 48 : sc.text.length > 110 ? 54 : 60), lines = wrap(sc.text, size, cw - 170, 700), lh = size * 1.45;
        const ch = sc.h || cl(lines.length * lh + (sc.ar ? 100 : 0) + 560, 980, 1400), cy = -30;
        const p = E.back(P(t, .05, .6));
        at(0, cy, .85 + .15 * p, 0, () => {
            ctx.save(); ctx.shadowColor = 'rgba(0,0,0,.45)'; ctx.shadowBlur = 60; W.arch(0, 0, cw, ch); ctx.fillStyle = CREAM; ctx.fill(); ctx.restore();
            W.arch(0, 0, cw - 40, ch - 40); ctx.strokeStyle = GOLD; ctx.lineWidth = 6; ctx.stroke();
            W.arch(0, 0, cw - 64, ch - 64); ctx.strokeStyle = 'rgba(232,182,76,.4)'; ctx.lineWidth = 2; ctx.stroke();
            PPL.star8(0, -ch / 2 + 150, 46, GOLD); PPL.star8(0, -ch / 2 + 150, 24, CREAM);
            const head = sc.kind === 'quran' ? 'আল-কুরআন' : 'হাদিস';
            pill(head, 0, -ch / 2 + 260, 40, { bg: sc.kind === 'quran' ? '#1f7a6c' : '#8e4a2f', color: '#fff', shadow: 10 });
            let y = -ch / 2 + 350 + Math.max(0, (ch - 560 - (sc.ar ? 100 : 0) - lines.length * lh) / 2);
            if (sc.ar) { const ap = E.out(P(t, .5, .5)); txt(sc.ar, 0, y + 20, 50, { color: '#1f5f57', w: 700, f: "'Segoe UI','Arial'", alpha: ap }); y += 100; }
            lines.forEach((s, i) => { const q = E.out(P(t, .55 + i * .22, .4)); txt(s, 0, y + lh * (i + .5) + (1 - q) * 20, size, { color: INK, w: 700, alpha: q }); });
            const sy = ch / 2 - 110, sq = pop(t, .7 + lines.length * .22, .45);
            at(0, sy, Math.max(.01, sq), 0, () => pill(sc.src, 0, 0, 36, { bg: GOLD, color: INK, shadow: 8 }));
        }, Math.min(1, p * 2));
    }

    const ICON = {
        check(x, y) { circle(x, y, 40, '#1f7a6c'); K.tick(x + 4, y - 4, 1.1, 1, '#fff', 12); },
        no(x, y) { circle(x, y, 40, '#d64545'); K.cross(x, y, 1, 1, '#fff', 12); },
        heart(x, y) { circle(x, y, 40, '#ff5c8a'); PPL.emote('heart', x, y + 2, .7, 0); },
        star(x, y) { circle(x, y, 40, GOLD); PPL.star8(x, y, 22, '#fff'); },
        smile(x, y) { circle(x, y, 40, '#f4b400'); const ctx = c(); ctx.strokeStyle = '#5a3d00'; ctx.lineWidth = 6; ctx.beginPath(); ctx.arc(x, y, 20, .2, Math.PI - .2); ctx.stroke(); circle(x - 12, y - 10, 5, '#5a3d00'); circle(x + 12, y - 10, 5, '#5a3d00'); },
        moon(x, y) { circle(x, y, 40, '#24315a'); W.crescent(x - 4, y, 22, '#ffe9a8', '#24315a'); },
        hand(x, y) { circle(x, y, 40, '#8e4a2f'); txt('🤲', x, y + 2, 40, { f: 'Segoe UI Emoji' }); },
        book(x, y) { circle(x, y, 40, '#1f7a6c'); at(x, y, .55, 0, () => PPL.ITEMS.book(0)); },
        talk(x, y) { circle(x, y, 40, '#3a78a6'); box(x - 22, y - 16, 44, 28, 10, '#fff'); },
        n1(x, y) { circle(x, y, 40, GOLD); txt('১', x, y + 3, 44, { color: INK, w: 900 }); },
        n2(x, y) { circle(x, y, 40, GOLD); txt('২', x, y + 3, 44, { color: INK, w: 900 }); },
        n3(x, y) { circle(x, y, 40, GOLD); txt('৩', x, y + 3, 44, { color: INK, w: 900 }); },
    };
    function drawLesson(sc, V, t, d) {
        W.bg('islamic', t, { pal: V.pal });
        K.words(t, sc.title, 0, -640, 74, { at: .1, gap: .1, color: '#fff', hi: sc.hi || [], hb: GOLD, hc: INK, max: 940 });
        const n = sc.items.length, gap = n > 4 ? 178 : 220, y0 = n > 4 ? -460 : -430;
        sc.items.forEach(([icon, s], i) => {
            const st = .7 + i * 1.5, p = pop(t, st, .5);
            if (p <= 0) return;
            const lines = wrap(s, 48, 720, 700);
            at(0, y0 + i * gap + (n > 4 ? 0 : 20), Math.max(.01, Math.min(1, p)), 0, () => {
                box(-480, -85, 960, 170, 40, 'rgba(255,255,255,.95)', { shadow: 30 });
                (ICON[icon] || ICON.check)(-385, 0);
                lines.forEach((ln, k) => txt(ln, -320, (k - (lines.length - 1) / 2) * 56 + 3, 48, { color: INK, w: 700, align: 'left' }));
            }, Math.min(1, p * 2));
        });
    }

    function drawEnd(sc, V, t, d) {
        W.bg('night', t, {});
        const p = pop(t, .1, .6);
        at(0, -420, Math.max(.01, p), 0, () => { PPL.star8(0, 0, 90, 'rgba(232,182,76,.25)'); PPL.star8(0, 0, 60, GOLD); W.crescent(-6, 0, 34, CREAM, GOLD); });
        K.rise(t, sc.line || 'উপকারী মনে হলে প্রিয়জনকে পাঠান', 0, -180, 60, .4, { color: '#fff', w: 800 });
        K.rise(t, sc.line2 || 'আল্লাহ আমাদের আমল করার তাওফিক দিন', 0, -80, 44, .8, { color: '#ffe9a8', w: 700 });
        K.rise(t, 'আমিন', 0, 0, 52, 1.1, { color: GOLD, w: 800 });
        if (sc.next) K.rise(t, sc.next, 0, 160, 40, 1.4, { color: 'rgba(255,255,255,.75)', w: 600 });
    }

    // ---------- scene change: a gold star opens over the old scene ----------
    function wipe(V) {
        return (t, cut) => {
            const p = P(t, cut - .3, .6); if (p <= 0 || p >= 1) return;
            const l = L(), ctx = c(), a = p < .5 ? E.io(p * 2) : 1 - E.io((p - .5) * 2);
            ctx.save(); ctx.globalAlpha = a; ctx.fillStyle = V.pal.a || '#0f4c45'; ctx.fillRect(-l.hw, -l.hh, l.hw * 2, l.hh * 2); ctx.restore();
            at(0, 0, .2 + a * 2.2, p * 90, () => PPL.star8(0, 0, 200, GOLD), a);
        };
    }

    // ---------- building a video ----------
    const DRAW = { hook: drawHook, skit: drawSkit, story: drawStory, ref: drawRef, lesson: drawLesson, end: drawEnd };
    function video(spec) {
        const V = { name: spec.name, slug: spec.slug, mood: spec.mood, music: spec.mood, pal: spec.pal || {}, kind: spec.kind, fx: [], scenes: [] };
        let t0 = 0;
        spec.scenes.forEach((sc, k) => {
            let d = sc.d;
            if (sc.type === 'hook') { d = d || 4; V.fx.push([t0 + .15, 'chime']); }
            if (sc.type === 'skit') {
                let tt = sc.lead ?? .5;
                sc.lines.forEach(ln => { ln.st = tt; tt += ln.d || readTime(ln.s); V.fx.push([t0 + ln.st, ln.w < 0 ? 'swish' : 'pop']); if (ln.fx) (typeof ln.fx === 'string' ? [[ln.fx, 0]] : ln.fx).forEach(([kind, off]) => V.fx.push([t0 + ln.st + (off || 0), kind])); });
                d = d || tt + .5;
            }
            if (sc.type === 'story') {
                let tt = .4;
                sc.lines = sc.lines.map(s => typeof s === 'string' ? { s } : s);
                sc.lines.forEach(ln => { ln.st = tt; tt += ln.d || readTime(ln.s, 1.4, .062, 2.8, 5.2); V.fx.push([t0 + ln.st, 'swish']); if (ln.fx) V.fx.push([t0 + ln.st + (ln.fxAt || .3), ln.fx]); });
                d = d || tt + .3;
            }
            if (sc.type === 'ref') { d = d || cl(2.6 + sc.text.length * .055, 6, 12.5); V.fx.push([t0 + .1, 'chime']); }
            if (sc.type === 'lesson') { d = d || .9 + sc.items.length * 1.5 + 1.4; sc.items.forEach((_, i) => V.fx.push([t0 + .7 + i * 1.5, 'ding'])); }
            if (sc.type === 'end') { d = d || 3.6; V.fx.push([t0 + .15, 'chime']); }
            const fn = DRAW[sc.type];
            V.scenes.push({ start: t0, brand: false, draw: (t, dd, T) => { fn(sc, V, t, dd); K.progress(T, V, GOLD); } });
            t0 += d;
        });
        V.duration = Math.round(t0 * 10) / 10;
        V.wipe = wipe(V);
        DB.VIDEOS[spec.id] = V;
        return V;
    }
    return { video, wrap, bubble, GOLD, CREAM, INK };
})();
