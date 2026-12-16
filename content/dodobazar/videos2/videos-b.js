'use strict';
/*
 * Shorts 6–10 (9:16). Prices, titles and places are from real ads on dodobazar.com (December 2026);
 * video 10 is a short made-up story (it says so on screen) drawn with icons, no real ad in it.
 *   6 ১০০০ টাকার নিচে · 7 বাজেটে ল্যাপটপ · 8 নতুন বাসা, কম খরচে · 9 শীতের পোশাক · 10 একটা ফোনের গল্প
 */
(() => {
    const { C, LATIN, P, E, pop, box, circle, line, txt, width, at, pill } = DB;
    const { bn, taka, bgDark, fit, words, rise, photo, card, tick, particles, stamp, underline, endCard } = K;
    const A = (t, p, c, l, img) => ({ t, p, c, l, img });
    const EMOJI = "'Segoe UI Emoji','Segoe UI Symbol',sans-serif";

    // =====================================================================================
    // 6. ১০০০ টাকার নিচে কী কী পাওয়া যায় – eight real ads, counting down
    // =====================================================================================
    const P6 = { a: '#2b0414', b: '#7a0f36', glow1: 'rgba(255,214,0,.35)', glow2: 'rgba(255,90,160,.4)' };
    const PINK = '#ff3d7f';
    const U6 = [A('ওভারসাইজ ড্রপ শোল্ডার হুডি', 999, 'নতুন', 'সন্দ্বীপ, চট্টগ্রাম', 'image_6b18eb1b9537b.webp'),
        A('জামদানি শাড়ি', 950, 'নতুন', 'সোনারগাঁ, নারায়ণগঞ্জ', 'image_6b1df8940d7ba.webp'),
        A('FRB N-26 নেকব্যান্ড', 950, 'নতুন', 'ফার্মগেট, ঢাকা', 'image_6b1c87a625286.webp'),
        A('সুতি বাটিক থ্রি-পিস', 900, 'নতুন', 'মোহাম্মদপুর, ঢাকা', 'image_6b1dccd151f7e.webp'),
        A('৬ পোর্ট চার্জার (3.1A)', 890, 'নতুন', 'উত্তরা, ঢাকা', 'image_6b1265a9779ae.webp'),
        A('১৬ ইন ১ সবজি কাটার', 818, 'নতুন', 'ঢাকা', 'image_6b1c311ea6f2c.webp'),
        A('স্টাইলিশ কানের দুল', 499, 'নতুন', 'মিরপুর, ঢাকা', 'ntun-kalekshner-stailis-kaner-dul-dhaka-d4a993.webp'),
        A('শিশুদের ট্রাইসাইকেল', 399, 'নতুন', 'মাধবপুর, হবিগঞ্জ', 'image_6b0c17fb8b64d.webp')];
    function note(t, x, y, s) {
        const spin = Math.cos(t * 3.2), c = DB.c;
        at(x, y, s, -8, () => {
            c.save(); c.scale(Math.max(.06, Math.abs(spin)), 1);
            box(-300, -150, 600, 300, 24, spin > 0 ? '#2f9e6e' : '#24845a', { shadow: 40 });
            box(-276, -126, 552, 252, 16, null, { stroke: 'rgba(255,255,255,.5)', lw: 4 });
            circle(-150, 0, 90, 'rgba(255,255,255,.18)');
            txt('১০০০', 80, -20, 120, { color: '#fff', w: 800 }); txt('টাকা', 80, 80, 54, { color: '#fff', w: 700 });
            c.restore();
        });
    }
    const S6 = 2.6, STEP6 = 2;
    K.video(6, {
        name: '১০০০ টাকার নিচে', slug: 'under-1000-taka', duration: 24, music: 'electro', barColor: PINK,
        images: U6.map(a => a.img), wipe: K.wipes.circle(C.y, '#fff'),
        fx: [[.1, 'pop'], [.4, 'pop'], [.6, 'swish'], [1.2, 'coin'], ...U6.flatMap((_, i) => [[S6 + i * STEP6 + .02, 'swish'], [S6 + i * STEP6 + .55, 'coin']]),
            ...[0, 1, 2, 3, 4, 5, 6, 7].map(i => [18.6 + .3 + i * .1, 'pop']), [20.9, 'chime']],
        voice: [[.2, 'এক হাজার টাকার নিচে কী কী পাওয়া যায়?'], [2.8, 'হুডি, নয়শো নিরানব্বই টাকা।'], [4.8, 'জামদানি শাড়ি, নয়শো পঞ্চাশ।'], [6.8, 'নেকব্যান্ড, নয়শো পঞ্চাশ।'], [8.8, 'বাটিক থ্রি-পিস, নয়শো।'],
            [10.8, 'ছয় পোর্টের চার্জার, আটশো নব্বই।'], [12.8, 'সবজি কাটার, আটশো আঠারো।'], [14.8, 'কানের দুল, চারশো নিরানব্বই।'], [16.8, 'আর বাচ্চাদের ট্রাইসাইকেল, মাত্র তিনশো নিরানব্বই!'], [18.8, 'সব আসল বিজ্ঞাপন, সারা দেশ থেকে।']],
        scenes: [
            { start: 0, light: false, draw(t) {
                bgDark(t, P6); particles(t, 'spark', 30, 6);
                words(t, '১০০০ টাকার নিচে', 0, -560, 118, { at: .1, gap: .14, hi: [0], hb: C.y, hc: C.ink });
                rise(t, 'কী কী পাওয়া যায়?', 0, -410, 68, .5, { color: '#fff', w: 800 });
                const p = E.back(P(t, .6, .6));
                if (p > 0) note(t, 0, 200 + (1 - p) * 700, 1.05);
            } },
            { start: S6, light: false, draw(t) {
                bgDark(t, P6);
                const k = Math.min(7, Math.floor(t / STEP6)), lt = t - k * STEP6, ad = U6[k];
                const inP = E.back(P(lt, 0, .5)), out = k < 7 ? E.in(P(lt, STEP6 - .25, .25)) : 0;
                at(-300, -650, pop(lt, 0, .4), -6, () => { txt('#' + bn(8 - k), 0, 0, 120, { color: C.y, w: 900, stroke: '#2b0414', lw: 12 }); });
                at(220, -650, pop(lt, .15, .4), 0, () => pill('৳১০০০-এর নিচে', 0, 0, 34, { bg: 'rgba(255,255,255,.16)', color: '#fff', shadow: 0 }));
                at(out * -900, 80 + (1 - inP) * 1100, 1, (1 - inP) * 12 - out * 14, () => card(ad, 780, 1000, { photo: .64, ps: 88 }));
            } },
            { start: 18.6, light: false, draw(t) {
                bgDark(t, P6);
                words(t, 'সব আসল বিজ্ঞাপন', 0, -620, 90, { at: .05, hi: [1], hb: C.y, hc: C.ink });
                rise(t, 'সারা দেশ থেকে', 0, -490, 60, .3, { color: '#fff', w: 700 });
                U6.forEach((ad, i) => {
                    const col = i % 4, row = Math.floor(i / 4), p = pop(t, .3 + i * .1, .4);
                    at(-345 + col * 230, -170 + row * 300, p, (i % 2 ? 4 : -4), () => {
                        photo(ad.img, -100, -125, 200, 250, 22, { shadow: 20 });
                        at(0, 120, 1, 0, () => pill(taka(ad.p), 0, 0, 26, { bg: C.y, color: C.ink, w: 800, shadow: 8 }));
                    });
                });
            } },
            { start: 20.6, light: false, brand: false, bar: false, draw(t) {
                endCard(t, P6, 'সুলভ মূল্যে কিনুন, সহজে বেচুন', { line2: 'হাজারো জিনিস, সারা দেশ থেকে' });
            } },
        ],
    });

    // =====================================================================================
    // 7. বাজেটে ল্যাপটপ – real prices as a bar chart, then three checks
    // =====================================================================================
    const P7 = { a: '#0d0221', b: '#261447', glow1: 'rgba(255,42,109,.42)', glow2: 'rgba(5,217,232,.35)' };
    const CYAN = '#05d9e8', MAG = '#ff2a6d';
    const L7 = [[A('ASUS X450CC', 15000, 'ব্যবহৃত', 'পল্লবী, ঢাকা', 'image_6b165b2562370.webp'), 'ASUS X450CC'],
        [A('HP 10th Gen ল্যাপটপ', 25000, 'ব্যবহৃত', 'আগারগাঁও, ঢাকা', 'image_6b1e5e1b8de42.webp'), 'HP 10th Gen'],
        [A('Dell Latitude 7400 (Core i5)', 27000, 'ব্যবহৃত', 'যাত্রাবাড়ী, ঢাকা', 'image_6b1c285bdc4e2.webp'), 'Dell Latitude 7400'],
        [A('Core i7 11th Gen, 8GB, 256GB SSD', 36500, 'ব্যবহৃত', 'রায়পুরা, নরসিংদী', 'image_6b1758a126c5e.webp'), 'Core i7 11th Gen'],
        [A('HP 250 G10 (Core i3 13th Gen)', 42000, 'ব্যবহৃত', 'বাড্ডা, ঢাকা', 'image_6b16fc44f272f.webp'), 'HP 250 G10']];
    const CHECK7 = [['🔋', 'ব্যাটারি কতক্ষণ চলে', 'চার্জ দিয়ে কিছুক্ষণ চালিয়ে দেখুন'], ['⌨️', 'কিবোর্ড ও টাচপ্যাড', 'সব বাটন একবার করে চেপে দেখুন'], ['🔌', 'চার্জার ও পোর্ট', 'USB, চার্জিং পোর্ট আর ওয়াইফাই']];
    function neonFloor(t) {
        const c = DB.c; c.save(); c.globalAlpha = .5;
        for (let i = -8; i <= 8; i++) line(i * 40, 420, i * 260, 960, MAG, 3);
        for (let k = 0; k < 8; k++) { const u = ((k / 8) + t * .25) % 1, y = 420 + u * u * 540; line(-540, y, 540, y, MAG, 2 + u * 3); }
        c.restore();
    }
    const S7 = 3;
    K.video(7, {
        name: 'বাজেটে ল্যাপটপ', slug: 'laptop-budget', duration: 25, music: 'synthwave', barColor: CYAN,
        images: L7.map(x => x[0].img), wipe: K.wipes.bars([MAG, CYAN, '#0d0221']),
        fx: [[.1, 'pop'], [.4, 'pop'], [.9, 'swish'], [1.6, 'chime'], ...L7.flatMap((_, i) => [[S7 + .3 + i * 2.2, 'swish'], [S7 + .8 + i * 2.2, 'tick'], [S7 + 1.0 + i * 2.2, 'coin']]),
            [S7 + 10.4, 'stamp'], ...[0, 1, 2].flatMap(i => [[14.5 + .2 + i * 2.1, 'swish'], [14.5 + 1.1 + i * 2.1, 'right']]), [21.2, 'chime']],
        voice: [[.2, 'ল্যাপটপ কিনবেন, বাজেট কম? দেখুন আসল দাম।'], [3.3, 'আসুস, পনেরো হাজার।'], [5.5, 'এইচপি টেন্থ জেন, পঁচিশ হাজার।'], [7.7, 'ডেল ল্যাটিচুড, সাতাশ হাজার।'], [9.9, 'কোর আই সেভেন, সাড়ে ছত্রিশ হাজার।'],
            [12.1, 'এইচপি টু ফিফটি, বিয়াল্লিশ হাজার।'], [14.7, 'কেনার আগে ব্যাটারি, কিবোর্ড আর চার্জার দেখে নিন।'], [21.2, 'ল্যাপটপ কিনুন বা বেচুন, ডুডুবাজারে।']],
        scenes: [
            { start: 0, light: false, draw(t) {
                bgDark(t, P7); neonFloor(t);
                words(t, 'ল্যাপটপ কিনবেন?', 0, -560, 120, { at: .1, gap: .2, hi: [0], hb: MAG, hc: '#fff' });
                rise(t, 'বাজেট কম? দেখুন আসল দাম', 0, -410, 58, .5, { color: CYAN, w: 800 });
                const p = E.back(P(t, .8, .7));
                at(0, 120 + Math.sin(t * 2) * 10, p * 3.1, 0, () => DB.icons.laptop());
                at(0, 420, pop(t, 1.6, .45), 0, () => pill('৳১৫,০০০ থেকে শুরু', 0, 0, 52, { bg: C.y, color: C.ink, w: 800 }));
            } },
            { start: S7, light: false, draw(t) {
                bgDark(t, P7);
                const k = Math.max(0, Math.min(4, Math.floor((t - .3) / 2.2))), lt = t - .3 - k * 2.2, ad = L7[k][0];
                const inP = E.out(P(lt, 0, .45)), out = k < 4 ? E.in(P(lt, 1.95, .25)) : 0;
                if (t > .3) at((1 - inP) * 900 - out * 900, -330, 1, 0, () => card(ad, 820, 640, { photo: .6, ts: 42, ps: 60 }));
                // the bar chart of all five
                L7.forEach(([a, short], i) => {
                    const y = 120 + i * 104, shown = t > .3 + i * 2.2, grow = E.out(P(t, .6 + i * 2.2, .6)), cur = i === k && t > .3;
                    if (!shown) { box(-460, y - 34, 920, 68, 34, 'rgba(255,255,255,.05)'); return; }
                    box(-460, y - 34, 920, 68, 34, cur ? 'rgba(255,255,255,.16)' : 'rgba(255,255,255,.07)');
                    const w = 560 * a.p / 42000 * grow;
                    box(-150, y - 22, Math.max(44, w), 44, 22, cur ? CYAN : (a.p < 30000 ? '#7a6cff' : 'rgba(255,255,255,.35)'));
                    txt(short, -440, y + 2, 30, { color: '#fff', w: 700, align: 'left', f: LATIN });
                    txt(taka(Math.round(a.p * grow / 500) * 500), -150 + Math.max(44, w) + 14, y + 2, 32, { color: cur ? C.y : '#fff', w: 800, align: 'left' });
                });
                if (t > 10.4) stamp(t, 10.4, 0, 680, 1, -3, () => pill('৩০ হাজারের নিচে ৩টা', 0, 0, 50, { bg: C.y, color: C.ink, w: 800 }));
            } },
            { start: 14.5, light: false, draw(t) {
                bgDark(t, P7); neonFloor(t);
                words(t, 'কেনার আগে ৩টা চেক', 0, -640, 86, { at: .05, hi: [2], hb: CYAN, hc: C.ink });
                const k = Math.max(0, Math.min(2, Math.floor((t - .2) / 2.1))), lt = t - .2 - k * 2.1, [ic, a, b] = CHECK7[k];
                const inP = E.back(P(lt, 0, .5)), out = k < 2 ? E.in(P(lt, 1.85, .25)) : 0;
                at(0, -130, inP * (1 - out), 0, () => {
                    box(-420, -300, 840, 600, 44, 'rgba(255,255,255,.08)', { stroke: CYAN, lw: 6 });
                    circle(0, -130, 110, 'rgba(5,217,232,.18)');
                    txt(ic, 0, -122, 120, { f: EMOJI, color: '#fff' });
                    fit(a, 0, 60, 64, { color: '#fff', w: 800 }, 760);
                    fit(b, 0, 150, 40, { color: 'rgba(255,255,255,.8)', w: 600 }, 760);
                    tick(300, -220, 1.4, P(lt, 1.1, .4), C.y, 14);
                });
                CHECK7.forEach((_, i) => circle((i - 1) * 60, 300, 14, i <= k ? CYAN : 'rgba(255,255,255,.25)'));
            } },
            { start: 21, light: false, brand: false, bar: false, draw(t) {
                endCard(t, P7, 'ল্যাপটপ কিনুন বা বেচুন', { line2: 'নতুন ও পুরাতন, এক জায়গায়' });
            } },
        ],
    });

    // =====================================================================================
    // 8. নতুন বাসা, কম খরচে – the room fills up, the total adds up
    // =====================================================================================
    const P8 = { a: '#1f1006', b: '#5c3412', glow1: 'rgba(255,170,60,.42)', glow2: 'rgba(255,230,180,.22)' };
    const AMBER = '#ffb347';
    const F8 = [A('টেবিল ও চেয়ার', 1400, 'ব্যবহৃত', 'আগারগাঁও, ঢাকা', 'image_6b0b76bfe9f03.webp'),
        A('অটবি টেবিল', 1600, 'ব্যবহৃত', 'কোতোয়ালী, চট্টগ্রাম', 'image_6b0b018d3149e.webp'),
        A('সেগুন কাঠের ডাইনিং টেবিল (৪ চেয়ার)', 9000, 'ব্যবহৃত', 'ডেমরা, ঢাকা', 'image_6b18b0d0c9d4b.webp'),
        A('৮ স্টেজ RO ওয়াটার পিউরিফায়ার', 14500, 'নতুন', 'খিলগাঁও, ঢাকা', 'image_6b0f26ca3a2b1.webp'),
        A('সেগুন কাঠের সোফা ও টেবিল', 35000, 'ব্যবহৃত', 'কেরাণীগঞ্জ, ঢাকা', 'image_6b1d8f2f36bf8.webp')];
    const SLOT8 = [[-235, -350], [235, -350], [-235, 80], [235, 80], [0, 500]];
    function room(t, p) {
        const c = DB.c; c.save(); c.globalAlpha = .55;
        const d = q => Math.max(0, Math.min(1, q));
        line(-480, 330, -480 + 960 * d(p * 1.5), 330, '#fff', 6);                                      // floor
        const w = d(p * 1.5 - .3);
        if (w > 0) { box(-330, -330, 300 * w, 260, 10, null, { stroke: '#fff', lw: 6 }); if (w >= 1) { line(-180, -330, -180, -70, '#fff', 4); line(-330, -200, -30, -200, '#fff', 4); } }
        const l = d(p * 1.5 - .6);
        if (l > 0) { line(260, -480, 260, -480 + 140 * l, '#fff', 4); if (l >= 1) { c.beginPath(); c.moveTo(200, -340); c.lineTo(320, -340); c.lineTo(290, -400); c.lineTo(230, -400); c.closePath(); c.fillStyle = AMBER; c.fill(); } }
        c.restore();
    }
    const S8 = 3, TOTAL8 = F8.reduce((s, a) => s + a.p, 0);
    K.video(8, {
        name: 'নতুন বাসা, কম খরচে', slug: 'furnish-for-less', duration: 25, music: 'folk', barColor: AMBER,
        images: F8.map(a => a.img), wipe: K.wipes.zoom('#fff3e0'),
        fx: [[.1, 'pop'], [.4, 'pop'], [.8, 'door'], ...F8.flatMap((_, i) => [[S8 + .3 + i * 1.9, 'swish'], [S8 + .75 + i * 1.9, 'coin']]), ...[0, 1, 2, 3, 4, 5].map(i => [S8 + 9.9 + i * .1, 'tick']), [S8 + 10.6, 'stamp'],
            ...[0, 1, 2].map(i => [16 + .5 + i * .9, 'pop']), [16 + 3.4, 'ring'], [21.2, 'chime']],
        voice: [[.2, 'নতুন বাসা, ফাঁকা ঘর? কম খরচে সাজিয়ে ফেলুন।'], [3.3, 'টেবিল আর চেয়ার, চৌদ্দশো টাকা।'], [5.2, 'অটবি টেবিল, ষোলোশো।'], [7.1, 'সেগুন কাঠের ডাইনিং টেবিল, নয় হাজার।'],
            [9.0, 'নতুন পানির ফিল্টার, সাড়ে চৌদ্দ হাজার।'], [10.9, 'আর সেগুন কাঠের সোফা, পঁয়ত্রিশ হাজার।'], [13.6, 'সব মিলিয়ে একষট্টি হাজার পাঁচশো টাকা।'], [16.3, 'আর পুরনো ফার্নিচার? বেচে দিন, বিজ্ঞাপন ফ্রি।']],
        scenes: [
            { start: 0, light: false, draw(t) {
                bgDark(t, P8); room(t, P(t, .3, 1.6));
                words(t, 'নতুন বাসা, ফাঁকা ঘর?', 0, -620, 104, { at: .1, gap: .14, hi: [2, 3], hb: AMBER, hc: C.ink });
                rise(t, 'কম খরচে সাজিয়ে ফেলুন', 0, 480, 64, 1.2, { color: '#fff', w: 800 });
            } },
            { start: S8, light: false, draw(t) {
                bgDark(t, P8);
                let sum = 0; F8.forEach((a, i) => { sum += a.p * E.out(P(t, .75 + i * 1.9, .6)); });
                at(0, -650, 1, 0, () => pill('মোট: ' + taka(Math.round(sum / 10) * 10), 0, 0, 52, { bg: '#fff', color: C.ink, w: 800 }));
                F8.forEach((ad, i) => {
                    const st = .3 + i * 1.9, p = E.back(P(t, st, .55)); if (p <= 0) return;
                    const [x, y] = SLOT8[i], w = i === 4 ? 600 : 440, h = 380;
                    at(x * p + (1 - p) * (i % 2 ? 700 : -700), y, .5 + .5 * p, (1 - p) * (i % 2 ? 20 : -20), () => {
                        box(-w / 2, -h / 2, w, h, 28, '#fff', { shadow: 36 });
                        photo(ad.img, -w / 2 + 12, -h / 2 + 12, w - 24, h * .62, 20, { shadow: 0 });
                        fit(ad.t, 0, h / 2 - 104, 30, { color: C.ink, w: 700 }, w - 30);
                        txt(taka(ad.p), 0, h / 2 - 48, 46, { color: '#b45309', w: 800 });
                        if (ad.c === 'নতুন') at(-w / 2 + 70, -h / 2 + 46, 1, 0, () => K.cond('নতুন', 0, 0, 26));
                    });
                });
                stamp(t, 10.6, 0, 180, 1, -6, () => { box(-400, -95, 800, 190, 40, AMBER, { shadow: 40 }); txt('সব মিলিয়ে ' + taka(TOTAL8), 0, 6, 64, { color: C.ink, w: 800 }); });
            } },
            { start: 16, light: false, draw(t) {
                bgDark(t, P8);
                words(t, 'পুরনোটা বেচে দিন', 0, -560, 104, { at: .05, hi: [0], hb: AMBER, hc: C.ink });
                [['📷', 'ছবি তুলুন'], ['✍️', 'দাম লিখুন'], ['📞', 'ক্রেতা কল করবেন']].forEach(([ic, s], i) => {
                    const y = -280 + i * 300, p = pop(t, .5 + i * .9, .45);
                    at(0, y, p, 0, () => {
                        box(-400, -110, 800, 220, 110, 'rgba(255,255,255,.12)');
                        circle(-290, 0, 90, '#fff'); txt(ic, -290, 8, 90, { f: EMOJI });
                        fit(s, 60, 4, 60, { color: '#fff', w: 800 }, 560);
                    });
                    if (i < 2) { const q = E.out(P(t, 1.0 + i * .9, .3)); if (q > 0) line(-290, y + 115, -290, y + 115 + 70 * q, AMBER, 8); }
                });
                at(0, 640, pop(t, 3.2, .45), -3, () => pill('বিজ্ঞাপন একদম ফ্রি', 0, 0, 52, { bg: C.y, color: C.ink, w: 800 }));
            } },
            { start: 21, light: false, brand: false, bar: false, draw(t) {
                endCard(t, P8, 'ফার্নিচার কিনুন বা বেচুন', { line2: 'ঘরের সব জিনিস, এক জায়গায়' });
            } },
        ],
    });

    // =====================================================================================
    // 9. শীতের পোশাক – swipe through real winter ads
    // =====================================================================================
    const P9 = { a: '#071a33', b: '#1b4f8a', glow1: 'rgba(160,220,255,.35)', glow2: 'rgba(255,255,255,.18)' };
    const ICE = '#9fdcff';
    const W9 = [['ছেলেদের', A('প্রিমিয়াম কোয়ালিটি জ্যাকেট', 1699, 'নতুন', 'সাভার, ঢাকা', 'image_6b19481656037.webp')],
        ['ছেলেদের', A('হুডি ও প্যান্ট সেট', 1200, 'নতুন', 'রাঙ্গুনিয়া, চট্টগ্রাম', 'image_6b1a64b17cbea.webp')],
        ['ছেলেদের', A('অলিভ উইন্টার জ্যাকেট', 1110, 'নতুন', 'ঢাকা', 'image_6b1c2fd4c3f49.webp')],
        ['ছেলেদের', A('স্টাইলিশ উইন্টার হুডি', 600, 'নতুন', 'উল্লাপাড়া, সিরাজগঞ্জ', 'image_6b1a9d171b2d9.webp')],
        ['মেয়েদের', A('স্টাইলিশ লেডিস ওভারকোট', 999, 'নতুন', 'শিবগঞ্জ, চাঁপাইনবাবগঞ্জ', 'image_6b1ac3d352054.webp')],
        ['মেয়েদের', A('লেডিস কার্ডিগান সোয়েটার', 849, 'নতুন', 'সীতাকুন্ড, চট্টগ্রাম', 'image_6b16f22b2ea90.webp')],
        ['মেয়েদের', A('পশমিনা শাল', 750, 'নতুন', 'কালিয়াকৈর, গাজীপুর', 'image_6b1f793aedc98.webp')]];
    const S9 = 3, STEP9 = 2;
    K.video(9, {
        name: 'শীতের পোশাক', slug: 'winter-clothes', duration: 24, music: 'winter', barColor: ICE,
        images: W9.map(x => x[1].img), wipe: K.wipes.circle('#ffffff', ICE),
        fx: [[.1, 'pop'], [.4, 'pop'], [1.2, 'stamp'], [1.8, 'swish'], [2.0, 'swish'], [2.2, 'swish'], ...W9.flatMap((_, i) => [[S9 + i * STEP9 + .05, 'swish'], [S9 + i * STEP9 + .6, 'ding']]),
            ...[0, 1, 2, 3, 4, 5, 6].map(i => [17 + .4 + i * .12, 'pop']), [20.7, 'chime']],
        voice: [[.2, 'শীত পড়েছে জাঁকিয়ে! গরম কাপড় ছয়শো টাকা থেকে।'], [3.2, 'ছেলেদের জ্যাকেট, ষোলোশো নিরানব্বই।'], [5.2, 'হুডি আর প্যান্টের সেট, বারোশো।'], [7.2, 'অলিভ জ্যাকেট, এগারোশো দশ।'],
            [9.2, 'হুডি, মাত্র ছয়শো।'], [11.2, 'মেয়েদের ওভারকোট, নয়শো নিরানব্বই।'], [13.2, 'কার্ডিগান, আটশো উনপঞ্চাশ।'], [15.2, 'পশমিনা শাল, সাড়ে সাতশো।'], [17.2, 'সারা দেশের বিক্রেতা, এক জায়গায়।']],
        scenes: [
            { start: 0, light: false, draw(t) {
                bgDark(t, P9); particles(t, 'snow', 70, 4);
                const shiver = t < 1.4 ? Math.sin(t * 60) * 5 : 0;
                at(shiver, 0, 1, 0, () => words(t, 'শীত পড়েছে জাঁকিয়ে!', 0, -560, 108, { at: .1, gap: .14, hi: [2], hb: ICE, hc: C.ink }));
                stamp(t, 1.2, 0, -400, 1, -4, () => pill('গরম কাপড় ৳৬০০ থেকে', 0, 0, 58, { bg: C.y, color: C.ink, w: 800 }));
                [[0, -12, -260], [4, 0, 0], [6, 12, 260]].forEach(([k, rot, x], i) => {
                    const p = E.back(P(t, 1.8 + i * .2, .5));
                    if (p > 0) at(x, 230 + (1 - p) * 800, 1, rot * p, () => photo(W9[k][1].img, -170, -240, 340, 480, 30, { shadow: 40 }));
                });
            } },
            { start: S9, light: false, draw(t) {
                bgDark(t, P9); particles(t, 'snow', 50, 8);
                const k = Math.min(6, Math.floor(t / STEP9)), lt = t - k * STEP9, [group, ad] = W9[k];
                at(0, -660, 1, 0, () => pill(group + ' শীতের পোশাক', 0, 0, 46, { bg: group === 'ছেলেদের' ? ICE : '#ffc2e0', color: C.ink, w: 800 }));
                if (k < 6) { const nx = W9[k + 1][1]; at(0, 90, .9, 0, () => card(nx, 720, 980, { photo: .64, ps: 80 }), .5); }
                const fly = k < 6 ? E.in(P(lt, STEP9 - .35, .35)) : 0, inP = E.out(P(lt, 0, .3));
                at(-fly * 1000, 90 - fly * 120, .9 + .1 * inP, -fly * 24, () => card(ad, 720, 980, { photo: .64, ps: 80 }));
            } },
            { start: 17, light: false, draw(t) {
                bgDark(t, P9); particles(t, 'snow', 60, 12);
                words(t, 'সারা দেশের বিক্রেতা', 0, -560, 96, { at: .05, hi: [1], hb: ICE, hc: C.ink });
                rise(t, 'আপনার কাছের দোকানও আছে', 0, -430, 52, .4, { color: '#fff', w: 700 });
                ['সাভার', 'রাঙ্গুনিয়া', 'উল্লাপাড়া', 'শিবগঞ্জ', 'সীতাকুন্ড', 'কালিয়াকৈর', 'ঢাকা'].forEach((s, i) => {
                    const col = i % 2, row = Math.floor(i / 2), x = i === 6 ? 0 : (col ? 220 : -220), y = -230 + row * 160;
                    at(x, y, pop(t, .4 + i * .12, .4), 0, () => { pill('📍 ' + s, 0, 0, 46, { bg: '#fff', color: C.ink, w: 800 }); });
                });
            } },
            { start: 20.5, light: false, brand: false, bar: false, draw(t) {
                endCard(t, P9, 'শীতের পোশাক কিনুন সুলভ মূল্যে', { line2: 'নিজের পুরনোগুলো বেচেও দিতে পারেন' });
            } },
        ],
    });

    // =====================================================================================
    // 10. একটা ফোনের গল্প – a made-up story: an old phone finds a new owner
    // =====================================================================================
    const P10 = { a: '#05261f', b: '#0f5a49', glow1: 'rgba(253,176,1,.3)', glow2: 'rgba(120,255,220,.25)' };
    function avatar(x, y, s, letter, color, name) {
        at(x, y, s, 0, () => {
            circle(0, 0, 100, color, { shadow: 30 }); circle(0, -22, 34, 'rgba(255,255,255,.9)');
            const c = DB.c; c.beginPath(); c.arc(0, 62, 58, Math.PI, 0); c.fillStyle = 'rgba(255,255,255,.9)'; c.fill();
            txt(letter, 0, -20, 34, { color, w: 800 });
            if (name) txt(name, 0, 150, 44, { color: '#fff', w: 800 });
        });
    }
    function finger(x, y, press) {
        const c = DB.c;
        if (press > 0 && press < 1) { c.globalAlpha = 1 - press; circle(x, y, 16 + press * 40, null, { stroke: C.y, lw: 5 }); c.globalAlpha = 1; }
        circle(x, y, 17, 'rgba(31,45,51,.55)', { stroke: '#fff', lw: 4 });
    }
    function caption(t, s, st = .1) {
        const p = E.out(P(t, st, .4));
        at(0, -640 + (1 - p) * 30, 1, 0, () => { const w = Math.min(960, DB.width(s, 54, 800) + 80); box(-w / 2, -55, w, 110, 26, 'rgba(0,0,0,.35)'); fit(s, 0, 4, 54, { color: '#fff', w: 800 }, 900); }, p);
    }
    const SEG = s => (typeof Intl !== 'undefined' && Intl.Segmenter) ? [...new Intl.Segmenter('bn', { granularity: 'grapheme' }).segment(s)].map(x => x.segment) : [...s];
    K.video(10, {
        name: 'একটা ফোনের গল্প', slug: 'story-of-a-phone', duration: 28, music: 'desi', barColor: C.y,
        images: [], wipe: K.wipes.circle(C.y, '#fff'),
        fx: [[.1, 'pop'], [.9, 'door'], [1.5, 'pop'], [4.1, 'swish'], [5.0, 'shutter'], ...[0, 1, 2, 3, 4, 5, 6, 7].map(i => [5.6 + i * .09, 'key']), [7.0, 'pop'], [7.5, 'chime'],
            [9.1, 'swish'], ...[0, 1, 2, 3, 4, 5].map(i => [10.0 + i * .1, 'key']), [10.9, 'pop'], [11.2, 'pop'], [11.5, 'pop'], [12.3, 'pop'],
            [14.1, 'swish'], [14.6, 'ring'], [16.0, 'right'], [16.7, 'right'], [17.2, 'coin'], [17.5, 'coin'], [19.1, 'swish'], [19.6, 'pop'], [20.6, 'pop'], [23.8, 'chime']],
        voice: [[.2, 'রাহাতের পুরনো ফোনটা মাসের পর মাস ড্রয়ারে পড়ে ছিল।'], [4.2, 'একদিন ছবি তুলে ডুডুবাজারে বিজ্ঞাপন দিলেন, একদম ফ্রি।'], [9.2, 'ওদিকে সুমি খুঁজছিলেন কম দামে একটা আইফোন।'],
            [14.2, 'কল দিলেন, দেখা করলেন, চালিয়ে দেখে কিনলেন।'], [19.2, 'একজনের পুরাতন, আরেকজনের নতুন।'], [23.8, 'আপনার গল্পও শুরু হোক ডুডুবাজারে।']],
        scenes: [
            { start: 0, light: false, draw(t) {
                bgDark(t, P10); particles(t, 'spark', 24, 10);
                at(0, -760, pop(t, .05, .4), 0, () => pill('একটা ফোনের গল্প', 0, 0, 36, { bg: C.y, color: C.ink, w: 800 }));
                words(t, 'রাহাতের পুরনো ফোন', 0, -560, 100, { at: .2, gap: .14, hi: [1], hb: C.y, hc: C.ink });
                rise(t, 'মাসের পর মাস ড্রয়ারে পড়ে ছিল', 0, -420, 54, .7, { color: '#fff', w: 700 });
                // the drawer opens and the phone comes up
                const open = E.out(P(t, .9, .6));
                box(-380, 0, 760, 420, 30, '#7a4a22', { shadow: 40 });
                box(-340, 40 + open * 120, 680, 300, 20, '#94592a');
                circle(0, 190 + open * 120, 18, '#e8c39a');
                const up = E.back(P(t, 1.5, .6));
                at(0, 40 - up * 200, .2 + up * 1.1, -10 + up * 10, () => DB.icons.mobile());
                at(0, 640, 1, 0, () => txt('(কাল্পনিক গল্প)', 0, 0, 30, { color: 'rgba(255,255,255,.6)', w: 600 }), P(t, 1.2, .4));
            } },
            { start: 4, light: false, draw(t) {
                bgDark(t, P10);
                caption(t, 'ছবি তুলে বিজ্ঞাপন দিলেন');
                const title = SEG('iPhone XS, 64GB'), typed = Math.round(title.length * P(t, 1.6, .8)), posted = P(t, 3.0, .5);
                at(0, 120, E.out(P(t, .1, .5)) * 1.45, 0, () => DB.phone(0, 0, 1, 0, (sw, sh) => {
                    DB.appBar(sw, 'বিজ্ঞাপন দিন');
                    box(16, 100, sw - 32, 150, 14, '#e6f6f1', { stroke: C.g, lw: 3 });
                    at(sw / 2, 175, E.back(P(t, 1.0, .4)) * .55, 0, () => DB.icons.mobile());
                    txt('শিরোনাম', 20, 278, 18, { align: 'left', color: C.mute });
                    box(16, 292, sw - 32, 48, 10, '#fff', { stroke: typed ? C.g : '#c9d6d2', lw: 2 });
                    txt(title.slice(0, typed).join(''), 28, 317, 18, { align: 'left', w: 600, f: "'Segoe UI','Nirmala UI',sans-serif" });
                    txt('দাম', 20, 368, 18, { align: 'left', color: C.mute });
                    box(16, 382, sw - 32, 48, 10, '#fff', { stroke: t > 2.5 ? C.g : '#c9d6d2', lw: 2 });
                    if (t > 2.5) txt('৳১৬,৫০০', 28, 407, 20, { align: 'left', color: C.ink });
                    box(16, 450, sw - 32, 44, 22, C.y); txt('পোস্ট করুন', sw / 2, 473, 20, { color: C.ink });
                    if (t > 2.7 && t < 3.1) finger(sw / 2, 472, P(t, 2.8, .3));
                    if (posted > 0) {
                        const c = DB.c; c.globalAlpha = Math.min(1, posted * 1.5); c.fillStyle = 'rgba(255,255,255,.96)'; c.fillRect(0, 0, sw, sh); c.globalAlpha = 1;
                        at(sw / 2, sh * .42, E.back(posted), 0, () => { circle(0, 0, 64, C.g); tick(0, 4, 1.5, P(t, 3.2, .4)); });
                        txt('পোস্ট হয়েছে!', sw / 2, sh * .42 + 112, 30, { color: C.gd, alpha: P(t, 3.3, .3) });
                    }
                }));
                DB.burst(330, -420, 100, pop(t, 3.5, .5), -10, 'ফ্রি', '১০০%');
            } },
            { start: 9, light: false, draw(t) {
                bgDark(t, P10);
                caption(t, 'ওদিকে সুমি খুঁজছিলেন কম দামে আইফোন');
                const q = SEG('iPhone'), typed = Math.round(q.length * P(t, 1.0, .6));
                const ROWS = [['iPhone XS, 64GB', '৳১৬,৫০০'], ['iPhone 11, 128GB', '৳২২,০০০'], ['iPhone 12', '৳২৭,৫০০']];
                at(0, 120, E.out(P(t, .1, .5)) * 1.45, 0, () => DB.phone(0, 0, 1, 0, (sw) => {
                    DB.appBar(sw);
                    box(14, 100, sw - 28, 50, 25, '#f2f5f4', { stroke: C.g, lw: 2 });
                    txt('🔍', 36, 126, 20, { f: EMOJI }); txt(q.slice(0, typed).join(''), 58, 126, 19, { align: 'left', w: 600, f: "'Segoe UI',sans-serif" });
                    ROWS.forEach(([a, b], i) => {
                        const p = E.out(P(t, 1.9 + i * .3, .35)), y = 170 + i * 112, hl = i === 0 && t > 3.3;
                        at(0, (1 - p) * 30, 1, 0, () => {
                            box(12, y, sw - 24, 100, 14, hl ? '#e6f6f1' : '#fff', { shadow: 8, stroke: hl ? C.g : '#e3ece9', lw: 2 });
                            box(22, y + 10, 80, 80, 10, '#eef7f4'); at(62, y + 50, .3, 0, () => DB.icons.mobile());
                            txt(a, 114, y + 34, 16, { align: 'left', w: 700, f: "'Segoe UI','Nirmala UI',sans-serif" });
                            txt(b, 114, y + 66, 19, { align: 'left', color: C.gd });
                        }, p);
                    });
                    if (t > 3.0 && t < 3.6) finger(sw / 2, 220, P(t, 3.2, .3));
                }));
            } },
            { start: 14, light: false, draw(t) {
                bgDark(t, P10);
                caption(t, 'কল দিলেন, দেখা করলেন');
                const meet = E.io(P(t, .9, 1.0));
                avatar(-300 + meet * 80, -250, 1, 'র', '#2b7de9', 'রাহাত');
                avatar(300 - meet * 80, -250, 1, 'স', '#e5534b', 'সুমি');
                if (t > .5 && t < 1.6) { const r = Math.sin(t * 50) * 6; at(0, -260, 1, r, () => txt('📞', 0, 0, 90, { f: EMOJI })); }
                [['ফোনটা চালিয়ে দেখলেন', 2.0], ['সব ঠিক, তারপর টাকা দিলেন', 2.7]].forEach(([s, st], i) => {
                    const p = pop(t, st, .45);
                    at(0, 120 + i * 170, p, 0, () => { box(-420, -66, 840, 132, 66, '#fff', { shadow: 24 }); circle(-340, 0, 44, C.g); tick(-340, 0, 1.1, P(t, st + .3, .35), '#fff', 11); fit(s, 40, 4, 48, { color: C.ink, w: 800 }, 640); });
                });
                const sw = E.io(P(t, 3.1, .8));
                if (t > 3.0) at(-220 + sw * 440, 520, .8 * E.out(P(t, 3.0, .25)), 0, () => DB.icons.mobile());
                [0, 1].forEach(i => { const p = E.io(P(t, 3.2 + i * .3, .8)); if (p > 0 && p < 1) at(220 - p * 440, 520 - Math.sin(p * Math.PI) * 120, 1, 0, () => { circle(0, 0, 34, C.y); txt('৳', 0, 4, 40, { color: C.ink, w: 800 }); }); });
            } },
            { start: 19, light: false, draw(t) {
                bgDark(t, P10); particles(t, 'spark', 30, 19);
                words(t, 'একজনের পুরাতন,', 0, -220, 108, { at: .4, gap: .2, hi: [1], hb: C.y, hc: C.ink });
                words(t, 'আরেকজনের নতুন', 0, -60, 108, { at: 1.4, gap: .2, hi: [1], hb: '#fff', hc: C.gd });
                underline(0, 40, 600, P(t, 2.2, .6), C.y, 12);
                at(0, 330, pop(t, 2.6, .5) * (1 + Math.sin(t * 5) * .04), 0, () => txt('❤️', 0, 0, 150, { f: EMOJI }));
            } },
            { start: 23.5, light: false, brand: false, bar: false, draw(t) {
                endCard(t, P10, 'আপনার গল্পও শুরু হোক', { line2: 'পুরনো জিনিস বেচুন, পছন্দেরটা কিনুন' });
            } },
        ],
    });
})();
