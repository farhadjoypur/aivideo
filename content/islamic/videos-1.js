'use strict';
/*
 * Islamic shorts 1–10. Odd numbers teach, even numbers are funny – but every story and quote is true.
 * Every Quran verse and hadith has its reference on screen. Scenes acted by our characters are marked "উদাহরণ দৃশ্য";
 * the Prophet (sa) and his companions are never drawn.
 */
const PAL = {
    emerald: { a: '#0f4c45', b: '#06211e' },
    navy:    { a: '#1b2a5a', b: '#0a1230' },
    maroon:  { a: '#5a1f2e', b: '#22090f' },
    ocean:   { a: '#0f3f5c', b: '#061a28' },
    plum:    { a: '#3e2357', b: '#150a22' },
};
const EDU = 'শিক্ষণীয়', FUN = 'মজার, কিন্তু সত্য';

// 1 – the best of you is the best to his family (husband and wife)
ISL.video({ id: 1, slug: 'best-to-family', name: 'পরিবারের কাছে সেরা', mood: 'noor', pal: PAL.emerald, kind: EDU, scenes: [
    { type: 'hook', q: 'দুনিয়ার সবচেয়ে|ভালো মানুষ কে?', hi: [3, 4], sub: 'নবীজি (সা.)-এর উত্তরটা শুনলে অবাক হবেন',
      cast: [{ who: 'rashed', x: -250, pose: 'think', emote: '?' }, { who: 'sumaiya', x: 250, dir: -1, pose: 'shrug', emote: '?', et: 1.3 }] },
    { type: 'skit', bg: 'home', bgo: { night: true },
      cast: [{ who: 'rashed', name: 'রাশেদ', x: -230, pose: 'phone', item: 'phone' }, { who: 'sumaiya', name: 'সুমাইয়া', x: 240, dir: -1, pose: 'hold', item: 'cup' }],
      lines: [
          { w: 1, s: 'আপনার চা।', d: 1.8 },
          { w: 0, s: 'চা এত ঠান্ডা কেন? সারাদিন কী করো তুমি?', p: 'hips', e: 'anger', fx: 'oops' },
          { w: 1, s: '...', p: 'sad', e: 'cloud', d: 2.2 },
          { w: -1, s: 'বাইরে সবার সাথে হাসিমুখ, আর ঘরে এসে কড়া কথা?', label: 'একটু ভাবুন' },
      ] },
    { type: 'ref', kind: 'hadith', text: 'তোমাদের মধ্যে সেই ব্যক্তিই সর্বোত্তম, যে তার পরিবারের কাছে সর্বোত্তম। আর আমি আমার পরিবারের কাছে তোমাদের সবার চেয়ে উত্তম।', src: 'তিরমিযী, হাদিস ৩৮৯৫' },
    { type: 'skit', bg: 'home', bgo: { night: true },
      cast: [{ who: 'rashed', name: 'রাশেদ', x: -220, pose: 'hold', item: 'cup' }, { who: 'sumaiya', name: 'সুমাইয়া', x: 230, dir: -1 }],
      lines: [
          { w: 0, s: 'চা-টা দারুণ হয়েছে! জাযাকিল্লাহু খাইরান।', e: 'sparkle', fx: 'sparkle' },
          { w: 0, s: 'তুমিও বসো, একসাথে খাই।', p: 'give' },
          { w: 1, s: 'আলহামদুলিল্লাহ!', p: 'dua', e: 'heart', fx: 'heart', d: 2.2 },
      ] },
    { type: 'lesson', title: 'ঘরেই আসল ভদ্রতা', hi: [0], items: [
        ['talk', 'ঘরের মানুষের সাথে নরম করে কথা বলুন'],
        ['heart', 'ছোট কাজেও ধন্যবাদ দিন'],
        ['smile', 'বাইরের হাসিটা ঘরেও নিয়ে আসুন'],
    ] },
    { type: 'end' },
] });

// 2 – the Prophet (sa) raced with Aisha (ra): a true story (Abu Dawud 2578)
ISL.video({ id: 2, slug: 'the-race', name: 'দৌড় প্রতিযোগিতা', mood: 'bahja', pal: PAL.navy, kind: FUN, scenes: [
    { type: 'hook', q: 'নবীজি (সা.) কি স্ত্রীর সাথে|দৌড় প্রতিযোগিতা করেছেন?', hi: [5, 6], sub: 'হ্যাঁ! আর ফলাফলটা খুব মজার',
      art: (t) => { const p = DB.E.out(DB.P(t, 1.4, .6)); DB.at(0, 420, p, 0, () => trophy(t)); } },
    { type: 'story', bg: 'desert', bgo: { palms: false }, badge: 'সত্য ঘটনা • আবু দাউদ ২৫৭৮',
      art: (t, i, lt) => raceArt(t, i, lt),
      lines: [
          'এক সফরে আয়েশা (রা.) নবীজি (সা.)-এর সাথে দৌড় প্রতিযোগিতা করলেন।',
          { s: 'প্রথমবার জিতে গেলেন আয়েশা (রা.)!', fx: 'tada' },
          'অনেক দিন পর, যখন আয়েশা (রা.)-এর শরীর একটু ভারী হয়েছে…',
          { s: 'আবার দৌড়! এবার জিতলেন নবীজি (সা.)।', fx: 'tada' },
          { s: 'তিনি হেসে বললেন: "এটা সেই দিনের বদলা!"', fx: 'boing' },
      ] },
    { type: 'ref', kind: 'hadith', text: 'আয়েশা (রা.) বলেন: আমি নবীজি (সা.)-এর সাথে দৌড়ে তাঁকে হারিয়ে দিয়েছিলাম। পরে আমার শরীর ভারী হলে আবার দৌড়ালাম, এবার তিনি আমাকে হারালেন এবং বললেন: এটা সেটার বদলা।', src: 'আবু দাউদ, হাদিস ২৫৭৮' },
    { type: 'lesson', title: 'স্বামী-স্ত্রীর মাঝে আনন্দ', hi: [2], items: [
        ['smile', 'একসাথে হাসা, খেলা – এটাও সুন্নাহ'],
        ['heart', 'হারলেও মন খারাপ নয়, ভালোবাসা বাড়ে'],
        ['star', 'সংসারে ছোট ছোট আনন্দ খুঁজুন'],
    ] },
    { type: 'end', line: 'স্ত্রীকে বা স্বামীকে পাঠিয়ে দিন', line2: 'আল্লাহ আমাদের ঘরগুলোকে শান্তির ঘর বানিয়ে দিন' },
] });

// ---- small drawings used by the stories ----
function trophy(t) {
    const { box, circle } = DB, c = DB.c;
    c.save(); c.rotate(Math.sin(t * 2) * .05);
    c.fillStyle = '#e8b64c'; c.beginPath(); c.moveTo(-90, -120); c.lineTo(90, -120); c.quadraticCurveTo(80, 20, 0, 40); c.quadraticCurveTo(-80, 20, -90, -120); c.fill();
    c.strokeStyle = '#e8b64c'; c.lineWidth = 18; [-1, 1].forEach(s => { c.beginPath(); c.arc(s * 95, -70, 40, s > 0 ? -Math.PI / 2 : Math.PI / 2, s > 0 ? Math.PI / 2 : Math.PI * 1.5, s < 0); c.stroke(); });
    box(-20, 36, 40, 50, 6, '#c99a2e'); box(-70, 84, 140, 34, 10, '#8b5a2b');
    PPL.star8(0, -50, 34, '#fff8ea');
    c.restore();
}
/** Two dust trails race over the dunes – no people are drawn. Score board above. */
function raceArt(t, i, lt) {
    const { box, circle, txt, at, P, E } = DB, c = DB.c;
    const score = i < 1 ? [0, 0] : i < 3 ? [1, 0] : [1, 1];
    at(0, -560, 1, 0, () => {
        box(-330, -80, 660, 160, 40, 'rgba(10,20,50,.75)', { shadow: 20 });
        txt('আয়েশা (রা.)', -160, -30, 34, { color: '#ffe9a8', w: 700 }); txt('নবীজি (সা.)', 160, -30, 34, { color: '#ffe9a8', w: 700 });
        txt(K.bn(score[0]), -160, 30, 62, { color: '#fff', w: 900 }); txt(K.bn(score[1]), 160, 30, 62, { color: '#fff', w: 900 }); txt('–', 0, 20, 52, { color: '#fff', w: 900 });
    });
    if (i === 1 || i === 3) DB.confetti(t, t - lt + .2, 0, -560, 5 + i, 40);
    // two trails of footprints run over the sand to the flag (nobody is drawn)
    const racing = i === 0 || i === 3, p = racing ? E.io(P(lt, .3, 2.6)) : i === 2 ? 0 : 1;
    const flagX = 360;
    box(-560, -90, 1120, 340, 0, '#f3d29b'); box(-560, -90, 1120, 10, 0, '#e3b877');
    box(flagX - 6, -360, 12, 600, 6, '#6b4a2b');
    for (let r = 0; r < 4; r++) for (let k = 0; k < 4; k++) box(flagX + k * 36, -360 + r * 36 + Math.sin(t * 6 + k) * 4, 36, 36, 0, (r + k) % 2 ? '#fff' : '#222');
    [[0, -10, 1], [1, 150, 1.3]].forEach(([who, y, big]) => {
        const winner = (i >= 3 ? 1 : 0) === who, end = winner ? flagX - 30 : flagX - 190;
        const head = -470 + (end + 470) * p, n = Math.floor((head + 470) / 72);
        for (let k = 0; k <= n; k++) {
            const fx = -470 + k * 72, fy = y + (k % 2 ? 20 : -20);
            c.save(); c.globalAlpha = .75; c.translate(fx, fy); c.scale(big, big);
            c.fillStyle = '#9a6a3a'; c.beginPath(); c.ellipse(0, 0, 20, 11, 0, 0, Math.PI * 2); c.fill();
            [-10, -3, 4, 10].forEach((ty, q) => circle(26 - Math.abs(q - 1.5) * 2, ty, 4.5, '#9a6a3a'));
            c.restore();
        }
        if (racing && p > 0 && p < 1) {
            for (let k = 0; k < 6; k++) { const ph = (t * 4 + k / 6) % 1; c.globalAlpha = (1 - ph) * .8; circle(head - ph * 130, y - ph * 60 + Math.sin(k * 3) * 14, 20 + ph * 32, '#fbe7c2'); }
            c.globalAlpha = 1;
            for (let k = 0; k < 3; k++) box(head - 230 - k * 50, y - 44 + k * 34, 130, 7, 3, 'rgba(255,255,255,.8)');
        }
    });
    if (i === 2) { const q = DB.pop(t, t - lt + .5, .5); at(0, -250, Math.max(.01, q), 0, () => { box(-210, -66, 420, 132, 34, '#fff', { shadow: 20 }); txt('রাউন্ড ২', 0, 4, 66, { color: '#8e4a2f', w: 900 }); }); }
}

// 3 – no secret relationships before marriage; the halal way (boy and girl)
ISL.video({ id: 3, slug: 'not-love-but-nikah', name: 'প্রেম নয়, বিয়ে', mood: 'nahawand', pal: PAL.plum, kind: EDU, scenes: [
    { type: 'hook', q: 'শুধু চ্যাট করি,|দেখা তো করি না…|তাহলে সমস্যা কী?', hi: [8, 9], sub: 'উত্তরটা কুরআনেই আছে',
      cast: [{ who: 'sakib', x: 0, pose: 'phone', item: 'phone', emote: '?', et: 1.6 }] },
    { type: 'skit', bg: 'home', bgo: { night: true, sofa: false }, cast: [], bubbleY: 620, lead: 5.6, tag: 'উদাহরণ দৃশ্য',
      extra: t => W.chat(t, [['r', 'আসসালামু আলাইকুম', .5], ['l', 'ওয়ালাইকুম আসসালাম', 1.5], ['r', 'খেয়েছ?', 2.5], ['l', 'হুম, তুমি?', 3.4], ['r', 'কাউকে বলো না কিন্তু…', 4.4]], { name: 'নতুন বন্ধু', y: -150, scale: .9 }),
      lines: [
          { w: -1, s: 'প্রথমে সালাম, তারপর খোঁজখবর, তারপর গোপন কথা…', label: 'ভাবুন', fx: 'oops' },
          { w: -1, s: 'কুরআন সাবধান করেছে: শয়তানের পদাঙ্ক অনুসরণ কোরো না। (সূরা নূর ২৪:২১)', label: 'সাবধান', d: 4.2 },
      ] },
    { type: 'ref', kind: 'quran', text: 'আর ব্যভিচারের কাছেও যেয়ো না। নিশ্চয়ই তা অশ্লীল কাজ এবং খুবই নিকৃষ্ট পথ।', src: 'সূরা বনী ইসরাঈল ১৭:৩২' },
    { type: 'ref', kind: 'hadith', text: 'পরস্পরকে ভালোবাসে এমন দুজনের জন্য বিয়ের মতো (উত্তম) আর কিছু দেখা যায়নি।', src: 'ইবনে মাজাহ, হাদিস ১৮৪৭' },
    { type: 'skit', bg: 'home', cast: [{ who: 'sakib', name: 'সাকিব', x: -230 }, { who: 'abbu', name: 'আব্বু', x: 240, dir: -1 }],
      lines: [
          { w: 0, s: 'আব্বু, একটা কথা বলব… আমি বিয়ে করতে চাই।', e: 'sweat' },
          { w: 1, s: 'মাশাআল্লাহ! কোনো গোপন সম্পর্ক নেই তো?', e: '!', p: 'point' },
          { w: 0, s: 'না আব্বু। আপনিই ওদের বাসায় প্রস্তাব পাঠান।', p: 'dua' },
          { w: 1, s: 'বাহ! চলো, হালাল পথেই এগোই।', p: 'cheer', e: 'heart', fx: 'tada' },
      ] },
    { type: 'lesson', title: 'পছন্দ হলে হালাল পথ', hi: [2, 3], items: [
        ['no', 'বিয়ের আগে গোপন সম্পর্ক নয়'],
        ['hand', 'পছন্দ হলে পরিবারের মাধ্যমে প্রস্তাব'],
        ['moon', 'দৃষ্টি সংযত রাখুন (সূরা নূর ২৪:৩০)'],
    ] },
    { type: 'end', line: 'তরুণ বন্ধুদের পাঠিয়ে দিন' },
] });

// 4 – "old women will not enter Paradise": the Prophet's (sa) true joke (Shama'il at-Tirmidhi)
ISL.video({ id: 4, slug: 'old-woman-and-jannah', name: 'বৃদ্ধা ও জান্নাত', mood: 'hijaz', pal: PAL.plum, kind: FUN, scenes: [
    { type: 'hook', q: 'নবীজি (সা.) বললেন:|"বৃদ্ধারা জান্নাতে যাবে না!"', hi: [3], sub: 'বৃদ্ধা কেঁদে ফেললেন… তারপর?',
      art: t => DB.at(0, 360, DB.E.out(DB.P(t, 1.3, .6)), 0, () => gate(t, 0)) },
    { type: 'story', bg: 'medina', badge: 'সত্য ঘটনা • শামায়েলে তিরমিযী',
      art: (t, i, lt) => { DB.at(0, -300, .9, 0, () => gate(t, i >= 4 ? DB.E.io(DB.P(lt, .3, 1.2)) + (i > 4 ? 1 : 0) : 0)); if (i === 3) PPL.emote('cloud', 0, -620, DB.pop(t, t - lt + .3), t); },
      lines: [
          'এক বৃদ্ধা নবীজি (সা.)-এর কাছে এসে বললেন:',
          { s: '"দোয়া করুন, আল্লাহ যেন আমাকে জান্নাতে নেন।"', q: true },
          { s: 'নবীজি (সা.) মজা করে বললেন: "বৃদ্ধারা তো জান্নাতে যাবে না!"', fx: 'oops' },
          'বৃদ্ধা কাঁদতে কাঁদতে ফিরে যাচ্ছিলেন…',
          { s: 'নবীজি (সা.) বললেন: তাঁকে জানিয়ে দাও, তিনি বৃদ্ধা অবস্থায় জান্নাতে যাবেন না।', fx: 'sparkle' },
          { s: 'আল্লাহ জান্নাতিদের নতুন করে, যুবক-যুবতী বানিয়ে জান্নাতে নেবেন!', fx: 'tada' },
      ] },
    { type: 'ref', kind: 'quran', text: 'নিশ্চয়ই আমি তাদেরকে বিশেষভাবে নতুন করে সৃষ্টি করেছি, অতঃপর তাদেরকে করেছি কুমারী, প্রেমময়ী ও সমবয়সী।', src: 'সূরা ওয়াকিয়া ৫৬:৩৫–৩৭' },
    { type: 'lesson', title: 'রসিকতা হোক সত্য দিয়ে', hi: [2], items: [
        ['smile', 'হাসি-মজা করুন, কিন্তু মিথ্যা নয়'],
        ['heart', 'বয়স্কদের মন ভালো রাখুন'],
        ['star', 'জান্নাতে কেউ বুড়ো থাকবে না'],
    ] },
    { type: 'end', line: 'দাদু-দাদিকে শোনান, হাসবেন!' },
] });

// 5 – backbiting is eating your dead brother's flesh (women)
ISL.video({ id: 5, slug: 'backbiting', name: 'গীবত', mood: 'nahawand', pal: PAL.maroon, kind: EDU, scenes: [
    { type: 'hook', q: 'গল্প করতে করতে|মানুষের গোশত খাওয়া?', hi: [4], sub: 'কুরআনের এই উপমাটা ভুলবেন না',
      cast: [{ who: 'rumana', x: -230, pose: 'talk' }, { who: 'shirin', x: 230, dir: -1, pose: 'laugh', emote: 'haha', et: 1.2 }] },
    { type: 'skit', bg: 'home', cast: [{ who: 'rumana', name: 'রুমানা', x: -230, item: 'cup', pose: 'hold' }, { who: 'shirin', name: 'শিরিন', x: 240, dir: -1, item: 'cup', pose: 'hold' }],
      lines: [
          { w: 0, s: 'জানো, লিপি ভাবি না কিছুই রাঁধতে পারেন না!', e: 'haha' },
          { w: 1, s: 'আর ওনার শাড়িগুলো দেখেছ? হি হি…', p: 'laugh', e: 'haha' },
          { w: -1, s: 'থামুন! লিপি ভাবি তো এখানে নেই…', label: 'একটু ভাবুন', fx: 'boing', em: { 0: '!', 1: '!' } },
      ] },
    { type: 'ref', kind: 'quran', text: 'তোমরা একে অপরের গীবত কোরো না। তোমাদের কেউ কি তার মৃত ভাইয়ের গোশত খেতে পছন্দ করবে? তোমরা তো একে ঘৃণাই করো।', src: 'সূরা হুজুরাত ৪৯:১২' },
    { type: 'ref', kind: 'hadith', text: 'গীবত হলো তোমার ভাইয়ের ব্যাপারে এমন কথা বলা, যা সে অপছন্দ করে। কথাটা সত্য হলেও তা গীবত; আর মিথ্যা হলে তা অপবাদ।', src: 'সহিহ মুসলিম, হাদিস ২৫৮৯' },
    { type: 'skit', bg: 'home', cast: [{ who: 'rumana', name: 'রুমানা', x: -230 }, { who: 'shirin', name: 'শিরিন', x: 240, dir: -1 }],
      lines: [
          { w: 1, s: 'আস্তাগফিরুল্লাহ! চলো, ওনার কথা বাদ দিই।', e: '!' },
          { w: 0, s: 'ঠিক বলেছ। বরং ওনার জন্য দোয়া করি।', p: 'dua', e: 'heart', fx: 'heart' },
      ] },
    { type: 'lesson', title: 'জিহ্বাকে সামলে রাখুন', hi: [0], items: [
        ['no', 'অনুপস্থিত কারও দোষ বলবেন না'],
        ['talk', 'কেউ গীবত শুরু করলে কথা ঘুরিয়ে দিন'],
        ['hand', 'ভুল হলে তওবা করুন'],
    ] },
    { type: 'end', line: 'বান্ধবীদের পাঠিয়ে দিন' },
] });

// 6 – "I will give you a she-camel's baby": a true joke (Abu Dawud 4998)
ISL.video({ id: 6, slug: 'baby-camel', name: 'উটনীর বাচ্চা', mood: 'bahja', pal: PAL.ocean, kind: FUN, scenes: [
    { type: 'hook', q: 'নবীজি (সা.) বললেন:|"তোমাকে উটনীর বাচ্চা দেব!"', hi: [4, 5], sub: 'লোকটা তো অবাক! তারপর যা হলো…',
      art: t => PPL.camel(-60, 640, .55, t, { walk: true }) },
    { type: 'story', bg: 'desert', badge: 'সত্য ঘটনা • আবু দাউদ ৪৯৯৮',
      art: (t, i, lt) => {
          if (i < 3) { PPL.camel(-40, 150, .5, t, { walk: true }); if (i === 2) PPL.emote('!?', 80, -150, DB.pop(t, t - lt + .3), t); else if (i === 1) PPL.emote('?', 80, -150, DB.pop(t, t - lt + .5), t); }
          else { const p = DB.E.out(DB.P(lt, .2, .9)); PPL.camel(lerpX(p), 150, .9, t, { walk: p < 1 }); PPL.camel(lerpX(p) - 330, 150, .45, t, { walk: p < 1 });
              DB.at(0, -620, DB.pop(t, t - lt + 1.1), 0, () => DB.pill('বড় উটটাও তো কারও বাচ্চা!', 0, 0, 44, { bg: '#fff', color: '#8e4a2f' })); }
      },
      lines: [
          'এক ব্যক্তি নবীজি (সা.)-এর কাছে সওয়ারির জন্য একটা উট চাইলেন।',
          { s: 'নবীজি (সা.) বললেন: "আমি তোমাকে একটা উটনীর বাচ্চার ওপর চড়াব।"', q: true },
          { s: 'লোকটি অবাক: "উটনীর বাচ্চা দিয়ে আমি কী করব?!"', fx: 'boing' },
          { s: 'নবীজি (সা.) বললেন: "প্রত্যেক উটই তো কোনো না কোনো উটনীর বাচ্চা!"', fx: 'tada' },
      ] },
    { type: 'ref', kind: 'hadith', text: 'সাহাবিরা বললেন: হে আল্লাহর রাসূল, আপনি তো আমাদের সাথে রসিকতা করেন! তিনি বললেন: (হ্যাঁ, তবে) আমি সত্য ছাড়া কিছু বলি না।', src: 'তিরমিযী, হাদিস ১৯৯০' },
    { type: 'lesson', title: 'হাসুন, হাসান – সত্য দিয়ে', hi: [3], items: [
        ['smile', 'সত্য রসিকতা সুন্নাহ'],
        ['no', 'মানুষ হাসাতে মিথ্যা নয় (আবু দাউদ ৪৯৯০)'],
        ['heart', 'কাউকে ছোট করে মজা নয়'],
    ] },
    { type: 'end', line: 'যে বন্ধু সবাইকে হাসায়, তাকে পাঠান' },
] });

// 7 – Luqman's advice to his son (children)
ISL.video({ id: 7, slug: 'luqman-advice', name: 'লুকমানের উপদেশ', mood: 'noor', pal: PAL.emerald, kind: EDU, scenes: [
    { type: 'hook', q: 'এক জ্ঞানী বাবা|ছেলেকে ৬টা উপদেশ দিলেন', hi: [4, 5], sub: 'কুরআনে আছে, সূরা লুকমানে',
      cast: [{ who: 'abbu', x: -200, pose: 'hold', item: 'book' }, { who: 'ayan', x: 210, dir: -1, s: 1.25, pose: 'idle', emote: '?', et: 1.5 }] },
    { type: 'skit', bg: 'home', cast: [{ who: 'abbu', name: 'আব্বু', x: -220 }, { who: 'ayan', name: 'আয়ান', x: 230, dir: -1, s: 1.3 }],
      lines: [
          { w: 1, s: 'আব্বুউউউ! আমার খেলনা কোথায়???', p: 'cheer', e: '!', fx: 'boing' },
          { w: 0, s: 'আস্তে বাবা! এসো, জ্ঞানী লুকমানের উপদেশ শুনি।', p: 'hold', set: { 0: { item: 'book', pose: 'hold' } } },
      ] },
    { type: 'lesson', title: 'লুকমানের ৬ উপদেশ', hi: [1], items: [
        ['star', 'আল্লাহর সাথে কাউকে শরিক কোরো না'],
        ['heart', 'বাবা-মায়ের প্রতি কৃতজ্ঞ থাকো'],
        ['moon', 'নামাজ কায়েম করো'],
        ['hand', 'বিপদে ধৈর্য ধরো'],
        ['no', 'অহংকার করে হেঁটো না'],
        ['talk', 'গলার আওয়াজ নিচু রাখো'],
    ] },
    { type: 'ref', kind: 'quran', text: 'তোমার চলাফেরায় মধ্যপন্থা অবলম্বন করো এবং কণ্ঠস্বর নিচু রাখো। নিশ্চয়ই সবচেয়ে অপ্রীতিকর আওয়াজ হলো গাধার আওয়াজ।', src: 'সূরা লুকমান ৩১:১৯ (উপদেশগুলো ৩১:১৩–১৯)' },
    { type: 'skit', bg: 'home', cast: [{ who: 'abbu', name: 'আব্বু', x: -220 }, { who: 'ayan', name: 'আয়ান', x: 230, dir: -1, s: 1.3 }],
      lines: [
          { w: 1, s: '(ফিসফিস করে) আব্বু… আমি আর চিৎকার করব না।', p: 'idle', e: 'sparkle' },
          { w: 0, s: 'মাশাআল্লাহ! এই তো আমার সোনামণি।', p: 'laugh', e: 'heart', fx: 'heart' },
      ] },
    { type: 'end', line: 'বাচ্চাদের দেখান, সাথে বসে শিখুন' },
] });

// 8 – why a companion was called "father of the kitten" (Abu Hurairah, Tirmidhi 3840)
ISL.video({ id: 8, slug: 'father-of-the-kitten', name: 'বিড়ালের বাবা', mood: 'noor', pal: PAL.navy, kind: FUN, scenes: [
    { type: 'hook', q: 'একজন সাহাবির ডাকনাম|"ছোট্ট বিড়ালের বাবা"!', hi: [4, 5], sub: 'কেন? তিনি নিজেই বলেছেন',
      art: t => PPL.cat(0, 640, 1.3, t) },
    { type: 'story', bg: 'hills', badge: 'সত্য ঘটনা • তিরমিযী ৩৮৪০',
      art: (t, i, lt) => {
          if (i === 2) [[-300, 120], [-80, 170], [200, 110]].forEach(([x, y], k) => sheep(x, y, .8, t + k));
          if (i === 3) { W.tree(150, 230, 1.1, t); PPL.cat(150, -90 + Math.sin(t * 2) * 4, .6, t); DB.c.save(); DB.c.globalAlpha = .9; W.crescent(-300, -560, 50, '#fffbe0', '#ffd9a0'); DB.c.restore(); }
          else PPL.cat(i === 2 ? 330 : 0, 220, i === 2 ? .7 : 1.1, t);
          if (i === 1 || i === 4) DB.at(0, -560, DB.pop(t, t - lt + .4), 0, () => DB.pill('আবু হুরায়রা = বিড়ালছানার বাবা', 0, 0, 44, { bg: '#fff', color: '#8e4a2f' }));
      },
      lines: [
          'তাঁকে আমরা চিনি আবু হুরায়রা (রা.) নামে।',
          { s: '"আবু হুরায়রা" মানে – ছোট্ট বিড়ালের বাবা!', fx: 'sparkle' },
          'তিনি বলেছেন: আমি পরিবারের ছাগল চরাতাম, আর আমার একটা ছোট্ট বিড়াল ছিল।',
          'রাতে বিড়ালটাকে একটা গাছে রাখতাম, দিনে সাথে নিয়ে খেলতাম।',
          { s: 'তাই লোকেরা আমাকে ডাকত "আবু হুরায়রা"!', fx: 'tada' },
          'তিনিই সবচেয়ে বেশি হাদিস বর্ণনাকারী সাহাবি।',
      ] },
    { type: 'ref', kind: 'hadith', text: 'এক নারীকে একটি বিড়ালের কারণে শাস্তি দেওয়া হয়েছে। সে বিড়ালটিকে আটকে রেখেছিল, শেষে সেটি মারা যায়। সে তাকে খেতে-পান করতে দেয়নি, ছেড়েও দেয়নি যে সে পোকামাকড় খেয়ে বাঁচবে।', src: 'সহিহ বুখারি, হাদিস ৩৪৮২' },
    { type: 'lesson', title: 'প্রাণীর প্রতি দয়া', hi: [2], items: [
        ['heart', 'পোষা প্রাণীকে খাবার-পানি দিন'],
        ['no', 'কোনো প্রাণীকে কষ্ট দেবেন না'],
        ['smile', 'ছোটদের দয়া শেখান'],
    ] },
    { type: 'end', line: 'বিড়াল-প্রেমী বন্ধুকে পাঠান' },
] });

// 9 – your mother, your mother, your mother, then your father (Bukhari 5971)
ISL.video({ id: 9, slug: 'mother-three-times', name: 'মা, মা, মা, তারপর বাবা', mood: 'nahawand', pal: PAL.emerald, kind: EDU, scenes: [
    { type: 'hook', q: 'সবচেয়ে বেশি ভালো ব্যবহার|পাওয়ার হকদার কে?', hi: [5], sub: 'একই উত্তর তিনবার!',
      cast: [{ who: 'fahim', x: -200, pose: 'think', emote: '?' }, { who: 'nusrat', x: 220, dir: -1, s: 1.25, emote: '?', et: 1.3 }] },
    { type: 'skit', bg: 'home', cast: [{ who: 'fahim', name: 'ফাহিম', x: -220 }, { who: 'abbu', name: 'আব্বু', x: 240, dir: -1 }],
      lines: [
          { w: 0, s: 'আব্বু, আমাদের ভালো ব্যবহারের সবচেয়ে বেশি হকদার কে?', p: 'talk' },
          { w: 1, s: 'নবীজি (সা.)-কে ঠিক এই প্রশ্নটাই করা হয়েছিল। শোনো…', p: 'think', e: 'bulb' },
      ] },
    { type: 'story', bg: 'islamic', bgo: { pal: PAL.emerald, lanterns: false }, badge: 'হাদিস • সহিহ বুখারি ৫৯৭১',
      art: (t, i, lt) => { const cards = ['মা', 'মা', 'মা', 'বাবা'], n = Math.min(4, i);
          for (let k = 0; k < n; k++) { const p = DB.pop(t, t - lt - (i - 1 - k) * 99 + (k === i - 1 ? .2 : -1), .5), x = -330 + k * 220;
              DB.at(x, -260, Math.max(.01, p), 0, () => { DB.box(-90, -110, 180, 220, 34, k < 3 ? '#ff5c8a' : '#3a78a6', { shadow: 30 }); DB.txt(cards[k], 0, -10, 76, { color: '#fff', w: 900 }); DB.txt(K.bn(k + 1), 0, 70, 34, { color: 'rgba(255,255,255,.8)', w: 800 }); }); } },
      lines: [
          'একজন জিজ্ঞেস করলেন: আমার সদ্ব্যবহারের সবচেয়ে বেশি হকদার কে?',
          { s: 'নবীজি (সা.) বললেন: "তোমার মা।"', fx: 'ding' },
          { s: '"তারপর কে?" – "তোমার মা।"', fx: 'ding' },
          { s: '"তারপর কে?" – "তোমার মা।"', fx: 'ding' },
          { s: '"তারপর কে?" – "তোমার বাবা।"', fx: 'chime' },
      ] },
    { type: 'ref', kind: 'quran', text: 'তাদের কাউকে "উফ" পর্যন্ত বোলো না, তাদের ধমক দিয়ো না; বরং তাদের সাথে সম্মান দিয়ে কথা বলো।', src: 'সূরা বনী ইসরাঈল ১৭:২৩' },
    { type: 'skit', bg: 'home', cast: [{ who: 'fahim', name: 'ফাহিম', x: -200, pose: 'give', item: 'medicine' }, { who: 'ammu', name: 'আম্মু', x: 230, dir: -1 }],
      lines: [
          { w: 0, s: 'আম্মু, আপনার ওষুধ আর পানি।', p: 'give' },
          { w: 1, s: 'আল্লাহ তোমাকে ভালো রাখুন, বাবা।', p: 'dua', e: 'heart', fx: 'heart' },
      ] },
    { type: 'lesson', title: 'মা-বাবার জন্য', hi: [0], items: [
        ['heart', 'মায়ের সেবা আগে, সবসময়'],
        ['talk', 'বাবা-মায়ের সাথে নরম সুরে কথা'],
        ['hand', 'দোয়া: রাব্বির হামহুমা কামা রাব্বায়ানি সগিরা (১৭:২৪)'],
    ] },
    { type: 'end', line: 'মাকে আজই একবার ফোন করুন' },
] });

// 10 – a smile is charity (men)
ISL.video({ id: 10, slug: 'smile-is-charity', name: 'হাসিও সদকা', mood: 'bahja', pal: PAL.ocean, kind: FUN, scenes: [
    { type: 'hook', q: 'টাকা ছাড়াই|সদকা দেওয়া যায়?', hi: [2], sub: 'মাত্র এক সেকেন্ডে!',
      cast: [{ who: 'tanvir', x: -220, pose: 'hips', emote: 'cloud' }, { who: 'sakib', x: 230, dir: -1, pose: 'wave', emote: 'sparkle', et: 1.2 }] },
    { type: 'skit', bg: 'street', cast: [{ who: 'tanvir', name: 'তানভীর', x: -230, emote: 'cloud' }, { who: 'sakib', name: 'সাকিব', x: 240, dir: -1 }],
      lines: [
          { w: 1, s: 'আসসালামু আলাইকুম, তানভীর ভাই!', p: 'wave' },
          { w: 0, s: 'ওয়ালাইকুম আসসালাম… হুম।', p: 'hips' },
          { w: 1, s: 'ভাই, একটু হাসেন! হাসিও তো সদকা!', p: 'point', e: 'sparkle' },
          { w: 0, s: 'হাসলে সদকা? কে বলেছে?', p: 'shrug', e: '?' },
      ] },
    { type: 'ref', kind: 'hadith', text: 'তোমার ভাইয়ের সামনে তোমার হাসিমুখ তোমার জন্য সদকা।', src: 'তিরমিযী, হাদিস ১৯৫৬' },
    { type: 'skit', bg: 'street', cast: [{ who: 'tanvir', name: 'তানভীর', x: -230 }, { who: 'sakib', name: 'সাকিব', x: 240, dir: -1 }],
      lines: [
          { w: 0, s: 'আচ্ছা… এই নিন, হাসি! হি… হি…', p: 'cheer', e: '!?', fx: 'boing' },
          { w: 1, s: 'ভাই, এটা হাসি, না ভয় দেখানো?', p: 'laugh', e: 'haha' },
          { w: 0, s: 'হা হা হা! আচ্ছা, এবার সত্যিই হাসলাম।', p: 'laugh', e: 'sparkle', set: { 0: { emote: null } } },
          { w: 1, s: 'মাশাআল্লাহ! সদকা কবুল হোক!', p: 'dua', e: 'heart', fx: 'tada' },
      ] },
    { type: 'lesson', title: 'এক সেকেন্ডের সদকা', hi: [0, 1], items: [
        ['smile', 'হাসিমুখে কথা বলুন'],
        ['talk', 'আগে সালাম দিন'],
        ['heart', 'ছোট্ট ভালো কাজও সদকা'],
    ] },
    { type: 'end', line: 'গোমড়ামুখো বন্ধুকে পাঠান!' },
] });

// ---- more small drawings ----
function lerpX(p) { return DB.lerp(700, 140, p); }
function sheep(x, y, s, t) {
    DB.at(x, y + Math.abs(Math.sin(t * 3)) * -6, s, 0, () => {
        const { circle, box } = DB;
        [-50, -20, 20, 50].forEach(lx => box(lx - 8, 20, 16, 60, 8, '#4a3b33'));
        [[-50, 0], [-20, -24], [20, -24], [50, 0], [0, 10], [-30, 20], [30, 20]].forEach(([cx, cy]) => circle(cx, cy, 36, '#fbf7ef'));
        circle(80, -20, 30, '#4a3b33'); circle(70, -28, 12, '#fbf7ef');
    });
}
/** The gate of Paradise: closed, then it opens with light (o = 0..2). */
function gate(t, o) {
    const c = DB.c, open = Math.min(1, o), { box, circle } = DB;
    const glow = c.createRadialGradient(0, -60, 0, 0, -60, 420); glow.addColorStop(0, `rgba(255,240,180,${.25 + open * .6})`); glow.addColorStop(1, 'rgba(255,240,180,0)');
    c.fillStyle = glow; c.fillRect(-520, -520, 1040, 920);
    c.save(); W.arch(0, -40, 460, 620); c.fillStyle = '#fff6d8'; c.fill(); c.restore();
    if (open > 0) { c.save(); W.arch(0, -40, 440, 600); c.clip();
        for (let k = 0; k < 12; k++) { const a = k / 12 * Math.PI * 2 + t * .2; c.globalAlpha = .25 * open; c.fillStyle = '#ffe9a8'; c.beginPath(); c.moveTo(0, -60); c.lineTo(Math.cos(a) * 600, -60 + Math.sin(a) * 600); c.lineTo(Math.cos(a + .12) * 600, -60 + Math.sin(a + .12) * 600); c.closePath(); c.fill(); }
        c.globalAlpha = 1; [[-120, 160, '#8fd17a'], [120, 170, '#74c069']].forEach(([x, y, col]) => circle(x, y, 120, col)); for (let k = 0; k < 8; k++) circle(-160 + k * 46, 150 + (k % 2) * 30, 10, ['#ff6b81', '#ffd166', '#fff'][k % 3]);
        c.restore(); }
    [-1, 1].forEach(side => { c.save(); c.translate(side * 220, 0); c.scale(1 - open * .85, 1);
        box(side > 0 ? -220 : 0, -320, 220, 580, 12, '#c9962f'); for (let r = 0; r < 4; r++) PPL.star8((side > 0 ? -110 : 110), -220 + r * 140, 34, null, '#fff3c4'); c.restore(); });
    c.save(); W.arch(0, -40, 470, 630); c.strokeStyle = '#e8b64c'; c.lineWidth = 16; c.stroke(); c.restore();
    if (o >= 1) PPL.emote('sparkle', 0, -400, 1, t);
}
