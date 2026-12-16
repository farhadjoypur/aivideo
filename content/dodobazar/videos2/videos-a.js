'use strict';
/*
 * Shorts 1–5 (9:16). Every price, title and place is from a real ad on dodobazar.com (December 2026).
 *   1 দাম আন্দাজ করুন (মোবাইল কুইজ) · 2 পুরনো বাইক কেনার আগে · 3 কত টাকায় কোন গাড়ি · 4 ফ্ল্যাট কেনার আগে ৫টা কাগজ · 5 নতুন না পুরাতন?
 */
(() => {
    const { C, LATIN, P, E, pop, box, circle, line, txt, width, at, pill } = DB;
    const { bn, taka, big, bgDark, fit, words, rise, photo, card, tick, cross, timer, particles, stamp, endCard } = K;
    const A = (t, p, c, l, img) => ({ t, p, c, l, img });

    // =====================================================================================
    // 1. দাম আন্দাজ করুন – three real phone ads, three seconds each
    // =====================================================================================
    const P1 = { a: '#1a0b3b', b: '#3b1a7a', glow1: 'rgba(255,80,170,.42)', glow2: 'rgba(60,190,255,.38)' };
    const M1 = [A('iPhone 12', 27500, 'ব্যবহৃত', 'ধানমন্ডি, ঢাকা', 'image_6b1d1cf53854d.webp'),
        A('Vivo S19 Pro 5G', 36000, 'ব্যবহৃত', 'মিরপুর, ঢাকা', 'image_6b1cc2600cc23.webp'),
        A('iPhone 16 Plus 128GB', 80000, 'ব্যবহৃত', 'উপশহর, সিলেট', 'image_6b1d7059bcd99.webp')];
    const LET = ['ক', 'খ', 'গ'];
    function option(t, i, y, label, st, reveal, right) {
        const p = pop(t, st + i * .12, .4); if (p <= 0) return;
        const r = t >= reveal, rp = E.out(P(t, reveal, .35)), win = r && right;
        at(0, y, p * (win ? 1 + .07 * Math.sin(Math.min(1, rp) * Math.PI) : 1), 0, () => {
            const w = 700, h = 104;
            box(-w / 2, -h / 2, w, h, h / 2, win ? C.g : '#fff', { shadow: 20 });
            circle(-w / 2 + 58, 0, 36, win ? '#fff' : '#efe9ff');
            txt(LET[i], -w / 2 + 58, 3, 38, { color: win ? C.g : '#3b1a7a', w: 800 });
            txt(label, 10, 4, 54, { color: win ? '#fff' : C.ink, w: 800 });
            if (win) tick(w / 2 - 66, 0, 1.1, P(t, reveal + .1, .4), '#fff', 12);
            if (r && !right) cross(w / 2 - 66, 0, .9, P(t, reveal + .1, .3), C.red, 11);
        }, r && !right ? 1 - .55 * rp : 1);
    }
    const REVEAL = 4.3;
    function round(n, ad, opts, right) {
        return t => {
            bgDark(t, P1); particles(t, 'spark', 26, n);
            at(-290, -680, pop(t, .05, .4), 0, () => pill('রাউন্ড ' + bn(n) + ' / ৩', 0, 0, 40, { bg: C.y, color: C.ink, w: 800 }));
            if (t < REVEAL + .25) at(340, -670, 1, 0, () => timer(t, 1.2, 3, 0, 0, 74), 1 - P(t, REVEAL, .25));
            const cp = E.back(P(t, 0, .55));
            at(0, (1 - cp) * 500, Math.max(.01, cp), 0, () => photo(ad.img, -340, -560, 680, 600, 40, { zoom: 1 + t * .012 }));
            rise(t, ad.t, 0, 130, 66, .3, { color: '#fff', w: 800 });
            opts.forEach((o, i) => option(t, i, 280 + i * 128, o, .7, REVEAL, i === right));
            if (t > REVEAL) {
                rise(t, ad.c + ' · ' + ad.l, 0, 690, 36, REVEAL + .35, { color: 'rgba(255,255,255,.85)', w: 600 });
                DB.confetti(t, REVEAL, 0, 280 + right * 128, n * 7, 34);
            }
        };
    }
    const roundFx = s => [[s + .1, 'swish'], [s + .7, 'pop'], [s + .82, 'pop'], [s + .94, 'pop'], [s + 1.2, 'tock'], [s + 2.2, 'tock'], [s + 3.2, 'tock'], [s + 3.3, 'riser'], [s + REVEAL, 'right'], [s + REVEAL + .15, 'ding']];
    K.video(1, {
        name: 'দাম আন্দাজ করুন (মোবাইল)', slug: 'guess-the-price', duration: 28, music: 'quiz', barColor: '#ff4fa3',
        images: M1.map(a => a.img), wipe: K.wipes.circle('#ff4fa3', '#fff'),
        fx: [[.1, 'pop'], [.35, 'pop'], [.6, 'pop'], [1.1, 'swish'], [1.3, 'swish'], [1.5, 'swish'], [2.2, 'pop'], ...roundFx(3.2), ...roundFx(10.2), ...roundFx(17.0), [24.1, 'chime']],
        voice: [[.2, 'দাম আন্দাজ করুন! তিনটা ফোন, প্রতিটায় তিন সেকেন্ড।'], [3.4, 'প্রথম ফোন, আইফোন টুয়েলভ। দাম কত?'], [7.6, 'সাতাশ হাজার পাঁচশো টাকা!'],
            [10.4, 'এবার ভিভো এস নাইনটিন প্রো।'], [14.6, 'ছত্রিশ হাজার!'], [17.2, 'শেষ রাউন্ড, আইফোন সিক্সটিন প্লাস।'], [21.4, 'আশি হাজার টাকা!'], [24.2, 'কয়টা মিলল? কমেন্টে লিখুন।']],
        scenes: [
            { start: 0, light: false, draw(t) {
                bgDark(t, P1); particles(t, 'spark', 30, 2);
                words(t, 'দাম আন্দাজ করুন!', 0, -500, 124, { at: .1, gap: .12, hi: [0], hb: C.y, hc: C.ink });
                rise(t, '৩টা ফোন, প্রতিটায় ৩ সেকেন্ড', 0, -350, 54, .75, { color: '#fff', w: 700 });
                [[0, -14, -250], [2, 0, 0], [1, 14, 250]].forEach(([k, rot, x], i) => {
                    const p = E.back(P(t, 1.0 + i * .2, .5)), bob = Math.sin(t * 2.4 + i) * 10;
                    if (p > 0) at(x, 180 + bob + (1 - p) * 700, 1, rot * p, () => {
                        photo(M1[k].img, -170, -230, 340, 460, 30, { shadow: 40 });
                        at(0, 200, pop(t, 1.6 + i * .15, .4), 0, () => pill('৳ ???', 0, 0, 40, { bg: C.y, color: C.ink, w: 800 }));
                    });
                });
                at(0, 620, pop(t, 2.2, .45), 0, () => pill('কয়টা পারেন? শেষে কমেন্টে লিখুন', 0, 0, 38, { bg: 'rgba(255,255,255,.18)', color: '#fff', shadow: 0 }));
            } },
            { start: 3.2, light: false, draw: round(1, M1[0], ['৳১৮,০০০', '৳২৭,৫০০', '৳৪২,০০০'], 1) },
            { start: 10.2, light: false, draw: round(2, M1[1], ['৳১৯,৫০০', '৳২৬,০০০', '৳৩৬,০০০'], 2) },
            { start: 17.0, light: false, draw: round(3, M1[2], ['৳৮০,০০০', '৳১,১৫,০০০', '৳৬২,০০০'], 0) },
            { start: 23.8, light: false, brand: false, bar: false, draw(t) {
                endCard(t, P1, 'কয়টা মিলল? কমেন্টে লিখুন', { line2: 'দামগুলো DoDoBazar-এর আসল বিজ্ঞাপন থেকে', button: 'ফোন কিনুন বা বেচুন' });
            } },
        ],
    });

    // =====================================================================================
    // 2. পুরনো বাইক কেনার আগে – a checklist, then real bikes by budget
    // =====================================================================================
    const P2 = { a: '#140b07', b: '#3d1406', glow1: 'rgba(255,90,31,.45)', glow2: 'rgba(253,176,1,.32)' };
    const ORANGE = '#ff5a1f';
    const B2 = [A('Hero HF Deluxe 100cc', 58000, 'ব্যবহৃত', 'মিরপুর, ঢাকা', 'image_6b122af78bb2b.webp'),
        A('Runner Night Rider V2', 59999, 'ব্যবহৃত', 'নাঙ্গলকোট, কুমিল্লা', 'image_6b1b04ec258ed.webp'),
        A('TVS Apache RTR 150', 85000, 'ব্যবহৃত', 'ফার্মগেট, ঢাকা', 'image_6b1c5c70e9567.webp'),
        A('Hero Hunk', 115000, 'ব্যবহৃত', 'যশোর সদর', 'image_6b150080ec3ae.webp'),
        A('Yamaha FZS V2', 146000, 'ব্যবহৃত', 'তেরখাদা, খুলনা', 'image_6b1d22237cbd3.webp')];
    const CHECK2 = [['কাগজপত্র আসল কি না', 'রেজিস্ট্রেশন সার্টিফিকেট ও ট্যাক্স টোকেন'], ['নম্বর মিলিয়ে নিন', 'ইঞ্জিন ও চেসিস নম্বর, কাগজের সাথে'],
        ['মালিকানা বদল', 'বিআরটিএ-তে নিজের নামে করে নিন'], ['টেস্ট রাইড দিন', 'ব্রেক, গিয়ার আর ইঞ্জিনের শব্দ']];
    function speedLines(t, n = 16, a = .14) {
        const r = DB.rnd(5);
        for (let i = 0; i < n; i++) { const y = -900 + r() * 1800, len = 160 + r() * 260, x = 600 - ((t * (900 + r() * 700) + r() * 2000) % 1500); line(x, y, x + len, y, `rgba(255,255,255,${a})`, 5 + r() * 5); }
    }
    K.video(2, {
        name: 'পুরনো বাইক কেনার আগে', slug: 'used-bike-checklist', duration: 26, music: 'rock', barColor: ORANGE,
        images: B2.map(a => a.img), wipe: K.wipes.bars([ORANGE, C.y, '#1a0f0a']),
        fx: [[.05, 'vroom'], [.2, 'pop'], [.45, 'pop'], [1.5, 'stamp'], ...[0, 1, 2, 3].flatMap(i => [[3.5 + .4 + i * 2.5, 'swish'], [3.5 + 2.0 + i * 2.5, 'ding']]),
            [14.1, 'swish'], ...[0, 1, 2, 3].flatMap(k => [[14 + 1.5 + k * 1.5, 'swish'], [14 + 1.75 + k * 1.5, 'coin']]), [22.3, 'chime']],
        voice: [[.2, 'পুরনো বাইক কিনবেন? আগে এই চারটা জিনিস দেখুন।'], [3.8, 'কাগজপত্র আসল কি না। রেজিস্ট্রেশন আর ট্যাক্স টোকেন।'], [6.4, 'ইঞ্জিন আর চেসিস নম্বর কাগজের সাথে মিলিয়ে নিন।'],
            [8.9, 'বিআরটিএ-তে মালিকানা নিজের নামে করে নিন।'], [11.4, 'আর অবশ্যই টেস্ট রাইড দিন।'], [14.3, 'বাজেট অনুযায়ী বাইক, আসল বিজ্ঞাপন থেকে।'], [22.4, 'বাইক কিনুন বা বেচুন, ডুডুবাজারে।']],
        scenes: [
            { start: 0, light: false, draw(t) {
                bgDark(t, P2); speedLines(t);
                const sp = E.out(P(t, 0, .7)), shake = t < .7 ? Math.sin(t * 90) * 6 : 0;
                at((1 - sp) * 1000 + shake, 230, 1, -2 * (1 - sp), () => photo(B2[4].img, -410, -320, 820, 640, 40, { zoom: 1.02 + t * .02 }));
                words(t, 'পুরনো বাইক কিনবেন?', 0, -540, 104, { at: .15, gap: .1, hi: [1], hb: ORANGE, hc: '#fff' });
                stamp(t, 1.5, 0, -370, 1, -4, () => pill('আগে এই ৪টা দেখুন', 0, 0, 60, { bg: C.y, color: C.ink, w: 800 }));
            } },
            { start: 3.5, light: false, draw(t) {
                bgDark(t, P2);
                words(t, 'কেনার আগে চেকলিস্ট', 0, -660, 80, { at: .05, hi: [2], hc: C.y });
                CHECK2.forEach(([a, b], i) => {
                    const st = .4 + i * 2.5, p = E.out(P(t, st, .5)); if (p <= 0) return;
                    const y = -430 + i * 250, active = t >= st && (t < st + 2.5 || i === 3);
                    at((1 - p) * 800, y, active ? 1 + .03 * Math.sin(P(t, st, .4) * Math.PI) : .96, 0, () => {
                        box(-450, -105, 900, 210, 34, active ? '#fff' : 'rgba(255,255,255,.12)', { shadow: active ? 34 : 0 });
                        circle(-355, 0, 64, active ? ORANGE : 'rgba(255,255,255,.22)');
                        if (t > st + 1.5) tick(-355, 0, 1.5, P(t, st + 1.5, .4), '#fff', 13);
                        else txt(bn(i + 1), -355, 5, 70, { color: '#fff', w: 800 });
                        fit(a, -265, -36, 56, { color: active ? C.ink : '#fff', w: 800, align: 'left' }, 680);
                        fit(b, -265, 42, 36, { color: active ? C.mute : 'rgba(255,255,255,.75)', w: 600, align: 'left' }, 680);
                    }, p);
                });
            } },
            { start: 14, light: false, draw(t) {
                bgDark(t, P2); speedLines(t, 10, .08);
                words(t, 'বাজেট অনুযায়ী বাইক', 0, -660, 84, { at: .05, hi: [0], hb: ORANGE, hc: '#fff' });
                let s = 0; for (let k = 0; k < 4; k++) s += E.io(P(t, 1.5 + k * 1.5, .45));
                B2.forEach((ad, i) => {
                    const d = i - s, ad2 = Math.abs(d); if (ad2 > 1.6) return;
                    const enter = E.back(P(t, .1, .6));
                    at(d * 720, 70 + (1 - enter) * 900, 1 - Math.min(1, ad2) * .2, d * 6, () => card(ad, 700, 960, { photo: .6, ps: 70 }), 1 - Math.min(1, ad2) * .5);
                });
                const cur = Math.min(4, Math.round(s));
                at(0, 640, 1, 0, () => pill(bn(cur + 1) + ' / ৫  ·  ' + taka(B2[cur].p), 0, 0, 40, { bg: 'rgba(255,255,255,.16)', color: '#fff', shadow: 0 }));
            } },
            { start: 22, light: false, brand: false, bar: false, draw(t) {
                endCard(t, P2, 'বাইক কিনুন বা বেচুন', { line2: 'সারা দেশের বিজ্ঞাপন, এক জায়গায়' });
            } },
        ],
    });

    // =====================================================================================
    // 3. কত টাকায় কোন গাড়ি – the budget climbs, a real car for each step
    // =====================================================================================
    const P3 = { a: '#04101d', b: '#0b2c4d', glow1: 'rgba(0,150,255,.45)', glow2: 'rgba(0,255,200,.22)' };
    const BLUE = '#1e9bff';
    const C3 = [A('MG ZS 2020', 2150000, '', 'উত্তরা, ঢাকা', 'image_6930d9a433e31.webp'),
        A('Toyota Corolla Hybrid GX 2021', 2400000, '', 'রামপুরা, ঢাকা', 'image_696edd9aab454.webp'),
        A('Toyota Voxy Hybrid 2021', 3300000, '', 'রামপুরা, ঢাকা', 'image_6972d4d1814ae.webp'),
        A('Toyota Corolla Cross Hybrid 2021', 3700000, '', 'রামপুরা, ঢাকা', 'image_69704e737993c.webp'),
        A('Honda CR-V 1.5T 2024', 8080000, '', 'বনানী, ঢাকা', 'image_69337f29495c3.webp')];
    function road(t, a = 1) {
        const c = DB.c; c.save(); c.globalAlpha = a;
        c.beginPath(); c.moveTo(-90, -120); c.lineTo(90, -120); c.lineTo(600, 960); c.lineTo(-600, 960); c.closePath(); c.fillStyle = 'rgba(255,255,255,.07)'; c.fill();
        for (let i = 0; i < 9; i++) { const u = ((i / 9 + t * .7) % 1), y = -120 + u * u * 1080, w = 4 + u * 26, h = 20 + u * 120; box(-w / 2, y, w, h, w / 2, 'rgba(255,255,255,.5)'); }
        c.restore();
    }
    K.video(3, {
        name: 'কত টাকায় কোন গাড়ি', slug: 'car-by-budget', duration: 26, music: 'house', barColor: BLUE,
        images: C3.map(a => a.img), wipe: K.wipes.circle(BLUE, '#7fe3ff'),
        fx: [[.1, 'pop'], [.3, 'pop'], [.5, 'pop'], [.7, 'pop'], [1.0, 'vroom'], ...[0, 1, 2, 3, 4].flatMap(i => [[3.4 + .1 + i * 3.1, 'swish'], [3.4 + .75 + i * 3.1, 'coin']]),
            ...[0, 1, 2, 3, 4].map(i => [19 + .5 + i * .22, 'pop']), [22.5, 'chime']],
        voice: [[.2, 'কত লাখে কোন গাড়ি? চলুন আসল বিজ্ঞাপনে দেখি।'], [3.6, 'একুশ লাখ পঞ্চাশ হাজারে এমজি জেডএস, দুই হাজার বিশ।'], [6.7, 'চব্বিশ লাখে টয়োটা করোলা হাইব্রিড।'],
            [9.8, 'তেত্রিশ লাখে টয়োটা ভক্সি।'], [12.9, 'সাঁইত্রিশ লাখে করোলা ক্রস।'], [16.0, 'আর আশি লাখে হোন্ডা সিআর-ভি, দুই হাজার চব্বিশ।'], [19.2, 'কেনার আগে কাগজপত্র মিলিয়ে নিন।'], [22.6, 'গাড়ি কিনুন বা বেচুন, ডুডুবাজারে।']],
        scenes: [
            { start: 0, light: false, draw(t) {
                bgDark(t, P3); road(t);
                words(t, 'কত লাখে কোন গাড়ি?', 0, -560, 116, { at: .1, gap: .2, hi: [0, 1], hb: BLUE, hc: '#fff' });
                rise(t, 'চলুন, আসল বিজ্ঞাপনে দেখি', 0, -410, 54, .9, { color: '#fff', w: 700 });
                const p = E.out(P(t, 1.0, .8));
                at(0, 260 + (1 - p) * 900, .7 + .3 * p, 0, () => photo(C3[0].img, -400, -280, 800, 560, 40, { zoom: 1.05 }));
            } },
            { start: 3.4, light: false, draw(t) {
                bgDark(t, P3);
                const k = Math.min(4, Math.floor(t / 3.1)), lt = t - k * 3.1, prev = k ? C3[k - 1].p : 2000000;
                const shown = prev + (C3[k].p - prev) * E.io(P(lt, 0, .7));
                txt('বাজেট', 0, -690, 40, { color: 'rgba(255,255,255,.75)', w: 600 });
                at(0, -600, 1 + .06 * Math.sin(P(lt, .55, .3) * Math.PI), 0, () => txt(big(Math.round(shown / 10000) * 10000), 0, 0, 104, { color: C.y, w: 800 }));
                // the budget gauge on the left: 20 lakh -> 85 lakh
                const gy0 = 520, gy1 = -420, gx = -455, lv = Math.max(0, Math.min(1, (shown - 2000000) / 6500000));
                box(gx - 14, gy1, 28, gy0 - gy1, 14, 'rgba(255,255,255,.15)'); txt('লাখ', gx, gy1 - 40, 26, { color: 'rgba(255,255,255,.6)', w: 700 });
                box(gx - 14, gy0 - (gy0 - gy1) * lv - 14, 28, (gy0 - gy1) * lv + 14, 14, BLUE);
                circle(gx, gy0 - (gy0 - gy1) * lv, 24, '#fff', { shadow: 16 });
                [20, 40, 60, 80].forEach(v => { const y = gy0 - (gy0 - gy1) * (v * 1e5 - 2000000) / 6500000; line(gx + 22, y, gx + 40, y, 'rgba(255,255,255,.5)', 4); txt(bn(v), gx + 58, y, 26, { color: 'rgba(255,255,255,.6)', w: 700 }); });
                // the car of this step
                const inP = E.out(P(lt, 0, .55)), out = k < 4 ? E.in(P(lt, 2.75, .35)) : 0;
                at(70 + (1 - inP) * 900 - out * 900, 60, 1, (1 - inP) * 8, () => card(C3[k], 780, 900, { photo: .6, priceText: big(C3[k].p), ps: 72, ts: 44 }));
                if (k === 4) at(70, -330, pop(lt, .8, .4), -6, () => pill('২০২৪ মডেল', 0, 0, 34, { bg: C.y, color: C.ink, w: 800 }));
            } },
            { start: 19, light: false, draw(t) {
                bgDark(t, P3);
                words(t, 'কেনার আগে মিলিয়ে নিন', 0, -560, 86, { at: .05, hi: [2], hc: C.y });
                ['রেজিস্ট্রেশন', 'ট্যাক্স টোকেন', 'ফিটনেস', 'ইন্স্যুরেন্স', 'টেস্ট ড্রাইভ'].forEach((s, i) => {
                    const y = -330 + i * 150, p = pop(t, .5 + i * .22, .45);
                    at(0, y, p, 0, () => { box(-360, -58, 720, 116, 58, '#fff', { shadow: 24 }); circle(-290, 0, 40, C.g); tick(-290, 0, 1, P(t, .8 + i * .22, .35), '#fff', 10); txt(s, 30, 4, 50, { color: C.ink, w: 800 }); });
                });
            } },
            { start: 22.4, light: false, brand: false, bar: false, draw(t) {
                endCard(t, P3, 'গাড়ি কিনুন বা বেচুন', { line2: 'বিজ্ঞাপন দিন একদম ফ্রিতে' });
            } },
        ],
    });

    // =====================================================================================
    // 4. ফ্ল্যাট কেনার আগে ৫টা কাগজ – documents, then real flats
    // =====================================================================================
    const P4 = { a: '#062019', b: '#0f4a3d', glow1: 'rgba(253,176,1,.32)', glow2: 'rgba(90,255,210,.22)' };
    const DOCS = [['মূল দলিল ও বায়া দলিল', 'আগের সব মালিকের ধারাবাহিকতা মিলিয়ে নিন', 'দলিল'], ['খতিয়ান ও নামজারি', 'জমি বিক্রেতার নামে রেকর্ড আছে কি না', 'খতিয়ান'],
        ['খাজনার রশিদ', 'ভূমি উন্নয়ন কর হালনাগাদ দেওয়া কি না', 'খাজনা'], ['অনুমোদিত নকশা', 'রাজউক বা স্থানীয় কর্তৃপক্ষের অনুমোদন', 'নকশা'], ['দায়মুক্ত কি না', 'ব্যাংক ঋণ বা মামলা নেই তো?', 'দায়মুক্ত']];
    const F4 = [A('৯৫০ বর্গফুট ফ্ল্যাট, উত্তরা ১১', 8500000, 'ব্যবহৃত', 'উত্তরা, ঢাকা', 'image_6b1115f99948e.webp'),
        A('ফ্ল্যাট, উত্তরা সেক্টর ১০', 12000000, 'ব্যবহৃত', 'উত্তরা, ঢাকা', 'image_6b1233e6b3f55.webp'),
        A('ফ্ল্যাট, ধানমন্ডি রোড ১', 28000000, 'ব্যবহৃত', 'ধানমন্ডি, ঢাকা', 'image_6b1760e016bcc.webp')];
    function building(t, x, y, s) {
        const grow = E.out(P(t, 0, 1.1)), h = 900 * grow, r = DB.rnd(11);
        at(x, y, s, 0, () => {
            box(-260, -h, 520, h, 16, 'rgba(255,255,255,.1)', { stroke: 'rgba(255,255,255,.35)', lw: 4 });
            for (let row = 0; row < 9; row++) for (let col = 0; col < 4; col++) {
                const wy = -60 - row * 96; if (-wy > h - 30) continue;
                const on = t > .6 + r() * 1.6; box(-215 + col * 116, wy - 50, 80, 56, 8, on ? C.y : 'rgba(255,255,255,.14)');
            }
            box(-60, -110, 120, 110, 10, 'rgba(255,255,255,.25)');
        });
    }
    K.video(4, {
        name: 'ফ্ল্যাট কেনার আগে ৫টা কাগজ', slug: 'flat-documents', duration: 26, music: 'lofi', barColor: C.y,
        images: F4.map(a => a.img), wipe: K.wipes.zoom('#fdf6e3'),
        fx: [[.15, 'pop'], [.5, 'pop'], [1.6, 'stamp'], ...[0, 1, 2, 3, 4].flatMap(i => [[3.6 + .4 + i * 2.3, 'swish'], [3.6 + 1.6 + i * 2.3, 'ding']]),
            ...[0, 1, 2].map(i => [16 + .3 + i * 2.1, 'swish']), [22.7, 'chime']],
        voice: [[.2, 'ফ্ল্যাট কিনবেন? আগে এই পাঁচটা কাগজ দেখে নিন।'], [4.0, 'মূল দলিল আর বায়া দলিল।'], [6.3, 'খতিয়ান আর নামজারি।'], [8.6, 'খাজনার রশিদ।'], [10.9, 'অনুমোদিত নকশা।'],
            [13.2, 'আর দেখুন, ব্যাংক ঋণ বা মামলা নেই তো।'], [16.2, 'ডুডুবাজারে ফ্ল্যাটের আসল বিজ্ঞাপন।'], [22.7, 'সরাসরি বিক্রেতার সাথে কথা বলুন।']],
        scenes: [
            { start: 0, light: false, draw(t) {
                bgDark(t, P4); building(t, 0, 760, 1);
                words(t, 'ফ্ল্যাট কিনবেন?', 0, -560, 130, { at: .15, gap: .2, hi: [0], hb: C.y, hc: C.ink });
                stamp(t, 1.6, 0, -380, 1, -3, () => pill('আগে ৫টা কাগজ দেখে নিন', 0, 0, 56, { bg: '#fff', color: C.gd, w: 800 }));
            } },
            { start: 3.6, light: false, draw(t) {
                bgDark(t, P4);
                words(t, 'কাগজ দেখে কিনুন', 0, -670, 78, { at: .05, hi: [0], hc: C.y });
                const k = Math.max(0, Math.min(4, Math.floor((t - .4) / 2.3))), lt = t - .4 - k * 2.3;
                // the current document
                if (t > .4) {
                    const [title, sub] = DOCS[k], inP = E.back(P(lt, 0, .5)), out = k < 4 ? E.in(P(lt, 2.0, .3)) : 0;
                    at((1 - inP) * 900 - out * 1000, -60, 1, (1 - inP) * 10 - out * 10, () => {
                        box(-380, -400, 760, 760, 28, '#fdf6e3', { shadow: 50, shadowColor: 'rgba(0,0,0,.4)' });
                        box(-380, -400, 760, 120, 28, C.gd); box(-380, -320, 760, 40, 0, C.gd);
                        txt('কাগজ ' + bn(k + 1), -330, -338, 44, { color: '#fff', w: 800, align: 'left' });
                        for (let i = 0; i < 5; i++) box(-320, -200 + i * 48, i === 4 ? 360 : 640, 18, 9, '#e6dcc4');
                        fit(title, 0, 120, 64, { color: C.ink, w: 800 }, 680);
                        fit(sub, 0, 205, 38, { color: '#6b5d45', w: 600 }, 680);
                        stamp(lt, 1.2, 230, 310, 1, -12, () => { circle(0, 0, 70, null, { stroke: C.red, lw: 8 }); txt('দেখুন', 0, 4, 34, { color: C.red, w: 800 }); });
                    });
                }
                // chips of the documents already seen
                DOCS.forEach(([, , short], i) => {
                    const seen = t > .4 + i * 2.3 + 1.6, x = (i - 2) * 186, p = pop(t, .4 + i * 2.3 + 1.6, .4);
                    at(x, 470, seen ? p : 1, 0, () => { box(-86, -44, 172, 88, 44, seen ? C.y : 'rgba(255,255,255,.12)'); txt(short, 0, 3, 32, { color: seen ? C.ink : 'rgba(255,255,255,.5)', w: 800 }); });
                });
                rise(t, 'দরকার হলে আইনজীবীর পরামর্শ নিন', 0, 620, 38, 10.2, { color: 'rgba(255,255,255,.85)', w: 600 });
            } },
            { start: 16, light: false, draw(t) {
                bgDark(t, P4);
                words(t, 'ফ্ল্যাটের আসল বিজ্ঞাপন', 0, -670, 80, { at: .05, hi: [1], hc: C.y });
                F4.forEach((ad, i) => {
                    const st = .3 + i * 2.1, p = E.out(P(t, st, .55)); if (p <= 0) return;
                    const later = F4.slice(i + 1).filter((_, j) => t > .3 + (i + 1 + j) * 2.1).length;
                    at(0, 70 - later * 90 + (1 - p) * 1000, 1 - later * .08, 0, () => card(ad, 760, 900, { photo: .6, priceText: big(ad.p), ps: 76 }), 1 - later * .35);
                });
            } },
            { start: 22.6, light: false, brand: false, bar: false, draw(t) {
                endCard(t, P4, 'ফ্ল্যাট কিনুন বা বেচুন', { line2: 'সরাসরি বিক্রেতার সাথে কথা বলুন' });
            } },
        ],
    });

    // =====================================================================================
    // 5. নতুন না পুরাতন? – five real items, a verdict for each
    // =====================================================================================
    const P5 = { a: '#0d1424', b: '#1c2740', glow1: 'rgba(22,160,133,.4)', glow2: 'rgba(253,176,1,.3)' };
    const N5 = [
        [A('iPhone 11 128GB', 22000, 'ব্যবহৃত', 'পিরোজপুর সদর', 'image_6b1cb2890ff63.webp'), 1, 'পুরাতনেও চলে', 'ব্যাটারি হেলথ আর IMEI মিলিয়ে নিন'],
        [A('19" LED মনিটর', 1500, 'ব্যবহৃত', 'দক্ষিণখান, ঢাকা', 'image_6b19161e2bbb3.webp'), 1, 'পুরাতনেই লাভ', 'পড়া বা অফিসের কাজে এটাই যথেষ্ট'],
        [A('HOCO 30000mAh পাওয়ার ব্যাংক', 2300, 'নতুন', 'বান্দরবান সদর', 'image_6b1de7d5a640d.webp'), 0, 'এটা নতুনই কিনুন', 'পুরনো ব্যাটারিতে ঝুঁকি থাকতে পারে'],
        [A('Core i5 13th Gen পিসি (Gigabyte)', 35000, 'ব্যবহৃত', 'মধুপুর, টাঙ্গাইল', 'image_6b1be2f244103.webp'), 1, 'পুরাতনও দারুণ', 'চালু করে সব পার্টস দেখে নিন'],
        [A('নবজাতকের দোলনা', 2280, 'নতুন', 'বনানী, ঢাকা', 'image_6b1cbc6462db8.webp'), 0, 'নতুনই ভালো', 'শিশুর জিনিসে নিরাপত্তা আগে'],
    ];
    function halves(t, enter, glowL, glowR) {
        const c = DB.c, e = E.out(enter);
        c.save(); c.globalAlpha = .9;
        c.fillStyle = `rgba(22,160,133,${.22 + glowL * .35})`; c.beginPath(); c.moveTo(-540 - (1 - e) * 700, -960); c.lineTo(60 - (1 - e) * 700, -960); c.lineTo(-60 - (1 - e) * 700, 960); c.lineTo(-540 - (1 - e) * 700, 960); c.closePath(); c.fill();
        c.fillStyle = `rgba(253,176,1,${.18 + glowR * .35})`; c.beginPath(); c.moveTo(60 + (1 - e) * 700, -960); c.lineTo(540 + (1 - e) * 700, -960); c.lineTo(540 + (1 - e) * 700, 960); c.lineTo(-60 + (1 - e) * 700, 960); c.closePath(); c.fill();
        c.restore();
        at(-270 - (1 - e) * 600, -640, 1, 0, () => txt('নতুন', 0, 0, 84, { color: '#fff', w: 800, shadow: 'rgba(0,0,0,.4)' }));
        at(270 + (1 - e) * 600, -640, 1, 0, () => txt('পুরাতন', 0, 0, 84, { color: C.y, w: 800, shadow: 'rgba(0,0,0,.4)' }));
    }
    function nvRound(item, n) {
        const [ad, side, verdict, why] = item, R = 1.6;
        return t => {
            bgDark(t, P5);
            const rp = E.out(P(t, R, .45)), dir = side ? 1 : -1;
            halves(t, 1, side ? 0 : rp, side ? rp : 0);
            const inP = E.back(P(t, 0, .5));
            at(dir * 150 * rp, -60 + (1 - inP) * 900, 1 - .06 * rp, dir * 5 * rp, () => card(ad, 600, 760, { photo: .62, ts: 40, ps: 60 }));
            stamp(t, R, 0, 470, 1, dir * -4, () => pill(verdict, 0, 0, 58, { bg: side ? C.y : C.g, color: side ? C.ink : '#fff', w: 800 }));
            rise(t, why, 0, 590, 40, R + .3, { color: '#fff', w: 600 });
            at(-400, -520, pop(t, .05, .4), 0, () => pill(bn(n) + '/৫', 0, 0, 30, { bg: 'rgba(255,255,255,.18)', color: '#fff', shadow: 0 }));
        };
    }
    K.video(5, {
        name: 'নতুন না পুরাতন?', slug: 'new-or-used', duration: 26, music: 'funk', barColor: C.y,
        images: N5.map(x => x[0].img), wipe: K.wipes.bars([C.g, C.y]),
        fx: [[.05, 'swish'], [.15, 'stamp'], [.35, 'pop'], [.55, 'pop'], ...[0, 1, 2, 3, 4].flatMap(i => [[3.2 + .05 + i * 3.4, 'swish'], [3.2 + 1.6 + i * 3.4, 'stamp'], [3.2 + 1.75 + i * 3.4, 'right']]),
            [20.4, 'pop'], [20.8, 'pop'], [22.6, 'chime']],
        voice: [[.2, 'নতুন না পুরাতন, কোনটা কিনবেন?'], [3.4, 'ফোন? পুরাতনেও চলে, ব্যাটারি হেলথ দেখে নিন।'], [6.8, 'মনিটর? পুরাতনেই লাভ।'], [10.2, 'পাওয়ার ব্যাংক? এটা নতুনই কিনুন।'],
            [13.6, 'ডেস্কটপ পিসি? পুরাতনও দারুণ।'], [17.0, 'শিশুর জিনিস? নতুনই ভালো।'], [20.4, 'নতুন হোক বা পুরাতন, সব পাবেন এক জায়গায়।']],
        scenes: [
            { start: 0, light: false, draw(t) {
                bgDark(t, P5); halves(t, P(t, 0, .5), 0, 0);
                stamp(t, .15, 0, -80, 1, 0, () => { circle(0, 0, 150, '#fff', { shadow: 40 }); txt('VS', 0, 8, 120, { color: C.ink, w: 900, f: LATIN }); });
                at(0, -80, 1, t * 40, () => { const c = DB.c; c.setLineDash([18, 22]); circle(0, 0, 190, null, { stroke: 'rgba(255,255,255,.5)', lw: 6 }); c.setLineDash([]); });
                words(t, 'কোনটা কিনবেন?', 0, 300, 110, { at: .35, gap: .2, hi: [0], hb: '#fff', hc: C.ink });
                rise(t, '৫টা আসল জিনিস, ৫টা উত্তর', 0, 440, 48, 1.0, { color: '#fff', w: 700 });
            } },
            ...N5.map((it, i) => ({ start: 3.2 + i * 3.4, light: false, draw: nvRound(it, i + 1) })),
            { start: 20.2, light: false, draw(t) {
                bgDark(t, P5); halves(t, 1, .5, .5);
                words(t, 'নতুন হোক বা পুরাতন', 0, -150, 96, { at: .1, hi: [0, 3], hc: C.y });
                words(t, 'সব পাবেন এক জায়গায়', 0, 0, 96, { at: .6, hi: [1], hb: '#fff', hc: C.ink });
            } },
            { start: 22.4, light: false, brand: false, bar: false, draw(t) {
                endCard(t, P5, 'নতুন ও পুরাতন – কিনুন ও বেচুন', { line2: 'বিজ্ঞাপন দিন একদম ফ্রিতে' });
            } },
        ],
    });
})();
