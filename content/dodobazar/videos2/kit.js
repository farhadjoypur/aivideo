'use strict';
/*
 * Motion-graphics toolkit for the second set of DoDoBazar shorts (9:16, 1080 x 1920).
 * Built on engine.js (DB.*): coordinates have the origin in the middle, x -540..540, y -960..960.
 * Safe area for Shorts / Reels: keep text inside x -460..420, y -760..700.
 */
const K = (() => {
    const { C, FONT, LATIN, P, E, pop, rnd, rr, box, circle, line, txt, width, at, pill } = DB;
    const IMGS = {};
    /** Load ad photos (img/<file>) before drawing. */
    DB.loadImages = names => Promise.all(names.map(n => new Promise(res => {
        if (IMGS[n]) return res();
        const im = new Image(); im.onload = () => { IMGS[n] = im; res(); }; im.onerror = () => res(); im.src = 'img/' + n;
    })));

    // ---------- numbers ----------
    const bn = s => String(s).replace(/\d/g, d => '০১২৩৪৫৬৭৮৯'[d]);
    const group = n => {
        const s = String(Math.round(n)); if (s.length <= 3) return s;
        let rest = s.slice(0, -3); const parts = [];
        while (rest.length > 2) { parts.unshift(rest.slice(-2)); rest = rest.slice(0, -2); }
        if (rest) parts.unshift(rest);
        return parts.join(',') + ',' + s.slice(-3);
    };
    const taka = n => '৳' + bn(group(n));
    const big = n => n >= 1e7 ? '৳' + bn(+(n / 1e7).toFixed(2)) + ' কোটি' : n >= 1e5 ? '৳' + bn(+(n / 1e5).toFixed(2)) + ' লাখ' : taka(n);

    // ---------- backgrounds ----------
    /** Dark, rich gradient with moving glows, light streaks and a dot grid. pal: { a, b, glow1, glow2 } */
    function bgDark(t, pal) {
        const c = DB.c, L = DB.L;
        const g = c.createLinearGradient(-L.hw, -L.hh, L.hw, L.hh);
        g.addColorStop(0, pal.a); g.addColorStop(1, pal.b);
        c.fillStyle = g; c.fillRect(-L.hw, -L.hh, L.hw * 2, L.hh * 2);
        [[pal.glow1, -300 + Math.sin(t * .6) * 120, -500 + Math.cos(t * .5) * 90, 620], [pal.glow2, 320 + Math.cos(t * .45) * 110, 520 + Math.sin(t * .55) * 120, 680]].forEach(([col, x, y, r]) => {
            const rg = c.createRadialGradient(x, y, 0, x, y, r); rg.addColorStop(0, col); rg.addColorStop(1, 'rgba(0,0,0,0)');
            c.fillStyle = rg; c.fillRect(-L.hw, -L.hh, L.hw * 2, L.hh * 2);
        });
        c.save(); c.globalAlpha = .07; c.fillStyle = '#fff';
        const off = (t * 18) % 60;
        for (let y = -L.hh - 60; y < L.hh + 60; y += 60) for (let x = -L.hw; x < L.hw + 60; x += 60) c.fillRect(x - 2, y + off - 2, 4, 4);
        c.restore();
        c.save(); c.globalAlpha = .06; c.transform(1, 0, -.45, 1, 0, 0);
        for (let i = 0; i < 4; i++) { const x = ((t * 140 + i * 520) % 2400) - 1000; c.fillStyle = '#fff'; c.fillRect(x, -L.hh, 60 + i * 25, L.hh * 2); }
        c.restore();
    }
    /** Light background with soft coloured shapes. */
    function bgSoft(t, tint, accents) {
        const c = DB.c, L = DB.L;
        c.fillStyle = tint; c.fillRect(-L.hw, -L.hh, L.hw * 2, L.hh * 2);
        accents.forEach((col, i) => {
            const x = Math.sin(t * .4 + i * 2.1) * 360, y = -600 + i * 520 + Math.cos(t * .5 + i) * 60, r = 300 + i * 40;
            const rg = c.createRadialGradient(x, y, 0, x, y, r); rg.addColorStop(0, col); rg.addColorStop(1, 'rgba(255,255,255,0)');
            c.fillStyle = rg; c.fillRect(-L.hw, -L.hh, L.hw * 2, L.hh * 2);
        });
    }
    /** Thin progress segments at the very top (people stay when they see how far it is). */
    function progress(t, V, color = '#fff') {
        const L = DB.L, n = V.scenes.length, gap = 10, w = (L.hw * 2 - 80 - gap * (n - 1)) / n, y = -L.hh + 34;
        V.scenes.forEach((s, i) => {
            const end = i + 1 < n ? V.scenes[i + 1].start : V.duration, p = Math.max(0, Math.min(1, (t - s.start) / (end - s.start)));
            const x = -L.hw + 40 + i * (w + gap);
            box(x, y, w, 8, 4, 'rgba(255,255,255,.28)');
            if (p > 0) box(x, y, w * p, 8, 4, color);
        });
    }

    // ---------- text ----------
    function fit(s, x, y, size, o = {}, maxW = 940) {
        return txt(s, x, y, size * Math.min(1, maxW / width(s, size, o.w || 700, o.f)), o);
    }
    /**
     * One line whose words pop in one after another.
     * o: { at, gap, color, hi: [word indexes], hc (highlight text colour), hb (highlight box colour), w, max, stroke, lw }
     */
    function words(t, s, x, y, size, o = {}) {
        const ws = s.split(' '), wt = o.w || 800, sp = width(' ', size, wt) * 1.1;
        const wid = ws.map(w => width(w, size, wt)), total = wid.reduce((a, b) => a + b, 0) + sp * (ws.length - 1);
        const sc = Math.min(1, (o.max || 940) / total), sz = size * sc;
        let cx = x - total * sc / 2;
        ws.forEach((w, i) => {
            const st = (o.at || 0) + i * (o.gap ?? .08), p = pop(t, st, .42), ww = wid[i] * sc, hi = o.hi && o.hi.includes(i);
            if (p > 0) at(cx + ww / 2, y + (1 - Math.min(1, p)) * 40, Math.max(.01, p), 0, () => {
                const q = hi && o.hb ? E.out(P(t, st, .3)) : 1;
                if (hi && o.hb) box(-ww / 2 - 16, -sz * .62, (ww + 32) * q, sz * 1.26, 16, o.hb);
                txt(w, 0, sz * .03, sz, { color: hi && q > .55 ? (o.hc || C.y) : (o.color || '#fff'), w: wt, stroke: o.stroke, lw: o.lw, shadow: o.shadow, f: o.f });
            }, Math.min(1, p * 2.5));
            cx += ww + sp * sc;
        });
    }
    /** Text that slides up and fades in. */
    function rise(t, s, x, y, size, st, o = {}, maxW) {
        const p = E.out(P(t, st, .45));
        if (p > 0) at(x, y + (1 - p) * 50, 1, 0, () => fit(s, 0, 0, size, o, maxW), p);
    }
    /** A number that counts up to n (formatted by fmt). */
    const count = (n, p, fmt = taka) => fmt(Math.round(n * E.out(Math.max(0, Math.min(1, p))) / (n > 1e5 ? 1000 : 1)) * (n > 1e5 ? 1000 : 1));

    // ---------- photos and ad cards ----------
    /** Photo inside a rounded box: blurred fill behind, the whole picture in front (nothing cut off). */
    function photo(name, x, y, w, h, r, o = {}) {
        const c = DB.c, im = IMGS[name];
        if (o.shadow !== 0) { c.save(); c.shadowColor = 'rgba(0,0,0,.35)'; c.shadowBlur = o.shadow ?? 40; c.shadowOffsetY = 16; rr(x, y, w, h, r); c.fillStyle = '#fff'; c.fill(); c.restore(); }
        c.save(); rr(x, y, w, h, r); c.clip();
        c.fillStyle = '#e9efed'; c.fillRect(x, y, w, h);
        if (im) {
            const z = o.zoom || 1, cov = Math.max(w / im.width, h / im.height), con = Math.min(w / im.width, h / im.height) * z;
            if (o.cover) {
                const s = cov * z; c.drawImage(im, x + (w - im.width * s) / 2, y + (h - im.height * s) / 2, im.width * s, im.height * s);
            } else {
                c.save(); c.filter = 'blur(28px) brightness(.9)'; c.drawImage(im, x + (w - im.width * cov * 1.2) / 2, y + (h - im.height * cov * 1.2) / 2, im.width * cov * 1.2, im.height * cov * 1.2); c.restore();
                const s = Math.min(con, cov * z); c.drawImage(im, x + (w - im.width * s) / 2, y + (h - im.height * s) / 2, im.width * s, im.height * s);
            }
        }
        c.restore();
    }
    /** Condition tag: green "নতুন" or yellow "ব্যবহৃত". */
    function cond(s, x, y, size = 30) {
        const isNew = s === 'নতুন';
        pill(s, x, y, size, { bg: isNew ? C.g : C.y, color: isNew ? '#fff' : C.ink, shadow: 10 });
    }
    /** Map pin + place in grey. */
    function place(s, x, y, size = 28, color = C.mute, align = 'left') {
        const w = width(s, size, 600), x0 = align === 'center' ? x - (w + 34) / 2 : x;
        at(x0 + 12, y + 2, size / 30, 0, () => {
            const c = DB.c; c.beginPath(); c.arc(0, -6, 10, Math.PI * .8, Math.PI * .2); c.lineTo(0, 12); c.closePath(); c.fillStyle = C.red; c.fill(); circle(0, -6, 4, '#fff');
        });
        txt(s, x0 + 34, y, size, { color, w: 600, align: 'left' });
    }
    /**
     * A DoDoBazar ad card. ad = { t: title, p: price, c: condition, l: place, img }
     * Drawn centred at (0, 0), w x h; call inside at().
     */
    function card(ad, w, h, o = {}) {
        box(-w / 2, -h / 2, w, h, 36, '#fff', { shadow: 50, shadowColor: 'rgba(0,0,0,.35)' });
        const ph = h * (o.photo || .62);
        photo(ad.img, -w / 2 + 18, -h / 2 + 18, w - 36, ph, 26, { shadow: 0, zoom: o.zoom || 1 });
        if (ad.c) at(-w / 2 + 40 + width(ad.c, 30) / 2 + 20, -h / 2 + 64, 1, 0, () => cond(ad.c, 0, 0, 30));
        const ty = -h / 2 + 18 + ph;
        fit(ad.t, -w / 2 + 40, ty + 62, o.ts || 46, { color: C.ink, w: 700, align: 'left' }, w - 80);
        if (o.price !== false) txt(o.priceText || taka(ad.p), -w / 2 + 40, ty + 138, o.ps || 64, { color: C.gd, w: 800, align: 'left' });
        if (ad.l) place(ad.l, -w / 2 + 40, ty + (o.price !== false ? 206 : 130), 30);
    }

    // ---------- shapes ----------
    function tick(x, y, s, p, color = '#fff', lw = 14) {
        if (p <= 0) return;
        const c = DB.c, a = Math.min(1, p / .4), b = Math.max(0, Math.min(1, (p - .4) / .6));
        c.save(); c.translate(x, y); c.scale(s, s); c.beginPath(); c.moveTo(-26, 2); c.lineTo(-26 + 18 * a, 2 + 18 * a);
        if (b > 0) c.lineTo(-8 + 36 * b, 20 - 38 * b);
        c.strokeStyle = color; c.lineWidth = lw; c.lineCap = 'round'; c.lineJoin = 'round'; c.stroke(); c.restore();
    }
    function cross(x, y, s, p, color = '#fff', lw = 14) {
        if (p <= 0) return;
        const a = Math.min(1, p / .5), b = Math.max(0, Math.min(1, (p - .5) / .5));
        at(x, y, s, 0, () => { line(-22, -22, -22 + 44 * a, -22 + 44 * a, color, lw); if (b > 0) line(22, -22, 22 - 44 * b, -22 + 44 * b, color, lw); });
    }
    /** Ring that empties over `dur` seconds from `st`, with the seconds left in the middle. */
    function timer(t, st, dur, x, y, r, color = DB.C.y) {
        const c = DB.c, p = Math.max(0, Math.min(1, (t - st) / dur)), left = Math.max(1, Math.min(dur, Math.ceil(dur - (t - st))));
        circle(x, y, r, 'rgba(0,0,0,.35)');
        c.beginPath(); c.arc(x, y, r - 10, -Math.PI / 2, -Math.PI / 2 + Math.PI * 2 * (1 - p)); c.strokeStyle = color; c.lineWidth = 16; c.lineCap = 'round'; c.stroke();
        const beat = 1 + .12 * Math.max(0, 1 - ((t - st) % 1) * 4);
        if (p < 1) at(x, y, beat, 0, () => txt(bn(left), 0, 4, r * .9, { color: '#fff', w: 800 }));
    }
    /** Small particles: 'snow' falling, 'spark' rising, 'coin' raining. */
    function particles(t, kind, n = 40, seed = 3) {
        const L = DB.L, r = rnd(seed), c = DB.c;
        for (let i = 0; i < n; i++) {
            const x0 = (r() - .5) * L.hw * 2, sp = 60 + r() * 140, sz = 4 + r() * 10, ph = r() * 100;
            if (kind === 'snow') {
                const y = ((ph * 40 + t * sp) % (L.hh * 2 + 100)) - L.hh - 50, x = x0 + Math.sin(t * .8 + ph) * 40;
                c.globalAlpha = .55 + r() * .4; circle(x, y, sz * .7, '#fff'); c.globalAlpha = 1;
            } else if (kind === 'spark') {
                const y = L.hh + 50 - ((ph * 40 + t * sp) % (L.hh * 2 + 100)), x = x0 + Math.sin(t + ph) * 30;
                c.globalAlpha = .25 + .25 * Math.sin(t * 3 + ph); circle(x, y, sz * .5, '#fff'); c.globalAlpha = 1;
            }
        }
    }
    /** Hand-drawn style underline (scribble) of width w that draws in with p. */
    function underline(x, y, w, p, color = C.y, lw = 12) {
        if (p <= 0) return;
        const c = DB.c; c.save(); c.beginPath();
        const n = 30, m = Math.round(n * Math.min(1, p));
        for (let i = 0; i <= m; i++) { const u = i / n; c.lineTo(x - w / 2 + w * u, y + Math.sin(u * 9) * 5); }
        c.strokeStyle = color; c.lineWidth = lw; c.lineCap = 'round'; c.lineJoin = 'round'; c.stroke(); c.restore();
    }
    /** A stamp that slams in (scale from big, slight rotation). */
    function stamp(t, st, x, y, s, rot, fn) {
        const p = P(t, st, .28); if (p <= 0) return;
        const sc = 1 + 1.4 * Math.pow(1 - E.out(p), 2);
        at(x, y, s * sc, rot, fn, Math.min(1, p * 3));
    }
    /** Camera "punch": scale the whole scene a little at moments (call around the scene drawing). */
    function punch(t, times, amt = .04) {
        let k = 0; times.forEach(st => { const p = t - st; if (p >= 0 && p < .35) k = Math.max(k, Math.sin(p / .35 * Math.PI) * amt); });
        return 1 + k;
    }

    // ---------- the closing screen (same in every video, colours of the video) ----------
    function endCard(t, pal, line1, o = {}) {
        const L = DB.L;
        bgDark(t, pal);
        particles(t, 'spark', 30, 9);
        at(30, -430, pop(t, .1, .6) * 1.5, 0, () => DB.logo(0, 0, 1, '#fff'));
        rise(t, line1, 0, -200, 62, .5, { color: '#fff', w: 800 });
        if (o.line2) rise(t, o.line2, 0, -110, 44, .7, { color: 'rgba(255,255,255,.85)', w: 600 });
        const pulse = 1 + Math.sin(t * 6) * .035 * P(t, 1.2, .3);
        at(0, 60, pop(t, .9, .5) * pulse, 0, () => pill(o.button || 'ফ্রিতে বিজ্ঞাপন দিন', 0, 0, 58, { bg: C.y, color: C.ink, w: 800 }));
        rise(t, 'dodobazar.com', 0, 230, 64, 1.2, { color: '#fff', w: 800, f: LATIN });
        rise(t, 'Android অ্যাপও আছে', 0, 315, 38, 1.4, { color: 'rgba(255,255,255,.8)', w: 600 });
        if (o.follow !== false) at(0, 470, pop(t, 1.9, .45), 0, () => pill(o.follow || 'এমন আরও ভিডিওর জন্য ফলো করুন', 0, 0, 36, { bg: 'rgba(255,255,255,.16)', color: '#fff', shadow: 0 }));
        DB.confetti(t, .35, 0, -430, 21, 50);
    }

    return { bn, group, taka, big, bgDark, bgSoft, progress, fit, words, rise, count, photo, cond, place, card, tick, cross, timer, particles, underline, stamp, punch, endCard, IMGS };
})();

/** Scene changes of different kinds (V.wipe). */
K.wipes = {
    circle: (col1, col2) => (t, cut) => {
        const p = DB.P(t, cut - .35, .7); if (p <= 0 || p >= 1) return;
        const c = DB.c, L = DB.L, R = Math.hypot(L.hw, L.hh) + 40, grow = p < .5 ? DB.E.io(p * 2) : 1, shrink = p < .5 ? 0 : DB.E.io((p - .5) * 2);
        c.save(); c.beginPath(); c.arc(0, 0, R * grow, 0, Math.PI * 2); if (shrink > 0) c.arc(0, 0, R * shrink, 0, Math.PI * 2, true);
        c.fillStyle = col1; c.fill(); c.restore();
        if (col2 && p > .2 && p < .8) { c.save(); c.globalAlpha = 1 - Math.abs(p - .5) * 3.3; DB.circle(0, 0, 120 + 400 * p, null, { stroke: col2, lw: 26 }); c.restore(); }
    },
    bars: cols => (t, cut) => {
        const p = DB.P(t, cut - .35, .7); if (p <= 0 || p >= 1) return;
        const c = DB.c, L = DB.L, n = cols.length, h = L.hh * 2 / n;
        cols.forEach((col, i) => {
            const q = DB.cl(p * 1.6 - i * .12, 0, 1), cover = q < .5 ? DB.E.io(q * 2) : 1, off = q < .5 ? 0 : DB.E.io((q - .5) * 2);
            const dir = i % 2 ? 1 : -1, w = L.hw * 2 * (cover - off), x = dir < 0 ? -L.hw + L.hw * 2 * off : L.hw - L.hw * 2 * off - w;
            c.fillStyle = col; c.fillRect(x, -L.hh + i * h - 1, w, h + 2);
        });
    },
    zoom: col => (t, cut) => {
        const p = DB.P(t, cut - .2, .4); if (p <= 0 || p >= 1) return;
        const c = DB.c, L = DB.L; c.save(); c.globalAlpha = Math.sin(p * Math.PI) * .9; c.fillStyle = col; c.fillRect(-L.hw, -L.hh, L.hw * 2, L.hh * 2); c.restore();
    },
};
/** Register a video: every scene also draws the progress bar on top. */
K.video = (id, V) => {
    V.scenes.forEach(s => { const d = s.draw; s.draw = (t, dur, T) => { d(t, dur, T); if (V.bar !== false && s.bar !== false) K.progress(T, V, V.barColor || DB.C.y); }; });
    DB.VIDEOS[id] = V;
    return V;
};