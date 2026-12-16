'use strict';
/*
 * DoDoBazar marketing videos – drawing engine (canvas 2D, no libraries).
 * Every frame is a pure function of the time t, so the same code plays live in the browser
 * and renders frame by frame to an MP4.
 *
 * Coordinates: origin = centre of the picture, 1 unit = min(width, height) / 1080.
 * So the middle 1080 x 1080 units are visible in every format (9:16, 1:1, 16:9).
 */
const DB = (() => {
    const C = { g: '#16a085', gd: '#13855c', gdd: '#0b5a41', y: '#FDB001', yd: '#e09b00', ink: '#1f2d33', mute: '#6b7b83',
        bg: '#f2f8f6', white: '#ffffff', red: '#e5534b', line: '#dfe9e6' };
    const FONT = "'Nirmala UI','Hind Siliguri','Segoe UI',sans-serif";
    const LATIN = "'Segoe UI','Arial',sans-serif";

    // ---------- time helpers ----------
    const cl = (x, a = 0, b = 1) => Math.max(a, Math.min(b, x));
    const lerp = (a, b, p) => a + (b - a) * p;
    const P = (t, start, dur) => cl((t - start) / dur);          // progress 0..1 of [start, start+dur]
    const E = {
        out: p => 1 - Math.pow(1 - p, 3),
        in: p => p * p * p,
        io: p => (p < .5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2),
        back: p => { const c1 = 1.70158, c3 = c1 + 1; return 1 + c3 * Math.pow(p - 1, 3) + c1 * Math.pow(p - 1, 2); },
        elastic: p => (p === 0 || p === 1 ? p : Math.pow(2, -10 * p) * Math.sin((p * 10 - .75) * (2 * Math.PI / 3)) + 1),
    };
    const pop = (t, start, dur = .45) => E.back(P(t, start, dur));   // 0 -> 1 with a little overshoot
    const rnd = seed => () => { seed |= 0; seed = seed + 0x6D2B79F5 | 0; let x = Math.imul(seed ^ seed >>> 15, 1 | seed);
        x = x + Math.imul(x ^ x >>> 7, 61 | x) ^ x; return ((x ^ x >>> 14) >>> 0) / 4294967296; };

    let c = null;      // current 2D context
    let L = null;      // layout of the current frame: { hw, hh, ch, portrait, landscape, K }

    // ---------- basic drawing ----------
    function rr(x, y, w, h, r) {
        r = Math.min(r, w / 2, h / 2);
        c.beginPath();
        c.moveTo(x + r, y); c.arcTo(x + w, y, x + w, y + h, r); c.arcTo(x + w, y + h, x, y + h, r);
        c.arcTo(x, y + h, x, y, r); c.arcTo(x, y, x + w, y, r); c.closePath();
    }
    function box(x, y, w, h, r, fill, o = {}) {
        c.save();
        if (o.shadow) { c.shadowColor = o.shadowColor || 'rgba(20,50,45,.18)'; c.shadowBlur = o.shadow; c.shadowOffsetY = o.shadowY ?? o.shadow * .35; }
        rr(x, y, w, h, r); c.fillStyle = fill; c.fill();
        c.restore();
        if (o.stroke) { rr(x, y, w, h, r); c.strokeStyle = o.stroke; c.lineWidth = o.lw || 3; c.stroke(); }
    }
    function circle(x, y, r, fill, o = {}) {
        c.save();
        if (o.shadow) { c.shadowColor = 'rgba(20,50,45,.2)'; c.shadowBlur = o.shadow; c.shadowOffsetY = o.shadow * .35; }
        c.beginPath(); c.arc(x, y, r, 0, Math.PI * 2);
        if (fill) { c.fillStyle = fill; c.fill(); }
        c.restore();
        if (o.stroke) { c.beginPath(); c.arc(x, y, r, 0, Math.PI * 2); c.strokeStyle = o.stroke; c.lineWidth = o.lw || 4; c.stroke(); }
    }
    function line(x1, y1, x2, y2, color, lw, cap = 'round') {
        c.beginPath(); c.moveTo(x1, y1); c.lineTo(x2, y2); c.strokeStyle = color; c.lineWidth = lw; c.lineCap = cap; c.stroke();
    }
    function txt(s, x, y, size, o = {}) {
        c.save();
        c.font = `${o.w || 700} ${size}px ${o.f || FONT}`;
        c.textAlign = o.align || 'center'; c.textBaseline = o.base || 'middle';
        if (o.alpha !== undefined) c.globalAlpha *= o.alpha;
        if (o.shadow) { c.shadowColor = o.shadow; c.shadowBlur = o.blur || 18; c.shadowOffsetY = 6; }
        if (o.stroke) { c.lineJoin = 'round'; c.strokeStyle = o.stroke; c.lineWidth = o.lw || 10; c.strokeText(s, x, y); }
        c.fillStyle = o.color || C.ink; c.fillText(s, x, y);
        const w = c.measureText(s).width;
        c.restore();
        return w;
    }
    function width(s, size, w = 700, f = FONT) { c.save(); c.font = `${w} ${size}px ${f}`; const m = c.measureText(s).width; c.restore(); return m; }
    /** Draw fn() moved to (x, y), scaled and rotated (degrees) – the building block of every "pop". */
    function at(x, y, scale, rot, fn, alpha) {
        if (scale <= 0.001) return;
        c.save(); c.translate(x, y); if (rot) c.rotate(rot * Math.PI / 180); c.scale(scale, scale);
        if (alpha !== undefined) c.globalAlpha *= cl(alpha); fn(); c.restore();
    }
    /** A text pill: rounded box that fits the text. */
    function pill(s, x, y, size, o = {}) {
        const padX = o.padX ?? size * .7, h = o.h ?? size * 1.9, w = width(s, size, o.w || 700) + padX * 2;
        box(x - w / 2, y - h / 2, w, h, h / 2, o.bg || C.y, { shadow: o.shadow ?? 20 });
        txt(s, x, y + size * .04, size, { color: o.color || C.ink, w: o.w || 700 });
        return w;
    }

    // ---------- backgrounds ----------
    function bgLight(t, tint) {
        c.fillStyle = tint || C.bg; c.fillRect(-L.hw, -L.hh, L.hw * 2, L.hh * 2);
        const blobs = [[-.75, -.6, 300, C.g, .07], [.8, -.25, 240, C.y, .13], [-.6, .7, 260, C.y, .10], [.7, .75, 340, C.g, .06]];
        blobs.forEach(([fx, fy, r, col, a], i) => {
            c.globalAlpha = a; circle(fx * L.hw + Math.sin(t * .5 + i * 2) * 26, fy * L.hh + Math.cos(t * .4 + i) * 26, r, col); c.globalAlpha = 1;
        });
    }
    function bgGreen(t) {
        const g = c.createLinearGradient(-L.hw, -L.hh, L.hw, L.hh);
        g.addColorStop(0, '#19b394'); g.addColorStop(.55, C.g); g.addColorStop(1, C.gd);
        c.fillStyle = g; c.fillRect(-L.hw, -L.hh, L.hw * 2, L.hh * 2);
        [[-.8, -.7, 330], [.85, .1, 260], [-.5, .85, 300], [.6, -.85, 200]].forEach(([fx, fy, r], i) => {
            c.globalAlpha = .07; circle(fx * L.hw + Math.sin(t * .5 + i * 2) * 30, fy * L.hh + Math.cos(t * .45 + i) * 30, r, '#fff'); c.globalAlpha = 1;
        });
    }
    function confetti(t, start, x, y, seed = 7, n = 46) {
        const p = t - start; if (p < 0 || p > 2.2) return;
        const r = rnd(seed), cols = [C.y, '#fff', '#ffd66b', '#7fe3cf', C.red];
        for (let i = 0; i < n; i++) {
            const ang = r() * Math.PI * 2, sp = 380 + r() * 620, sz = 12 + r() * 16, col = cols[i % cols.length], spin = r() * 6;
            const px = x + Math.cos(ang) * sp * p * (1 - p * .18), py = y + Math.sin(ang) * sp * p + 520 * p * p;
            at(px, py, 1, p * 220 * spin, () => { c.fillStyle = col; c.fillRect(-sz / 2, -sz / 4, sz, sz / 2); }, 1 - P(p, 1.4, .8));
        }
    }

    // ---------- category icons (drawn inside about -110..110) ----------
    const icons = {
        mobile() {
            box(-58, -104, 116, 208, 24, C.ink);
            const g = c.createLinearGradient(0, -90, 0, 90); g.addColorStop(0, '#3fe0c0'); g.addColorStop(1, C.g);
            box(-48, -88, 96, 164, 10, g);
            box(-16, -98, 32, 6, 3, '#4a5a61'); circle(0, 90, 7, '#4a5a61');
            c.globalAlpha = .25; c.beginPath(); c.moveTo(-48, -40); c.lineTo(10, -88); c.lineTo(40, -88); c.lineTo(-48, -5); c.closePath(); c.fillStyle = '#fff'; c.fill(); c.globalAlpha = 1;
        },
        laptop() {
            box(-88, -80, 176, 118, 12, C.ink);
            const g = c.createLinearGradient(0, -70, 0, 30); g.addColorStop(0, '#3fe0c0'); g.addColorStop(1, C.g);
            box(-77, -69, 154, 96, 6, g);
            c.globalAlpha = .22; c.beginPath(); c.moveTo(-77, -20); c.lineTo(-20, -69); c.lineTo(20, -69); c.lineTo(-77, 15); c.closePath(); c.fillStyle = '#fff'; c.fill(); c.globalAlpha = 1;
            box(-114, 40, 228, 20, 10, '#34474f'); box(-24, 40, 48, 7, 3, '#5d7079');
        },
        motorcycle() {
            const wheel = (x) => { circle(x, 46, 40, null, { stroke: C.ink, lw: 15 }); circle(x, 46, 9, '#8a979d'); };
            line(-70, 46, -18, 6, '#5d7079', 10); line(74, 46, 44, -38, '#5d7079', 11);          // swing arm, fork
            wheel(-70); wheel(74);
            box(-80, 28, 66, 10, 5, '#9aa7ad');                                                    // exhaust
            box(-16, 2, 40, 34, 8, '#4a5a61');                                                     // engine
            c.beginPath(); c.moveTo(-34, -6); c.quadraticCurveTo(0, -46, 46, -22); c.lineTo(30, 8); c.lineTo(-22, 8); c.closePath(); c.fillStyle = C.red; c.fill(); // tank
            box(-78, -24, 62, 16, 8, C.ink);                                                       // seat
            c.beginPath(); c.moveTo(-86, -18); c.lineTo(-52, -18); c.lineTo(-60, 2); c.closePath(); c.fillStyle = C.red; c.fill(); // tail
            line(44, -38, 24, -58, C.ink, 9); circle(22, -60, 7, C.ink);                           // handlebar
            circle(60, -30, 13, C.y); circle(60, -30, 6, '#fff3c4');                               // headlight
        },
        car() {
            c.beginPath(); c.moveTo(-70, -6); c.lineTo(-44, -54); c.quadraticCurveTo(-38, -62, -28, -62); c.lineTo(34, -62);
            c.quadraticCurveTo(46, -62, 54, -52); c.lineTo(84, -6); c.closePath(); c.fillStyle = '#1f6fd6'; c.fill();   // cabin
            box(-118, -10, 236, 58, 22, '#2b7de9');                                                 // body
            c.beginPath(); c.moveTo(-52, -8); c.lineTo(-34, -46); c.lineTo(-4, -46); c.lineTo(-4, -8); c.closePath(); c.fillStyle = '#d6ecff'; c.fill();
            c.beginPath(); c.moveTo(8, -8); c.lineTo(8, -46); c.lineTo(36, -46); c.lineTo(62, -8); c.closePath(); c.fillStyle = '#d6ecff'; c.fill();
            box(98, 4, 16, 14, 5, C.y); box(-116, 6, 12, 12, 4, C.red); box(-26, 12, 26, 6, 3, '#1b5cb8');
            [-64, 66].forEach(x => { circle(x, 48, 28, C.ink); circle(x, 48, 12, '#aab6bb'); });
        },
        flat() {
            box(30, -40, 78, 146, 8, '#58cbb4');
            for (let r = 0; r < 4; r++) box(52, -24 + r * 30, 34, 16, 4, '#e8fff9');
            box(-84, -106, 128, 212, 10, C.gd);
            for (let r = 0; r < 5; r++) for (let k = 0; k < 3; k++) box(-70 + k * 36, -90 + r * 34, 26, 20, 4, (r + k) % 3 === 0 ? C.y : '#e8fff9');
            box(-34, 76, 28, 30, 4, '#0b3a30');
            box(-104, 104, 222, 8, 4, '#8a979d');
        },
        sofa() {
            box(-96, -40, 192, 70, 22, '#f08a4b'); box(-112, -8, 44, 70, 18, '#e27634'); box(68, -8, 44, 70, 18, '#e27634');
            box(-78, 12, 156, 46, 14, '#ffa869'); box(-84, 58, 16, 22, 5, C.ink); box(68, 58, 16, 22, 5, C.ink);
        },
    };
    function icon(name, x, y, s) { at(x, y, s, 0, icons[name]); }

    // ---------- "FREE" burst badge ----------
    function burst(x, y, r, s, rot, label = 'ফ্রি', small) {
        at(x, y, s, rot, () => {
            c.save(); c.shadowColor = 'rgba(120,70,0,.35)'; c.shadowBlur = 26; c.shadowOffsetY = 10;
            c.beginPath();
            for (let i = 0; i < 32; i++) { const a = i / 32 * Math.PI * 2, rad = i % 2 ? r * .86 : r; c.lineTo(Math.cos(a) * rad, Math.sin(a) * rad); }
            c.closePath(); c.fillStyle = C.y; c.fill(); c.restore();
            circle(0, 0, r * .72, null, { stroke: 'rgba(255,255,255,.75)', lw: r * .035 });
            if (small) { txt(small, 0, -r * .36, r * .22, { color: C.ink, w: 700 }); txt(label, 0, r * .1, r * .62, { color: C.ink, w: 700 }); }
            else txt(label, 0, r * .04, r * .7, { color: C.ink, w: 700 });
        });
    }

    // ---------- the dodo mascot (about 300 wide; mood: 'happy' | 'worried') ----------
    function dodo(x, y, s, o = {}) {
        const mood = o.mood || 'happy', bob = o.bob || 0, flip = o.flip ? -1 : 1;
        c.save(); c.translate(x, y + bob); c.scale(s * flip, s);
        const dark = o.dark || '#0c4a3c', mid = '#1a7a66';
        line(-18, 98, -22, 140, C.y, 11); line(26, 98, 30, 140, C.y, 11);                           // legs
        line(-22, 140, -44, 146, C.y, 9); line(-22, 140, -2, 146, C.y, 9); line(30, 140, 8, 146, C.y, 9); line(30, 140, 52, 146, C.y, 9);
        [[-96, 6, -30], [-104, 26, -8], [-96, 46, 14]].forEach(([tx, ty, a]) => at(tx, ty, 1, a, () => { c.beginPath(); c.ellipse(0, 0, 34, 14, 0, 0, Math.PI * 2); c.fillStyle = mid; c.fill(); }));
        c.beginPath(); c.ellipse(0, 34, 90, 78, 0, 0, Math.PI * 2); c.fillStyle = dark; c.fill();   // body
        c.beginPath(); c.ellipse(16, 52, 56, 48, 0, 0, Math.PI * 2); c.fillStyle = mid; c.fill();    // belly
        line(34, -8, 56, -58, dark, 58);                                                            // neck
        circle(58, -62, 46, dark);                                                                  // head
        at(-18, 30, 1, -18 + (o.wing || 0), () => { c.beginPath(); c.ellipse(0, 0, 44, 30, 0, 0, Math.PI * 2); c.fillStyle = '#083a2f'; c.fill(); });
        c.beginPath(); c.moveTo(88, -84); c.quadraticCurveTo(150, -84, 150, -44); c.quadraticCurveTo(150, -22, 128, -18);
        c.quadraticCurveTo(134, -40, 92, -40); c.closePath(); c.fillStyle = C.y; c.fill();          // beak
        c.beginPath(); c.moveTo(134, -40); c.quadraticCurveTo(152, -36, 128, -18); c.quadraticCurveTo(134, -30, 126, -40); c.closePath(); c.fillStyle = C.yd; c.fill();
        circle(66, -72, 15, '#fff'); circle(mood === 'worried' ? 68 : 70, mood === 'worried' ? -68 : -72, 7, C.ink);
        if (mood === 'worried') { line(52, -96, 80, -88, C.ink, 5); c.beginPath(); c.moveTo(20, -100); c.quadraticCurveTo(8, -80, 20, -72); c.quadraticCurveTo(32, -80, 20, -100); c.fillStyle = '#7fd4ff'; c.fill(); }
        else line(54, -92, 78, -96, C.ink, 5);
        if (o.bag) { box(-150, 10, 74, 84, 10, C.y); c.beginPath(); c.arc(-113, 12, 20, Math.PI, 0); c.strokeStyle = C.yd; c.lineWidth = 7; c.stroke(); }
        c.restore();
    }

    // ---------- logo: dodo + "DoDo Bazar" ----------
    function logo(x, y, s, color = '#fff', dark) {
        at(x, y, s, 0, () => {
            dodo(-150, -4, .5, { dark: dark || '#0b3a30' });
            txt('DoDo', -62, -34, 46, { color, w: 800, f: LATIN, align: 'left' });
            txt('Bazar', -64, 26, 92, { color, w: 800, f: LATIN, align: 'left' });
        });
    }

    // ---------- phone mock-up: draws the frame and calls screen(w, h) with the origin at the screen's top-left ----------
    function phone(x, y, s, rot, screen) {
        const w = 300, h = 600;
        at(x, y, s, rot, () => {
            box(-w / 2, -h / 2, w, h, 46, C.ink, { shadow: 50, shadowColor: 'rgba(15,45,40,.32)' });
            const sw = w - 22, sh = h - 22;
            c.save(); rr(-sw / 2, -sh / 2, sw, sh, 36); c.clip(); c.translate(-sw / 2, -sh / 2);
            c.fillStyle = '#fff'; c.fillRect(0, 0, sw, sh);
            screen(sw, sh);
            c.restore();
            box(-38, -h / 2 + 18, 76, 16, 8, C.ink);
        });
    }
    /** The app's green header bar inside the phone. */
    function appBar(sw, title) {
        c.fillStyle = C.g; c.fillRect(0, 0, sw, 86);
        txt(title || 'DoDoBazar', sw / 2, 56, 26, { color: '#fff', w: 800, f: title ? FONT : LATIN });
    }

    // ---------- small brand marks kept on screen during the video ----------
    function brand(light) {
        const col = light ? C.gd : '#fff';
        if (L.portrait) {
            logo(46, -L.hh + 130, .8, col, light ? '#0c4a3c' : '#0b3a30');
            const w = width('dodobazar.com', 34, 800, LATIN) + 70;
            box(-w / 2, L.hh - 122, w, 64, 32, light ? C.g : 'rgba(255,255,255,.18)');
            txt('dodobazar.com', 0, L.hh - 89, 34, { color: '#fff', w: 800, f: LATIN });
        } else {
            logo(-L.hw + 150, -L.hh + 74, .4, col, light ? '#0c4a3c' : '#0b3a30');
            txt('dodobazar.com', L.hw - 40, L.hh - 44, 30, { color: light ? C.gd : '#fff', w: 800, f: LATIN, align: 'right' });
        }
    }

    // ---------- scene change: a slanted yellow + green band sweeps across ----------
    function wipe(t, cutTime) {
        const p = P(t, cutTime - .3, .6); if (p <= 0 || p >= 1) return;
        const skew = .28, w = L.hw * 2 + L.hh * 2 * skew + 260, travel = L.hw + w / 2 + L.hh * skew + 40;
        const x = lerp(-travel, travel, E.io(p));
        c.save(); c.transform(1, 0, -skew, 1, 0, 0);
        c.fillStyle = C.y; c.fillRect(x - w / 2, -L.hh - 20, w, L.hh * 2 + 40);
        c.fillStyle = C.g; c.fillRect(x - w / 2 + 70, -L.hh - 20, w - 140, L.hh * 2 + 40);
        c.restore();
    }

    // ---------- one frame ----------
    const VIDEOS = {};
    function frame(ctx, W, H, id, t) {
        const V = VIDEOS[id], u = Math.min(W, H) / 1080;
        c = ctx;
        const portrait = H > W * 1.2, landscape = W > H * 1.2;
        L = { hw: W / 2 / u, hh: H / 2 / u, portrait, landscape, ch: portrait ? 760 : 430, K: portrait ? 1.22 : 1 };
        L.Y = f => f * L.ch;
        t = cl(t, 0, V.duration - 1e-4);
        let i = V.scenes.length - 1; while (i > 0 && t < V.scenes[i].start) i--;
        const sc = V.scenes[i], end = i + 1 < V.scenes.length ? V.scenes[i + 1].start : V.duration;
        c.save(); c.setTransform(u, 0, 0, u, W / 2, H / 2);
        sc.draw(t - sc.start, end - sc.start, t);
        if (sc.brand !== false) brand(sc.light !== false);
        V.scenes.forEach((s, k) => { if (k > 0) (V.wipe || wipe)(t, s.start); });   // a video may bring its own scene change
        c.restore();
    }

    return { C, FONT, LATIN, cl, lerp, P, E, pop, rnd, rr, box, circle, line, txt, width, at, pill, bgLight, bgGreen, confetti, icons, icon, burst,
        dodo, logo, phone, appBar, VIDEOS, frame, get c() { return c; }, get L() { return L; } };
})();
