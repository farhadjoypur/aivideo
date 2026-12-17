'use strict';
/*
 * Animated people for the Islamic shorts: soft, rounded, faceless figures (no eyes or mouth),
 * dressed the Bangladeshi way – panjabi and tupi for men, hijab and abaya for women, children, elders.
 * Feelings come from the pose, the body motion and small signs above the head (emotes).
 *
 *   PPL.draw(who, x, y, scale, pose, t, o)   feet at (x, y); who = a key of PPL.CH or a spec
 *   o: { dir: 1 | -1, item: 'phone' | 'cup' | ..., emote: 'heart' | '!' | ..., et: time the emote appeared, walk: true }
 * The prophets and the companions are never drawn: their stories are told with scenery and text.
 */
const PPL = (() => {
    const { box, circle, txt, at, P, E, pop } = DB;
    const c = () => DB.c;
    const rad = d => d * Math.PI / 180;

    // ---------- the cast ----------
    const CH = {
        rashed:  { g: 'm', skin: '#e8b48a', top: '#4a90c2', top2: '#3a78a6', pants: '#2c3e50', hair: '#2b211b', beard: '#3b2a20', tupi: '#ffffff' },
        abbu:    { g: 'm', skin: '#d9a066', top: '#5b6b8c', top2: '#4a5874', pants: '#2b2f3a', hair: '#3a3a3a', beard: '#4a4a4a', tupi: '#ffffff' },
        tanvir:  { g: 'm', skin: '#c68642', top: '#e0a33a', top2: '#c98b22', pants: '#3d3328', hair: '#1f1a16', beard: '#2a201a', tupi: '#f6f1e4' },
        sakib:   { g: 'm', skin: '#e3a878', top: '#3aa17e', top2: '#2d8467', pants: '#263b4a', hair: '#1f1a16' },
        fahim:   { g: 'm', skin: '#dcaa7c', top: '#7a6fd0', top2: '#6459b8', pants: '#2c2c3a', hair: '#231b16', teen: true },
        dada:    { g: 'm', skin: '#d6a274', top: '#f1eee6', top2: '#d9d4c7', pants: '#8a8578', hair: '#e7e7e7', beard: '#f4f4f4', tupi: '#ffffff', old: true },
        sumaiya: { g: 'f', skin: '#efc29b', hijab: '#c0577a', hijab2: '#a8466a', top: '#7a3b5c', top2: '#64304b' },
        ammu:    { g: 'f', skin: '#e2ad84', hijab: '#2f8f83', hijab2: '#257369', top: '#1f5f57', top2: '#174a44' },
        rumana:  { g: 'f', skin: '#e6b48c', hijab: '#e07a3f', hijab2: '#c4652f', top: '#8a4a2a', top2: '#713c22' },
        shirin:  { g: 'f', skin: '#d8a27a', hijab: '#5c7cfa', hijab2: '#4a66d8', top: '#34418a', top2: '#2a3570' },
        mehjabin:{ g: 'f', skin: '#f0c7a4', hijab: '#b48ad6', hijab2: '#9a70bd', top: '#5d4a86', top2: '#4b3b6e' },
        dadi:    { g: 'f', skin: '#dba77f', hijab: '#f4f4f4', hijab2: '#dedede', top: '#8c8c9c', top2: '#77778a', old: true },
        ayan:    { g: 'm', skin: '#e8b48a', top: '#7cc4e8', top2: '#5fb0da', pants: '#30506a', hair: '#2b211b', tupi: '#ffffff', kid: true },
        nusrat:  { g: 'f', skin: '#efc29b', hijab: '#f29bb2', hijab2: '#e57f9b', top: '#f6c1cf', top2: '#eba7b9', kid: true },
        maryam:  { g: 'f', skin: '#e0aa80', hijab: '#9b7fd1', hijab2: '#8468bd', top: '#c9b8f0', top2: '#b39fe3', kid: true },
    };

    // arm poses: [upper, fore] for the left and the right arm, in degrees from straight down, positive = away from the body
    function arms(pose, t) {
        const s = Math.sin(t * 6), s2 = Math.sin(t * 3);
        switch (pose) {
            case 'talk':   return [[12, 8], [38 + s2 * 8, 105 + s * 22]];
            case 'talk2':  return [[38 + s2 * 8, 105 + s * 22], [12, 8]];
            case 'wave':   return [[12, 8], [150, 165 + Math.sin(t * 12) * 28]];
            case 'point':  return [[12, 8], [86, 88]];
            case 'hips':   return [[38, -45], [38, -45]];
            case 'shrug':  return [[28, 128], [28, 128]];
            case 'cheer':  return [[155 + s * 8, 172], [155 - s * 8, 172]];
            case 'think':  return [[12, 8], [-10, -150]];
            case 'hold':   return [[12, 8], [14, 100]];
            case 'phone':  return [[12, 8], [8, 150]];
            case 'give':   return [[12, 8], [70, 80]];
            case 'pull':   return [[12, 8], [78 + s * 6, 84 + s * 6]];
            case 'hug':    return [[46, -62], [46, -62]];
            case 'cry':    return [[-8, -150], [-8, -150]];
            case 'face':   return [[12, 8], [-8, -158]];
            case 'laugh':  return [[22, -62], [22, -62]];
            case 'pray':   return [[20, -128], [20, -128]];
            case 'dua':    return [[22, 128], [22, 128]];
            case 'walk':
            case 'run': { const k = pose === 'run' ? 40 : 22, w = Math.sin(t * (pose === 'run' ? 14 : 8)); return [[k * w, k * w + 25], [-k * w, -k * w + 25]]; }
            default:       return [[12 + s2 * 2, 8 + s2 * 2], [12 - s2 * 2, 8 - s2 * 2]];
        }
    }

    function limb(x1, y1, len, a, sgn, lw, color) {
        const x2 = x1 + Math.sin(rad(a)) * len * sgn, y2 = y1 + Math.cos(rad(a)) * len;
        const ctx = c(); ctx.beginPath(); ctx.moveTo(x1, y1); ctx.lineTo(x2, y2); ctx.strokeStyle = color; ctx.lineWidth = lw; ctx.lineCap = 'round'; ctx.stroke();
        return [x2, y2];
    }

    // ---------- small things people hold ----------
    const ITEMS = {
        phone(t) { box(-24, -44, 48, 88, 10, '#1e2328'); box(-19, -37, 38, 70, 5, '#7fd6ff'); circle(0, 39, 3, '#555'); },
        cup(t) { box(-26, -26, 52, 50, 10, '#ffffff', { shadow: 6 }); box(-26, -26, 52, 12, 6, '#c27b4a');
            const x = c(); x.beginPath(); x.arc(30, -2, 14, -Math.PI / 2, Math.PI / 2); x.strokeStyle = '#fff'; x.lineWidth = 7; x.stroke();
            for (let i = 0; i < 2; i++) { x.globalAlpha = .5; x.beginPath(); const yy = -40 - ((t * 30 + i * 18) % 36); x.moveTo(-8 + i * 14, yy); x.quadraticCurveTo(-18 + i * 14, yy - 10, -8 + i * 14, yy - 20); x.strokeStyle = '#fff'; x.lineWidth = 4; x.stroke(); x.globalAlpha = 1; } },
        remote(t) { box(-16, -50, 32, 100, 12, '#2d3436'); circle(0, -32, 8, '#e74c3c'); for (let i = 0; i < 3; i++) for (let j = 0; j < 2; j++) circle(-7 + j * 14, -10 + i * 16, 4, '#b2bec3'); },
        pan(t) { const x = c(); x.fillStyle = '#3d3d3d'; x.beginPath(); x.ellipse(60, 0, 70, 22, 0, 0, Math.PI * 2); x.fill(); box(-40, -6, 60, 12, 6, '#5a4632');
            x.fillStyle = '#2b1d14'; x.beginPath(); x.ellipse(60, -4, 50, 14, 0, 0, Math.PI * 2); x.fill(); },
        glass(t) { const x = c(); x.globalAlpha = .85; x.fillStyle = '#cfefff'; x.beginPath(); x.moveTo(-20, -34); x.lineTo(20, -34); x.lineTo(15, 34); x.lineTo(-15, 34); x.closePath(); x.fill(); x.globalAlpha = 1; box(-17, 0, 34, 30, 4, 'rgba(120,200,255,.7)'); },
        gift(t) { box(-34, -30, 68, 60, 8, '#e84393'); box(-6, -30, 12, 60, 2, '#ffd166'); box(-34, -6, 68, 12, 2, '#ffd166'); circle(-10, -36, 10, '#ffd166'); circle(10, -36, 10, '#ffd166'); },
        choco(t) { box(-34, -18, 68, 36, 6, '#6d3b1f'); box(-34, -18, 30, 36, 6, '#e8b64c'); },
        book(t) { box(-40, -30, 80, 60, 6, '#1f7a5c'); box(-34, -24, 68, 48, 4, '#2a9a74'); PPL.star8(0, 0, 14, '#e8b64c'); },
        medicine(t) { box(-22, -36, 44, 64, 8, '#ffffff', { shadow: 6 }); box(-22, -36, 44, 14, 6, '#e74c3c'); box(-4, -10, 8, 26, 2, '#e74c3c'); box(-13, -1, 26, 8, 2, '#e74c3c'); },
        cane(t) { const x = c(); x.strokeStyle = '#8b5a2b'; x.lineWidth = 10; x.lineCap = 'round'; x.beginPath(); x.moveTo(0, -10); x.lineTo(0, 300); x.stroke(); x.beginPath(); x.arc(-18, -10, 18, 0, Math.PI, true); x.stroke(); },
        jewel(t) { const x = c(); x.strokeStyle = '#f1c40f'; x.lineWidth = 6; x.beginPath(); x.arc(0, 0, 26, 0, Math.PI * 2); x.stroke(); circle(0, -26, 9, '#e84393'); },
    };

    // ---------- the 8-point star (Rub el Hizb shape) used as an ornament ----------
    function star8(x, y, r, fill, stroke) {
        const ctx = c(); ctx.save(); ctx.translate(x, y);
        for (let k = 0; k < 2; k++) { ctx.save(); ctx.rotate(k * Math.PI / 4); ctx.beginPath(); ctx.rect(-r * .72, -r * .72, r * 1.44, r * 1.44);
            if (fill) { ctx.fillStyle = fill; ctx.fill(); } if (stroke) { ctx.strokeStyle = stroke; ctx.lineWidth = r * .08; ctx.stroke(); } ctx.restore(); }
        ctx.restore();
    }

    // ---------- emotes (signs above the head) ----------
    function emote(kind, x, y, p, t) {
        if (!kind || p <= 0) return;
        const s = Math.min(1, p) , b = Math.sin(t * 5) * 6;
        at(x, y + b, s, 0, () => {
            const ctx = c();
            switch (kind) {
                case 'heart': { const hb = 1 + Math.sin(t * 8) * .06; ctx.save(); ctx.scale(hb, hb); ctx.fillStyle = '#ff5c8a'; ctx.beginPath(); ctx.moveTo(0, 26);
                    ctx.bezierCurveTo(-46, -6, -30, -46, 0, -22); ctx.bezierCurveTo(30, -46, 46, -6, 0, 26); ctx.fill(); ctx.restore();
                    circle(-30, -40, 8, '#ff8fb0'); circle(34, -30, 6, '#ff8fb0'); break; }
                case '!': box(-30, -54, 60, 92, 22, '#ffd166', { shadow: 10 }); txt('!', 0, -6, 74, { color: '#3d2c00', w: 900 }); break;
                case '?': box(-32, -54, 64, 92, 22, '#ffffff', { shadow: 10 }); txt('?', 0, -6, 70, { color: '#2d6cdf', w: 900 }); break;
                case '!?': box(-52, -54, 104, 92, 22, '#ffd166', { shadow: 10 }); txt('!?', 0, -6, 66, { color: '#3d2c00', w: 900 }); break;
                case 'anger': ctx.strokeStyle = '#ff4d4d'; ctx.lineWidth = 10; ctx.lineCap = 'round';
                    [[1, 1], [-1, 1], [1, -1], [-1, -1]].forEach(([a, bb]) => { ctx.beginPath(); ctx.moveTo(a * 8, bb * 26); ctx.quadraticCurveTo(a * 8, bb * 8, a * 26, bb * 8); ctx.stroke(); }); break;
                case 'steam': for (let i = 0; i < 3; i++) { const ph = (t * 1.6 + i / 3) % 1; ctx.globalAlpha = (1 - ph) * .9; circle((i - 1) * 40, 10 - ph * 70, 16 + ph * 16, '#ffffff'); ctx.globalAlpha = 1; } break;
                case 'sweat': ctx.fillStyle = '#7fd6ff'; ctx.beginPath(); ctx.moveTo(40, -30); ctx.quadraticCurveTo(62, 0, 40, 10); ctx.quadraticCurveTo(18, 0, 40, -30); ctx.fill(); break;
                case 'cloud': { ctx.fillStyle = '#8a97a6'; circle(-26, 0, 26, '#8a97a6'); circle(10, -10, 32, '#8a97a6'); circle(40, 4, 22, '#8a97a6'); box(-50, 0, 112, 26, 13, '#8a97a6');
                    ctx.strokeStyle = '#7fd6ff'; ctx.lineWidth = 5; for (let i = 0; i < 4; i++) { const ph = (t * 2 + i * .27) % 1; ctx.globalAlpha = 1 - ph; ctx.beginPath(); ctx.moveTo(-34 + i * 24, 34 + ph * 40); ctx.lineTo(-38 + i * 24, 48 + ph * 40); ctx.stroke(); } ctx.globalAlpha = 1; break; }
                case 'bulb': circle(0, -10, 34, '#ffe066', { shadow: 30 }); box(-16, 20, 32, 20, 5, '#b2bec3');
                    ctx.strokeStyle = '#ffe066'; ctx.lineWidth = 6; for (let i = 0; i < 5; i++) { const a = -Math.PI * (.15 + i * .175); ctx.beginPath(); ctx.moveTo(Math.cos(a) * 48, -10 + Math.sin(a) * 48); ctx.lineTo(Math.cos(a) * 64, -10 + Math.sin(a) * 64); ctx.stroke(); } break;
                case 'sparkle': for (let i = 0; i < 3; i++) { const sc = .6 + .4 * Math.sin(t * 6 + i * 2); at((i - 1) * 44, (i % 2) * -26, sc, 45 * i, () => { ctx.fillStyle = '#ffe066'; ctx.beginPath();
                    for (let k = 0; k < 8; k++) { const r = k % 2 ? 7 : 24, a = k * Math.PI / 4; ctx.lineTo(Math.cos(a) * r, Math.sin(a) * r); } ctx.closePath(); ctx.fill(); }); } break;
                case 'haha': txt('হা হা!', 0, 0, 50, { color: '#ffd166', w: 900, stroke: '#3d2c00', lw: 8 }); break;
                case 'zzz': txt('z', -20, 10, 34, { color: '#fff', w: 800 }); txt('Z', 10, -24, 50, { color: '#fff', w: 800 }); break;
                case 'music': txt('♪', -24, 0, 56, { color: '#fff', w: 800, f: 'Segoe UI Symbol' }); txt('♫', 26, -26, 56, { color: '#ffd166', w: 800, f: 'Segoe UI Symbol' }); break;
                case 'green': circle(-20, 0, 26, '#7bd389'); circle(12, -12, 30, '#7bd389'); circle(38, 4, 20, '#7bd389'); box(-42, 0, 100, 24, 12, '#7bd389'); txt('হিংসা', 8, 4, 26, { color: '#1d4d27', w: 800 }); break;
                case 'smoke': for (let i = 0; i < 4; i++) { const ph = (t * 1.2 + i / 4) % 1; ctx.globalAlpha = (1 - ph) * .8; circle(Math.sin(i * 2 + t) * 20, 20 - ph * 120, 20 + ph * 30, '#555'); ctx.globalAlpha = 1; } break;
                default: txt(kind, 0, 0, 48, { color: '#fff', w: 800, stroke: 'rgba(0,0,0,.35)', lw: 8 });
            }
        });
    }

    // ---------- a person ----------
    function draw(who, x, y, s, pose, t, o = {}) {
        const ch = typeof who === 'string' ? CH[who] : who;
        const dir = o.dir || 1, kid = !!ch.kid, teen = !!ch.teen, old = !!ch.old;
        const k = kid ? .6 : teen ? .88 : 1;                      // body length factor
        const hr = kid ? 64 : teen ? 70 : 75;                     // head radius
        const legH = 205 * k, torso = 215 * k, sh = -(legH + torso) + 10 * k, hip = -legH;
        const moving = o.walk || pose === 'walk' || pose === 'run';
        const bounce = pose === 'laugh' ? Math.abs(Math.sin(t * 16)) * 10 : pose === 'run' ? Math.abs(Math.sin(t * 14)) * 16 : moving ? Math.abs(Math.sin(t * 8)) * 8 : Math.sin(t * 2.4) * 3;
        const shake = pose === 'hips' && o.angry ? Math.sin(t * 40) * 3 : 0;
        const lean = old ? 5 : pose === 'run' ? 8 : pose === 'cry' || pose === 'sad' ? 4 : 0;
        const ctx = c();
        ctx.save(); ctx.translate(x + shake, y); ctx.scale(s * dir, s);
        // soft shadow on the floor
        ctx.save(); ctx.globalAlpha = .18; ctx.fillStyle = '#000'; ctx.beginPath(); ctx.ellipse(0, 4, 110 * k + 20, 18, 0, 0, Math.PI * 2); ctx.fill(); ctx.restore();
        ctx.translate(0, -bounce);
        // legs and shoes
        const sw = moving ? Math.sin(t * (pose === 'run' ? 14 : 8)) * (pose === 'run' ? 32 : 20) : 0;
        if (ch.g === 'm' || kid) {
            const legC = ch.g === 'm' ? ch.pants : ch.top2;
            [-1, 1].forEach(side => {
                const a = side * sw;
                ctx.save(); ctx.translate(side * 26 * k, hip); ctx.rotate(rad(a));
                box(-19 * k - 2, 0, 38 * k + 4, legH - 6, 18 * k, legC);
                ctx.fillStyle = '#2a2a2a'; ctx.beginPath(); ctx.ellipse(8 * k, legH - 8, 34 * k + 4, 14 * k + 3, 0, 0, Math.PI * 2); ctx.fill();
                ctx.restore();
            });
        } else {
            [-1, 1].forEach(side => { ctx.fillStyle = '#3a2a24'; ctx.beginPath(); ctx.ellipse(side * 34 + side * sw * .6, -8, 34, 13, 0, 0, Math.PI * 2); ctx.fill(); });
        }
        ctx.rotate(rad(lean));
        // body
        const topW = 92 * k + 6, botW = ch.g === 'f' ? (kid ? 104 : 150) : 112 * k + 4;
        const botY = ch.g === 'f' ? (kid ? hip + legH * .62 : -10) : hip + 55 * k;
        const hem = ch.g === 'f' ? Math.sin(t * (moving ? 8 : 2.4)) * (moving ? 10 : 3) : 0;
        const g = ctx.createLinearGradient(-botW, 0, botW, 0); g.addColorStop(0, ch.top); g.addColorStop(1, ch.top2);
        ctx.fillStyle = g; ctx.beginPath();
        ctx.moveTo(-topW + 22, sh); ctx.quadraticCurveTo(-topW, sh, -topW, sh + 26);
        ctx.lineTo(-botW + hem, botY); ctx.quadraticCurveTo(0, botY + 14, botW + hem, botY);
        ctx.lineTo(topW, sh + 26); ctx.quadraticCurveTo(topW, sh, topW - 22, sh); ctx.closePath(); ctx.fill();
        if (ch.g === 'm') {                                     // panjabi placket and buttons
            box(-7, sh + 8, 14, torso * .45, 6, 'rgba(255,255,255,.22)');
            for (let i = 0; i < 3; i++) circle(0, sh + 30 + i * 26 * k, 4, 'rgba(255,255,255,.7)');
        } else {
            ctx.fillStyle = 'rgba(255,255,255,.10)'; ctx.fillRect(-4, sh + 40, 8, (botY - sh) - 60);
        }
        // arms
        const [aL, aR] = arms(pose, t);
        const up = 118 * k, fo = 112 * k, lw = 38 * k + 4, armC = ch.g === 'f' ? ch.top2 : ch.top;
        let hand = null;
        [[-1, aL], [1, aR]].forEach(([sgn, [a1, a2]]) => {
            const sx = sgn * (topW - 12), sy = sh + 18;
            const [ex, ey] = limb(sx, sy, up, a1, sgn, lw, armC);
            const [hx, hy] = limb(ex, ey, fo, a2, sgn, lw, armC);
            circle(hx, hy, 19 * k + 3, ch.skin);
            if (sgn === 1) hand = [hx, hy];
        });
        // neck and head
        const hy = sh - hr + 8 - (kid ? 2 : 0);
        box(-18 * k, sh - 26, 36 * k, 34, 10, ch.skin);
        if (ch.g === 'f') {
            ctx.fillStyle = ch.hijab2; ctx.beginPath();                                     // hijab drape over the shoulders
            ctx.moveTo(-hr - 6, hy); ctx.quadraticCurveTo(-hr - 34, sh + 40, -topW + 4, sh + 62 * k);
            ctx.quadraticCurveTo(0, sh + 96 * k, topW - 4, sh + 62 * k); ctx.quadraticCurveTo(hr + 34, sh + 40, hr + 6, hy); ctx.closePath(); ctx.fill();
            circle(0, hy - 4, hr + 12, ch.hijab);
            ctx.fillStyle = ch.skin; ctx.beginPath(); ctx.ellipse(0, hy + 6, hr * .72, hr * .82, 0, 0, Math.PI * 2); ctx.fill();
            ctx.strokeStyle = ch.hijab2; ctx.lineWidth = 6; ctx.beginPath(); ctx.ellipse(0, hy + 6, hr * .72 + 4, hr * .82 + 4, 0, 0, Math.PI * 2); ctx.stroke();
        } else {
            circle(-hr + 2, hy + 4, 13 * (hr / 75), ch.skin); circle(hr - 2, hy + 4, 13 * (hr / 75), ch.skin);
            circle(0, hy, hr, ch.skin);
            ctx.save(); ctx.beginPath(); ctx.arc(0, hy, hr + 1, 0, Math.PI * 2); ctx.clip();     // hair
            ctx.fillStyle = ch.hair; ctx.beginPath(); ctx.ellipse(0, hy - hr * .62, hr * 1.1, hr * .62, 0, 0, Math.PI * 2); ctx.fill();
            if (ch.beard) { ctx.fillStyle = ch.beard; ctx.beginPath(); ctx.arc(0, hy, hr + 2, rad(8), rad(172)); ctx.closePath(); ctx.fill();
                ctx.fillStyle = ch.skin; ctx.beginPath(); ctx.ellipse(0, hy + hr * .05, hr * .66, hr * .42, 0, 0, Math.PI * 2); ctx.fill(); }
            ctx.restore();
            if (ch.tupi) { ctx.fillStyle = ch.tupi; ctx.beginPath(); ctx.ellipse(0, hy - hr * .7, hr * .86, hr * .42, 0, Math.PI, 0); ctx.closePath(); ctx.fill();
                box(-hr * .86, hy - hr * .74, hr * 1.72, 12, 6, 'rgba(0,0,0,.08)'); }
        }
        ctx.save(); ctx.globalAlpha = .28; circle(-hr * .38, hy + hr * .18, hr * .16, '#ff6b81'); circle(hr * .38, hy + hr * .18, hr * .16, '#ff6b81'); ctx.restore();
        if (pose === 'cry') for (let i = 0; i < 2; i++) { const ph = (t * 1.5 + i * .5) % 1; ctx.globalAlpha = 1 - ph; circle((i ? 1 : -1) * hr * .5, hy + hr * .3 + ph * 80, 9, '#7fd6ff'); ctx.globalAlpha = 1; }
        // item in the right hand
        if (o.item && hand && ITEMS[o.item]) at(hand[0] + 6, hand[1] - 8, 1, o.itemRot || 0, () => ITEMS[o.item](t));
        ctx.restore();
        // the emote is not mirrored
        if (o.emote) {
            const headTop = y - (legH - hy * -1 + hr) * s;
            emote(o.emote, x + (o.emoteX || 0) * s, y + (hy - bounce - hr - 70) * s, pop(t, o.et || 0, .4), t);
        }
        return { headY: y + (hy - hr) * s, headX: x, top: y + (hy - hr - 20) * s };
    }

    // ---------- animals (for the true stories, drawn instead of people) ----------
    function cat(x, y, s, t, o = {}) {
        const ctx = c(), col = o.color || '#f4a259', bob = Math.sin(t * 4) * 4;
        at(x, y, s, 0, () => {
            ctx.save(); ctx.globalAlpha = .18; ctx.fillStyle = '#000'; ctx.beginPath(); ctx.ellipse(0, 4, 90, 14, 0, 0, Math.PI * 2); ctx.fill(); ctx.restore();
            ctx.strokeStyle = col; ctx.lineWidth = 16; ctx.lineCap = 'round'; ctx.beginPath(); ctx.moveTo(-70, -40); ctx.quadraticCurveTo(-120, -60 + Math.sin(t * 5) * 20, -100, -120); ctx.stroke();
            ctx.fillStyle = col; ctx.beginPath(); ctx.ellipse(-10, -50, 80, 48, 0, 0, Math.PI * 2); ctx.fill();
            [-50, -20, 20, 50].forEach(lx => box(lx - 10, -30, 20, 30, 10, col));
            ctx.save(); ctx.translate(60, -100 + bob);
            ctx.fillStyle = col; ctx.beginPath(); ctx.moveTo(-40, -20); ctx.lineTo(-30, -70); ctx.lineTo(-6, -36); ctx.lineTo(6, -36); ctx.lineTo(30, -70); ctx.lineTo(40, -20); ctx.closePath(); ctx.fill();
            circle(0, 0, 50, col); circle(-18, -6, 7, '#2d3436'); circle(18, -6, 7, '#2d3436'); circle(-15, -9, 2.5, '#fff'); circle(21, -9, 2.5, '#fff');
            ctx.fillStyle = '#ff8fa3'; ctx.beginPath(); ctx.moveTo(-6, 8); ctx.lineTo(6, 8); ctx.lineTo(0, 15); ctx.closePath(); ctx.fill();
            ctx.strokeStyle = '#8a5a3a'; ctx.lineWidth = 2; [[-1, 0], [-1, 8], [1, 0], [1, 8]].forEach(([sd, dy]) => { ctx.beginPath(); ctx.moveTo(sd * 20, 14 + dy); ctx.lineTo(sd * 52, 8 + dy * 1.6); ctx.stroke(); });
            ctx.globalAlpha = .3; circle(-28, 14, 9, '#ff6b81'); circle(28, 14, 9, '#ff6b81'); ctx.globalAlpha = 1;
            ctx.restore();
            for (let i = 0; i < 3; i++) box(-50 + i * 30, -90, 10, 26, 5, 'rgba(120,60,20,.25)');
        });
    }
    function bird(x, y, s, t, o = {}) {
        const ctx = c(), hop = Math.abs(Math.sin(t * 5)) * 26, flap = Math.sin(t * 22) * .5;
        at(x, y - hop, s, 0, () => {
            ctx.fillStyle = o.color || '#ff9f43'; ctx.beginPath(); ctx.ellipse(0, 0, 46, 36, 0, 0, Math.PI * 2); ctx.fill();
            circle(32, -30, 28, o.color || '#ff9f43');
            ctx.fillStyle = '#ffd166'; ctx.beginPath(); ctx.moveTo(56, -32); ctx.lineTo(80, -26); ctx.lineTo(56, -20); ctx.closePath(); ctx.fill();
            circle(40, -36, 6, '#2d3436'); circle(42, -38, 2, '#fff');
            ctx.save(); ctx.translate(-6, -6); ctx.rotate(-.4 + flap); ctx.fillStyle = o.wing || '#e17055'; ctx.beginPath(); ctx.ellipse(-10, 0, 34, 18, 0, 0, Math.PI * 2); ctx.fill(); ctx.restore();
            ctx.fillStyle = o.wing || '#e17055'; ctx.beginPath(); ctx.moveTo(-40, -4); ctx.lineTo(-76, -22); ctx.lineTo(-70, 10); ctx.closePath(); ctx.fill();
            ctx.strokeStyle = '#e17055'; ctx.lineWidth = 4; [-10, 10].forEach(lx => { ctx.beginPath(); ctx.moveTo(lx, 32); ctx.lineTo(lx, 50); ctx.stroke(); });
        });
    }
    function camel(x, y, s, t, o = {}) {
        const ctx = c(), col = o.color || '#d4a373', step = o.walk ? Math.sin(t * 6) * 14 : 0;
        ctx.save(); ctx.translate(x, y); ctx.scale(s * (o.dir || 1), s); (() => {
            ctx.save(); ctx.globalAlpha = .18; ctx.fillStyle = '#000'; ctx.beginPath(); ctx.ellipse(0, 4, 160, 18, 0, 0, Math.PI * 2); ctx.fill(); ctx.restore();
            ctx.strokeStyle = col; ctx.lineWidth = 26; ctx.lineCap = 'round';
            [[-90, step], [-55, -step], [60, -step], [95, step]].forEach(([lx, a]) => { ctx.save(); ctx.translate(lx, -170); ctx.rotate(rad(a)); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(0, 166); ctx.stroke(); ctx.restore(); });
            ctx.fillStyle = col; ctx.beginPath(); ctx.ellipse(0, -200, 150, 66, 0, 0, Math.PI * 2); ctx.fill();
            ctx.beginPath(); ctx.ellipse(-10, -262, 70, 56, 0, Math.PI, 0); ctx.fill();
            ctx.lineWidth = 40; ctx.beginPath(); ctx.moveTo(120, -220); ctx.quadraticCurveTo(200, -260, 190, -360); ctx.stroke();
            ctx.beginPath(); ctx.ellipse(214, -370, 50, 30, -.2, 0, Math.PI * 2); ctx.fill();
            circle(220, -384, 6, '#2d3436'); ctx.lineWidth = 10; ctx.beginPath(); ctx.moveTo(-150, -210); ctx.quadraticCurveTo(-180, -170, -170, -130); ctx.stroke();
            box(-60, -250, 100, 30, 10, '#c0392b'); box(-60, -226, 100, 10, 4, '#f1c40f');
        })(); ctx.restore();
    }

    return { CH, draw, emote, star8, cat, bird, camel, ITEMS };
})();
