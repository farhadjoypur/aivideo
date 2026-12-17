'use strict';
/*
 * Scenery for the Islamic shorts (9:16, x -540..540, y -960..960; people stand on y ≈ 640).
 *   W.pattern, W.lantern, W.arch    ornaments
 *   W.bg(name, t, o)                home | kitchen | street | mosque | desert | medina | garden | hills | night | islamic
 */
const W = (() => {
    const { box, circle, txt, at, P, E, pop, rnd } = DB;
    const c = () => DB.c, L = () => DB.L;
    const FLOOR = 640;

    function fill(col) { const l = L(); c().fillStyle = col; c().fillRect(-l.hw, -l.hh, l.hw * 2, l.hh * 2); }
    function vgrad(y1, y2, cols) { const g = c().createLinearGradient(0, y1, 0, y2); cols.forEach((col, i) => g.addColorStop(i / (cols.length - 1), col)); return g; }
    function rect(x, y, w, h, col) { c().fillStyle = col; c().fillRect(x, y, w, h); }

    /** Faint geometric 8-point-star lattice over the whole picture. */
    function pattern(t, col = '#ffffff', alpha = .06, size = 120) {
        const l = L(), ctx = c(); ctx.save(); ctx.globalAlpha = alpha; const off = (t * 10) % size;
        for (let y = -l.hh - size; y < l.hh + size; y += size) for (let x = -l.hw - size; x < l.hw + size; x += size) {
            PPL.star8(x + off * .5, y + off, size * .32, null, col);
            ctx.beginPath(); ctx.arc(x + off * .5, y + off, size * .12, 0, Math.PI * 2); ctx.strokeStyle = col; ctx.lineWidth = 2; ctx.stroke();
        }
        ctx.restore();
    }
    /** A hanging lantern (fanous) that swings a little and glows. */
    function lantern(x, y, s, t, col = '#e8b64c', rope = 260) {
        const ctx = c(), sw = Math.sin(t * 1.4 + x) * 5;
        ctx.save(); ctx.translate(x, y - rope); ctx.rotate(sw * Math.PI / 180);
        ctx.strokeStyle = 'rgba(232,182,76,.7)'; ctx.lineWidth = 3; ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(0, rope); ctx.stroke();
        ctx.translate(0, rope); ctx.scale(s, s);
        const glow = ctx.createRadialGradient(0, 70, 0, 0, 70, 170); glow.addColorStop(0, 'rgba(255,214,120,.45)'); glow.addColorStop(1, 'rgba(255,214,120,0)');
        ctx.fillStyle = glow; ctx.fillRect(-170, -100, 340, 340);
        ctx.fillStyle = col; ctx.beginPath(); ctx.moveTo(-18, 0); ctx.lineTo(18, 0); ctx.lineTo(34, 30); ctx.lineTo(-34, 30); ctx.closePath(); ctx.fill();
        ctx.fillStyle = '#ffe9a8'; ctx.beginPath(); ctx.moveTo(-34, 30); ctx.lineTo(34, 30); ctx.lineTo(44, 100); ctx.lineTo(22, 130); ctx.lineTo(-22, 130); ctx.lineTo(-44, 100); ctx.closePath(); ctx.fill();
        ctx.strokeStyle = col; ctx.lineWidth = 5; [-14, 14].forEach(lx => { ctx.beginPath(); ctx.moveTo(lx * 1.5, 30); ctx.lineTo(lx, 130); ctx.stroke(); });
        ctx.beginPath(); ctx.moveTo(-44, 100); ctx.lineTo(44, 100); ctx.stroke();
        ctx.fillStyle = col; ctx.beginPath(); ctx.moveTo(-22, 130); ctx.lineTo(22, 130); ctx.lineTo(0, 160); ctx.closePath(); ctx.fill();
        circle(0, -8, 8, col);
        ctx.restore();
    }
    /** The outline of a pointed arch (mihrab shape): a path, the caller fills or strokes it. */
    function arch(x, y, w, h) {
        const ctx = c(), r = w / 2, top = y - h / 2, bot = y + h / 2, spring = top + w * .62;
        ctx.beginPath(); ctx.moveTo(x - r, bot); ctx.lineTo(x - r, spring);
        ctx.quadraticCurveTo(x - r, top + w * .14, x, top); ctx.quadraticCurveTo(x + r, top + w * .14, x + r, spring);
        ctx.lineTo(x + r, bot); ctx.closePath();
    }
    function crescent(x, y, r, col, bg) { circle(x, y, r, col); circle(x + r * .38, y - r * .18, r * .86, bg); }
    function stars(t, n, seed, top, bottom) {
        const l = L(), r = rnd(seed), ctx = c();
        for (let i = 0; i < n; i++) { const x = (r() * 2 - 1) * l.hw, y = top + r() * (bottom - top), tw = .4 + .6 * Math.abs(Math.sin(t * (1 + r() * 2) + i)); ctx.globalAlpha = tw; circle(x, y, 1.5 + r() * 3, '#fff'); }
        ctx.globalAlpha = 1;
    }
    /** Domes and minarets as a silhouette. */
    function mosque(x, y, s, col) {
        at(x, y, s, 0, () => {
            const ctx = c(); ctx.fillStyle = col;
            ctx.fillRect(-260, -160, 520, 160);
            ctx.beginPath(); ctx.moveTo(-150, -160); ctx.quadraticCurveTo(-150, -330, 0, -380); ctx.quadraticCurveTo(150, -330, 150, -160); ctx.fill();
            ctx.fillRect(-4, -440, 8, 70); crescent(0, -455, 16, col, 'rgba(0,0,0,0)');
            [-1, 1].forEach(sd => { ctx.fillRect(sd * 330 - 22, -480, 44, 480); ctx.beginPath(); ctx.moveTo(sd * 330 - 30, -480); ctx.lineTo(sd * 330, -560); ctx.lineTo(sd * 330 + 30, -480); ctx.fill();
                ctx.fillRect(sd * 330 - 32, -330, 64, 16);
                ctx.beginPath(); ctx.moveTo(sd * 200 - 60, -160); ctx.quadraticCurveTo(sd * 200 - 60, -250, sd * 200, -270); ctx.quadraticCurveTo(sd * 200 + 60, -250, sd * 200 + 60, -160); ctx.fill(); });
        });
    }
    function palm(x, y, s, t, col = '#2e7d4f', trunk = '#8b6b4a') {
        at(x, y, s, Math.sin(t * .8 + x) * 1.5, () => {
            const ctx = c(); ctx.strokeStyle = trunk; ctx.lineWidth = 26; ctx.lineCap = 'round'; ctx.beginPath(); ctx.moveTo(0, 0); ctx.quadraticCurveTo(20, -200, -10, -400); ctx.stroke();
            ctx.fillStyle = col; for (let k = 0; k < 7; k++) { const a = -Math.PI / 2 + (k - 3) * .5 + Math.sin(t + k) * .05; ctx.save(); ctx.translate(-10, -400); ctx.rotate(a + Math.PI / 2);
                ctx.beginPath(); ctx.ellipse(0, -110, 30, 120, 0, 0, Math.PI * 2); ctx.fill(); ctx.restore(); }
        });
    }
    function tree(x, y, s, t) {
        at(x, y, s, 0, () => { box(-18, -220, 36, 220, 12, '#8b6b4a');
            [[-70, -280, 110], [70, -290, 110], [0, -370, 130], [0, -250, 120]].forEach(([tx, ty, r], i) => circle(tx + Math.sin(t + i) * 3, ty, r, i % 2 ? '#4caf73' : '#3f9f66')); });
    }
    function floorLine(col, y = FLOOR - 40) { const l = L(); rect(-l.hw, y, l.hw * 2, l.hh - y, col); }

    const SCENES = {
        /** Living room: warm wall, window (day or night), lamp, sofa, rug, a framed pattern. */
        home(t, o) {
            const l = L(), night = o.night;
            fill(vgrad(-l.hh, FLOOR, night ? ['#2d3a5a', '#3f4f72'] : ['#f6e7d0', '#efd9b8']));
            pattern(t, night ? '#ffffff' : '#c79a5a', .05, 110);
            box(-430, -520, 330, 420, 20, night ? '#1b2440' : '#cdeaf7');                   // window
            if (night) { stars(t, 22, 5, -500, -120); crescent(-260, -400, 44, '#ffe9a8', '#1b2440'); }
            else { circle(-180, -430, 46, '#fff3b0'); [[-330, -300], [-220, -260]].forEach(([cx, cy], i) => { const dx = (t * 12 + i * 60) % 80; circle(cx + dx, cy, 30, '#fff'); circle(cx + dx + 30, cy - 10, 36, '#fff'); circle(cx + dx + 64, cy, 28, '#fff'); }); }
            box(-438, -528, 346, 18, 8, night ? '#5a4632' : '#b08354'); box(-275, -520, 12, 420, 4, night ? '#5a4632' : '#b08354');
            box(-470, -540, 70, 470, 30, night ? '#8a3b4f' : '#d9776b'); box(-130, -540, 70, 470, 30, night ? '#8a3b4f' : '#d9776b');
            box(150, -520, 260, 300, 18, '#ffffff', { shadow: 18 }); box(166, -504, 228, 268, 12, night ? '#24315a' : '#1f6f5c');      // framed pattern
            PPL.star8(280, -370, 80, null, '#e8b64c'); PPL.star8(280, -370, 44, '#e8b64c');
            floorLine(night ? '#4a3b33' : '#c9a27c');
            c().fillStyle = night ? 'rgba(0,0,0,.15)' : 'rgba(255,255,255,.18)'; for (let i = -6; i < 7; i++) c().fillRect(i * 160 - 4, FLOOR - 40, 8, 400);
            c().save(); c().globalAlpha = .9; c().fillStyle = night ? '#7a3b4f' : '#b5524b'; c().beginPath(); c().ellipse(0, FLOOR + 90, 460, 90, 0, 0, Math.PI * 2); c().fill();
            c().strokeStyle = '#e8b64c'; c().lineWidth = 6; c().beginPath(); c().ellipse(0, FLOOR + 90, 420, 70, 0, 0, Math.PI * 2); c().stroke(); c().restore();
            if (o.sofa !== false) { box(-520, 300, 300, 230, 40, night ? '#3e6a8a' : '#4f8fbf'); box(-540, 380, 340, 180, 40, night ? '#33597a' : '#3f7fae'); }
            box(380, 220, 24, 380, 8, '#6b5a4a'); c().fillStyle = '#ffe9a8'; c().beginPath(); c().moveTo(330, 220); c().lineTo(454, 220); c().lineTo(420, 140); c().lineTo(364, 140); c().closePath(); c().fill();
            if (night) { const g = c().createRadialGradient(392, 200, 0, 392, 200, 300); g.addColorStop(0, 'rgba(255,220,140,.35)'); g.addColorStop(1, 'rgba(255,220,140,0)'); c().fillStyle = g; c().fillRect(0, -200, 700, 900); }
        },
        kitchen(t, o) {
            const l = L();
            fill(vgrad(-l.hh, FLOOR, ['#e8f4f0', '#d6ebe4']));
            for (let y = -300; y < 260; y += 70) for (let x = -l.hw; x < l.hw; x += 70) box(x + 3, y + 3, 64, 64, 6, (x / 70 + y / 70) % 2 ? '#cfe6de' : '#dff0ea');
            box(-460, -620, 360, 220, 14, '#b88b5e'); box(-450, -610, 160, 200, 8, '#c99a6b'); box(-270, -610, 160, 200, 8, '#c99a6b');
            box(120, -640, 300, 260, 18, '#bfe6f7'); box(262, -640, 10, 260, 2, '#fff'); box(120, -520, 300, 10, 2, '#fff');
            floorLine('#9aa9a4', 300);
            box(-l.hw, 260, l.hw * 2, 60, 10, '#6c7a75'); box(-l.hw, 300, l.hw * 2, 360, 0, '#8d6e53');
            for (let x = -480; x < 480; x += 240) { box(x + 10, 340, 220, 280, 12, '#a17f61'); circle(x + 200, 480, 8, '#e8b64c'); }
            box(-250, 210, 280, 50, 10, '#2d3436'); [-180, -40].forEach(x => { c().strokeStyle = '#555'; c().lineWidth = 6; c().beginPath(); c().ellipse(x, 220, 50, 12, 0, 0, Math.PI * 2); c().stroke(); });
            if (o.flame) [-180, -40].forEach((x, i) => { const f = 1 + Math.sin(t * 20 + i) * .15; c().fillStyle = '#4fa3ff'; c().beginPath(); c().ellipse(x, 212, 34 * f, 8, 0, 0, Math.PI * 2); c().fill(); });
            box(200, 150, 120, 110, 14, '#e17055'); box(190, 140, 140, 24, 10, '#c0563f');
        },
        street(t, o) {
            const l = L(), night = o.night;
            fill(vgrad(-l.hh, 200, night ? ['#0e1a3a', '#24386b'] : ['#9fd8f5', '#e9f6fb']));
            if (night) { stars(t, 40, 3, -900, -100); crescent(300, -640, 50, '#ffe9a8', '#13224a'); } else { circle(330, -640, 70, '#fff3b0');
                [[-380, -560], [120, -700]].forEach(([cx, cy], i) => { const dx = (t * 15 + i * 200) % 300 - 60; circle(cx + dx, cy, 40, '#fff'); circle(cx + dx + 44, cy - 14, 50, '#fff'); circle(cx + dx + 92, cy, 38, '#fff'); }); }
            mosque(0, 180, .9, night ? '#1a2a52' : '#b9d7e6');
            tree(-430, 300, .9, t); tree(440, 330, .8, t);
            floorLine(night ? '#38425c' : '#cfc6b4', 300); box(-l.hw, 300, l.hw * 2, 30, 0, night ? '#2c3550' : '#b9ae98');
            for (let i = -4; i < 5; i++) box(i * 240 - 60, 470, 120, 14, 7, night ? '#55607a' : '#e8e0cf');
        },
        mosque(t, o) {
            const l = L();
            fill(vgrad(-l.hh, l.hh, ['#0f3d38', '#1c5a50']));
            pattern(t, '#e8b64c', .07, 130);
            [-300, 0, 300].forEach(x => { c().save(); arch(x, -120, 250, 900); c().fillStyle = 'rgba(255,233,168,.10)'; c().fill(); c().strokeStyle = 'rgba(232,182,76,.55)'; c().lineWidth = 6; c().stroke(); c().restore(); });
            [-300, 0, 300].forEach((x, i) => lantern(x, -480, .9, t + i));
            floorLine('#e9dcc0', 330); for (let i = -5; i < 6; i++) box(i * 200 - 90, 360, 180, 260, 10, i % 2 ? '#a83c3c' : '#8e2f2f');
        },
        desert(t, o) {
            const l = L(), night = o.night, ctx = c();
            fill(vgrad(-l.hh, 300, night ? ['#0b1430', '#2b2a55', '#6a4b6b'] : ['#f6c27a', '#fbe3b0', '#fff4dc']));
            if (night) { stars(t, 60, 9, -900, 100); crescent(-280, -620, 56, '#ffe9a8', '#0f1838'); } else { const g = ctx.createRadialGradient(260, -500, 0, 260, -500, 260); g.addColorStop(0, 'rgba(255,255,255,.95)'); g.addColorStop(.3, 'rgba(255,240,190,.8)'); g.addColorStop(1, 'rgba(255,240,190,0)'); ctx.fillStyle = g; ctx.fillRect(-l.hw, -l.hh, l.hw * 2, l.hh * 2); }
            [[160, night ? '#3c2f4f' : '#e9b46a', .2], [330, night ? '#4a3a52' : '#ddA25a', .35], [520, night ? '#5a4552' : '#cf8f4c', .5]].forEach(([yb, col, sp], i) => {
                ctx.fillStyle = col; ctx.beginPath(); ctx.moveTo(-l.hw, l.hh);
                for (let x = -l.hw; x <= l.hw; x += 20) ctx.lineTo(x, yb + Math.sin(x / (220 - i * 40) + i * 2 + t * sp * .1) * (50 - i * 8));
                ctx.lineTo(l.hw, l.hh); ctx.closePath(); ctx.fill(); });
            if (o.palms !== false) { palm(-420, 260, .8, t, night ? '#203a2f' : '#2e7d4f', night ? '#3a2e28' : '#8b6b4a'); palm(430, 300, .7, t, night ? '#203a2f' : '#2e7d4f', night ? '#3a2e28' : '#8b6b4a'); }
        },
        medina(t, o) {
            const l = L(), ctx = c();
            fill(vgrad(-l.hh, 300, ['#f3b07a', '#f8d6a6', '#fdf0d6']));
            circle(-200, -380, 110, 'rgba(255,240,200,.9)');
            [[-500, 120, 200, 230], [-300, 60, 170, 290], [-120, 140, 160, 210], [60, 80, 200, 270], [260, 120, 160, 230], [420, 60, 160, 290]].forEach(([x, y, w, h], i) => {
                box(x, y - h + 300, w, h, 8, i % 2 ? '#d8b48a' : '#c9a277'); box(x + w / 2 - 22, y + 240, 44, 60, 22, '#7a5a3a');
                box(x + 20, y - h + 340, 40, 40, 6, 'rgba(90,60,30,.35)'); });
            palm(-440, 380, .8, t); palm(470, 420, .7, t);
            floorLine('#e2c49a', 360);
        },
        garden(t, o) {
            const l = L();
            fill(vgrad(-l.hh, 300, ['#bfe7ff', '#eaf8ff']));
            circle(-300, -620, 64, '#fff3b0');
            [[-380, -560], [200, -720]].forEach(([cx, cy], i) => { const dx = (t * 15 + i * 200) % 300 - 60; circle(cx + dx, cy, 40, '#fff'); circle(cx + dx + 44, cy - 14, 50, '#fff'); circle(cx + dx + 92, cy, 38, '#fff'); });
            const ctx = c(); ctx.fillStyle = '#8fd17a'; ctx.beginPath(); ctx.moveTo(-l.hw, 300); ctx.quadraticCurveTo(0, 180, l.hw, 300); ctx.lineTo(l.hw, l.hh); ctx.lineTo(-l.hw, l.hh); ctx.fill();
            tree(-400, 320, 1, t); tree(420, 300, .85, t);
            floorLine('#74c069', 380);
            const r = rnd(4); for (let i = 0; i < 26; i++) { const x = (r() * 2 - 1) * 500, y = 420 + r() * 480, col = ['#ff6b81', '#ffd166', '#fff', '#a29bfe'][i % 4];
                for (let k = 0; k < 5; k++) circle(x + Math.cos(k * 1.26) * 12, y + Math.sin(k * 1.26) * 12, 9, col); circle(x, y, 7, '#ffb703'); }
            for (let x = -520; x < 540; x += 70) { box(x, 230, 16, 150, 4, '#f4e1c1'); } box(-l.hw, 260, l.hw * 2, 14, 4, '#f4e1c1'); box(-l.hw, 320, l.hw * 2, 14, 4, '#f4e1c1');
        },
        hills(t, o) {
            const l = L(), ctx = c();
            fill(vgrad(-l.hh, 300, ['#ffd9a0', '#fff1d6']));
            circle(260, -540, 90, '#fff6c9');
            [[120, '#d9c08a'], [260, '#c7ab70'], [420, '#b8985c']].forEach(([yb, col], i) => { ctx.fillStyle = col; ctx.beginPath(); ctx.moveTo(-l.hw, l.hh);
                for (let x = -l.hw; x <= l.hw; x += 20) ctx.lineTo(x, yb + Math.sin(x / 180 + i * 1.7) * 60); ctx.lineTo(l.hw, l.hh); ctx.closePath(); ctx.fill(); });
            palm(-430, 360, .6, t); tree(420, 380, .7, t);
        },
        night(t, o) {
            const l = L();
            fill(vgrad(-l.hh, l.hh, ['#07122e', '#16285a', '#2c2758']));
            stars(t, 80, 11, -l.hh, l.hh * .4);
            crescent(250, -600, 70, '#ffe9a8', '#0c1838');
            mosque(0, 620, 1.1, '#0b1533');
        },
        islamic(t, o) {
            const l = L(), pal = o.pal || {};
            const g = c().createLinearGradient(-l.hw, -l.hh, l.hw, l.hh); g.addColorStop(0, pal.a || '#0f4c45'); g.addColorStop(1, pal.b || '#06211e');
            c().fillStyle = g; c().fillRect(-l.hw, -l.hh, l.hw * 2, l.hh * 2);
            [[pal.glow || 'rgba(232,182,76,.22)', -260 + Math.sin(t * .5) * 100, -520, 640], ['rgba(255,255,255,.07)', 300 + Math.cos(t * .4) * 100, 560, 700]].forEach(([col, x, y, r]) => {
                const rg = c().createRadialGradient(x, y, 0, x, y, r); rg.addColorStop(0, col); rg.addColorStop(1, 'rgba(0,0,0,0)'); c().fillStyle = rg; c().fillRect(-l.hw, -l.hh, l.hw * 2, l.hh * 2); });
            pattern(t, pal.line || '#e8b64c', .08, 130);
            if (o.lanterns !== false) { lantern(-380, -620, .8, t, pal.gold || '#e8b64c', 200); lantern(390, -560, .65, t + 1, pal.gold || '#e8b64c', 260); }
        },
    };
    function bg(name, t, o = {}) { (SCENES[name] || SCENES.islamic)(t, o); }

    /** A phone in the middle with a chat; msgs = [[side 'l'|'r', text, time]], shows those with time <= t. */
    function chat(t, msgs, o = {}) {
        const ctx = c(), w = 600, h = 1000, x = 0, y = o.y ?? -120;
        at(x, y, o.scale || 1, o.rot || 0, () => {
            box(-w / 2 - 22, -h / 2 - 22, w + 44, h + 44, 70, '#1e2328', { shadow: 60, shadowColor: 'rgba(0,0,0,.5)' });
            box(-w / 2, -h / 2, w, h, 52, '#efe7dd');
            box(-w / 2, -h / 2, w, 130, 0, '#1f7a6c'); ctx.save(); DB.rr(-w / 2, -h / 2, w, h, 52); ctx.clip(); box(-w / 2, -h / 2, w, 130, 0, '#1f7a6c'); ctx.restore();
            circle(-w / 2 + 70, -h / 2 + 76, 32, '#cfd8dc'); txt(o.name || 'অচেনা নম্বর', -w / 2 + 120, -h / 2 + 76, 34, { color: '#fff', w: 700, align: 'left' });
            let yy = -h / 2 + 180;
            msgs.forEach(([side, s, tm]) => {
                if (t < tm) return; const p = pop(t, tm, .35), tw = Math.min(400, DB.width(s, 34, 600) + 50), mx = side === 'r' ? w / 2 - 30 - tw : -w / 2 + 30;
                at(mx + tw / 2, yy + 36, Math.min(1, p), 0, () => { box(-tw / 2, -36, tw, 72, 22, side === 'r' ? '#d4f7c5' : '#ffffff', { shadow: 6 }); txt(s, 0, 2, 34, { color: '#1f2d33', w: 600 }); });
                yy += 96;
            });
        });
    }
    return { FLOOR, bg, pattern, lantern, arch, crescent, stars, mosque, palm, tree, chat };
})();
