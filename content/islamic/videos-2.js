'use strict';
/* Islamic shorts 11–20 (see videos-1.js for the rules). */

// 11 – Musa (as) asked for his brother as his helper; don't cut family ties (brothers)
ISL.video({ id: 11, slug: 'my-brother-my-strength', name: 'ভাই আমার শক্তি', mood: 'kurd', pal: PAL.navy, kind: EDU, scenes: [
    { type: 'hook', q: 'মুসা (আ.) আল্লাহর কাছে|সাহায্যকারী হিসেবে কাকে চাইলেন?', hi: [6], sub: 'উত্তর: নিজের ভাইকে!',
      cast: [{ who: 'rashed', x: -200, pose: 'think', emote: '?' }, { who: 'tanvir', x: 210, dir: -1, emote: '?', et: 1.3 }] },
    { type: 'ref', kind: 'quran', text: 'আর আমার পরিবার থেকে আমার জন্য একজন সাহায্যকারী করে দিন – আমার ভাই হারুনকে। তার মাধ্যমে আমার শক্তি দৃঢ় করুন এবং তাকে আমার কাজে শরিক করুন।', src: 'সূরা ত্বহা ২০:২৯–৩২' },
    { type: 'skit', bg: 'street', cast: [{ who: 'rashed', name: 'রাশেদ', x: -300, dir: -1, emote: 'cloud' }, { who: 'tanvir', name: 'বড় ভাই', x: 300, emote: 'cloud' }],
      lines: [
          { w: -1, s: 'দুই ভাই। ছোট্ট এক টুকরো জমি নিয়ে ঝগড়া… ছয় মাস কথা বন্ধ।', label: 'ঘটনা' },
          { w: 0, s: 'ভাইয়া… আসসালামু আলাইকুম।', set: { 0: { dir: 1, emote: null } } },
          { w: 1, s: 'ওয়ালাইকুম আসসালাম!', set: { 1: { dir: -1, emote: null } }, e: '!' },
          { w: 0, s: 'ভুল হয়ে থাকলে মাফ করে দিও।', p: 'dua' },
          { w: 1, s: 'আমিও দুঃখিত রে ভাই! জমির চেয়ে তুই অনেক দামি।', p: 'hug', set: { 0: { x: -95, pose: 'hug' }, 1: { x: 95, pose: 'hug' } }, e: 'heart', fx: 'heart' },
      ] },
    { type: 'ref', kind: 'hadith', text: 'আত্মীয়তার সম্পর্ক ছিন্নকারী জান্নাতে প্রবেশ করবে না।', src: 'সহিহ বুখারি, হাদিস ৫৯৮৪' },
    { type: 'lesson', title: 'ভাই মানে শক্তি', hi: [2], items: [
        ['hand', 'ভাইয়ের হাত ছাড়বেন না'],
        ['talk', 'রাগ ভাঙাতে আগে আপনিই ফোন করুন'],
        ['heart', 'সম্পদের চেয়ে সম্পর্ক বড়'],
    ] },
    { type: 'end', line: 'আপনার ভাইকে পাঠিয়ে দিন' },
] });

// 12 – the Prophet (sa) helped at home (husband and wife)
ISL.video({ id: 12, slug: 'husband-in-the-kitchen', name: 'রান্নাঘরে স্বামী', mood: 'kurd', pal: PAL.maroon, kind: FUN, scenes: [
    { type: 'hook', q: 'নবীজি (সা.) ঘরে থাকলে|কী করতেন?', hi: [4, 5], sub: 'আয়েশা (রা.)-এর উত্তর শুনুন',
      cast: [{ who: 'rashed', x: -200, pose: 'hold', item: 'pan' }, { who: 'sumaiya', x: 220, dir: -1, pose: 'shrug', emote: '?', et: 1.3 }] },
    { type: 'ref', kind: 'hadith', text: 'আয়েশা (রা.)-কে জিজ্ঞেস করা হলো, নবীজি (সা.) ঘরে কী করতেন? তিনি বললেন: তিনি পরিবারের কাজে সহযোগিতা করতেন, আর নামাজের সময় হলে নামাজে চলে যেতেন।', src: 'সহিহ বুখারি, হাদিস ৬৭৬' },
    { type: 'skit', bg: 'kitchen', bgo: { flame: true }, cast: [{ who: 'rashed', name: 'রাশেদ', x: -200 }, { who: 'sumaiya', name: 'সুমাইয়া', x: 250, dir: -1 }],
      lines: [
          { w: 0, s: 'আজ রুটি আমি বানাব! তুমি একটু বিশ্রাম নাও।', p: 'cheer', e: 'sparkle' },
          { w: 1, s: 'সত্যি? মাশাআল্লাহ!', e: 'heart', d: 2 },
          { w: -1, s: 'দশ মিনিট পর…', label: 'তারপর', set: { 0: { item: 'pan', pose: 'hold' } }, d: 1.8 },
          { w: 0, s: 'রুটিটা… একটু বেশি কালো হয়ে গেছে।', p: 'hold', e: 'smoke', fx: 'oops' },
          { w: 1, s: 'হা হা! কাল থেকে তুমি সবজি কাটবে, রুটি আমি বানাব।', p: 'laugh', e: 'haha' },
          { w: 0, s: 'ঠিক আছে! সংসার তো দুজনের।', p: 'cheer', e: 'heart', fx: 'tada', set: { 0: { item: null } } },
      ] },
    { type: 'lesson', title: 'ঘরের কাজ, দুজনের কাজ', hi: [0, 1], items: [
        ['hand', 'ঘরের কাজে হাত লাগানো সুন্নাহ'],
        ['smile', 'ভুল হলে হাসুন, রাগ নয়'],
        ['heart', 'একসাথে কাজে ভালোবাসা বাড়ে'],
    ] },
    { type: 'end', line: 'স্বামীকে পাঠান… রুটি নিয়ে সাবধান!' },
] });

// 13 – be kind to the young, respect the old (brother and sister)
ISL.video({ id: 13, slug: 'kind-to-little-sister', name: 'ছোটদের স্নেহ', mood: 'hijaz', pal: PAL.plum, kind: EDU, scenes: [
    { type: 'hook', q: 'বড় ভাই হয়ে|ছোট বোনকে বকা দেন?', hi: [5], sub: 'এই হাদিসটা জেনে রাখুন',
      cast: [{ who: 'fahim', x: -180, pose: 'hips', emote: 'anger' }, { who: 'nusrat', x: 200, dir: -1, s: 1.3, pose: 'cry' }] },
    { type: 'skit', bg: 'home', cast: [{ who: 'fahim', name: 'ফাহিম', x: -300, pose: 'phone', item: 'phone' }, { who: 'nusrat', name: 'নুসরাত', x: -10, s: 1.3, dir: -1 }, { who: 'dadi', name: 'দাদি', x: 330, dir: -1, item: 'cane' }],
      lines: [
          { w: 1, s: 'ভাইয়া, আমাকে একটু খেলতে দেবে?', p: 'talk' },
          { w: 0, s: 'যা এখান থেকে! আমার ফোনে হাত দিবি না!', p: 'hips', e: 'anger', fx: 'oops' },
          { w: 1, s: 'ভাইয়া সবসময় বকে…', p: 'cry', e: 'cloud' },
          { w: 2, s: 'ফাহিম! এভাবে বলে না দাদুভাই।', p: 'point' },
      ] },
    { type: 'ref', kind: 'hadith', text: 'যে আমাদের ছোটদের স্নেহ করে না এবং বড়দের সম্মান করে না, সে আমাদের দলভুক্ত নয়।', src: 'তিরমিযী ও আবু দাউদ' },
    { type: 'skit', bg: 'home', cast: [{ who: 'fahim', name: 'ফাহিম', x: -230 }, { who: 'nusrat', name: 'নুসরাত', x: 20, s: 1.3, dir: -1 }, { who: 'dadi', name: 'দাদি', x: 340, dir: -1, item: 'cane' }],
      lines: [
          { w: 0, s: 'মাফ করে দে বোন! এই নে, তোর প্রিয় চকলেট।', p: 'give', set: { 0: { item: 'choco' } }, e: 'heart' },
          { w: 1, s: 'ধন্যবাদ ভাইয়া! তুমি সবচেয়ে ভালো!', p: 'cheer', e: 'heart', fx: 'heart' },
          { w: 2, s: 'মাশাআল্লাহ! এই তো ভাইবোনের ভালোবাসা।', p: 'dua', e: 'sparkle' },
      ] },
    { type: 'lesson', title: 'ছোটকে স্নেহ, বড়কে সম্মান', hi: [0, 2], items: [
        ['heart', 'ছোটদের সাথে নরম ব্যবহার করুন'],
        ['star', 'বড়দের কথা মন দিয়ে শুনুন'],
        ['smile', 'ভুল হলে মাফ চাইতে লজ্জা নেই'],
    ] },
    { type: 'end', line: 'ভাই বা বোনকে পাঠিয়ে দিন' },
] });

// 14 – "O Abu Umair, what did the little bird do?" (Bukhari 6129)
ISL.video({ id: 14, slug: 'abu-umair-and-the-bird', name: 'আবু উমাইরের পাখি', mood: 'noor', pal: PAL.emerald, kind: FUN, scenes: [
    { type: 'hook', q: 'নবীজি (সা.) এক বাচ্চার|ছোট্ট পাখির খোঁজ নিতেন!', hi: [4, 5], sub: 'কী বলে ডাকতেন, জানেন?',
      art: t => PPL.bird(0, 560, 1.6, t) },
    { type: 'story', bg: 'garden', badge: 'সত্য ঘটনা • সহিহ বুখারি ৬১২৯',
      art: (t, i, lt) => {
          PPL.bird(Math.sin(t * .8) * 180, 120, 1.4, t);
          if (i === 3 || i === 4) PPL.emote('music', 150, -80, DB.pop(t, t - lt + .3), t);
          if (i === 5) PPL.emote('heart', 0, -120, DB.pop(t, t - lt + .3), t);
          if (i === 3) DB.at(0, -520, DB.pop(t, t - lt + .4), 0, () => { DB.box(-420, -70, 840, 140, 40, '#fff', { shadow: 20 }); DB.txt('يا أبا عمير، ما فعل النغير؟', 0, 4, 54, { color: '#1f5f57', w: 700, f: "'Segoe UI','Arial'" }); });
      },
      lines: [
          'সাহাবি আনাস (রা.)-এর একটা ছোট ভাই ছিল – আবু উমাইর।',
          { s: 'তার একটা ছোট্ট পাখি ছিল, নাম "নুগাইর"।', fx: 'sparkle' },
          'নবীজি (সা.) তাকে দেখলেই মজা করে ছন্দ মিলিয়ে বলতেন:',
          { s: '"ইয়া আবা উমাইর, মা ফাআলান নুগাইর?"', fx: 'tada', q: true },
          'মানে: ও আবু উমাইর, কী করল তোমার নুগাইর?',
          'এত বড় মানুষ, অথচ ছোট্ট বাচ্চার ছোট্ট পাখিরও খোঁজ রাখতেন!',
      ] },
    { type: 'ref', kind: 'hadith', text: 'আনাস (রা.) বলেন: নবীজি (সা.) আমাদের সাথে মিশতেন, এমনকি আমার ছোট ভাইকে বলতেন: ও আবু উমাইর, কী করল নুগাইর?', src: 'সহিহ বুখারি, হাদিস ৬১২৯' },
    { type: 'lesson', title: 'বাচ্চাদের মন জয় করুন', hi: [0], items: [
        ['smile', 'বাচ্চাদের সাথে মজা করুন'],
        ['heart', 'তাদের ছোট্ট জিনিসেরও খোঁজ নিন'],
        ['star', 'আদরের ডাকনামে ডাকুন'],
    ] },
    { type: 'end', line: 'বাবা-মায়েদের পাঠিয়ে দিন' },
] });

// 15 – look at those below you (women)
ISL.video({ id: 15, slug: 'look-at-those-below', name: 'নিচের দিকে তাকাও', mood: 'kurd', pal: PAL.maroon, kind: EDU, scenes: [
    { type: 'hook', q: 'পাশের বাসার ভাবির|নতুন গয়না দেখে মন খারাপ?', hi: [6, 7], sub: 'এক হাদিসেই সমাধান',
      cast: [{ who: 'shirin', x: -200, pose: 'hold', item: 'jewel', emote: 'sparkle' }, { who: 'rumana', x: 220, dir: -1, emote: 'green', et: 1.4 }] },
    { type: 'skit', bg: 'home', cast: [{ who: 'shirin', name: 'শিরিন', x: -230 }, { who: 'rumana', name: 'রুমানা', x: 240, dir: -1 }],
      lines: [
          { w: 0, s: 'দেখো, নতুন গলার হার! আমার স্বামী দিয়েছেন।', p: 'hold', set: { 0: { item: 'jewel', pose: 'hold' } }, e: 'sparkle' },
          { w: 1, s: 'বাহ… (মনে মনে: আমার তো এমন কিছুই নেই…)', p: 'sad', e: 'green' },
          { w: -1, s: 'মনে হিংসা জাগছে? একটু থামুন…', label: 'ভাবুন', fx: 'boing' },
      ] },
    { type: 'ref', kind: 'hadith', text: 'তোমাদের চেয়ে যে নিচে, তার দিকে তাকাও; যে ওপরে, তার দিকে তাকিয়ো না। আল্লাহর দেওয়া নিয়ামতকে তুচ্ছ মনে না করার জন্য এটাই বেশি উপযোগী।', src: 'সহিহ মুসলিম, হাদিস ২৯৬৩' },
    { type: 'skit', bg: 'home', cast: [{ who: 'shirin', name: 'শিরিন', x: -230, item: 'jewel', pose: 'hold' }, { who: 'rumana', name: 'রুমানা', x: 240, dir: -1 }],
      lines: [
          { w: 1, s: 'মাশাআল্লাহ, খুব সুন্দর! আল্লাহ বরকত দিন।', e: 'heart' },
          { w: 1, s: 'আলহামদুলিল্লাহ, আল্লাহ আমাকেও অনেক দিয়েছেন।', p: 'dua', e: 'sparkle' },
          { w: 0, s: 'আমিন! চলো, দুজনেই শোকর করি।', p: 'cheer', e: 'heart', fx: 'heart' },
      ] },
    { type: 'lesson', title: 'হিংসা নয়, শোকর', hi: [2], items: [
        ['moon', 'যার কম আছে, তার দিকে তাকান'],
        ['heart', 'অন্যের ভালো দেখলে বরকতের দোয়া করুন'],
        ['hand', 'যা আছে তার জন্য আলহামদুলিল্লাহ'],
    ] },
    { type: 'end', line: 'বোন বা বান্ধবীকে পাঠিয়ে দিন' },
] });

// 16 – the better of the two is the one who greets first (men)
ISL.video({ id: 16, slug: 'who-greets-first', name: 'আগে সালাম কে দেবে', mood: 'bahja', pal: PAL.navy, kind: FUN, scenes: [
    { type: 'hook', q: 'দুই বন্ধু রাগ করে আছে…|আগে সালাম দেবে কে?', hi: [5, 6], sub: 'শেষটা দেখে হাসবেন',
      cast: [{ who: 'tanvir', x: -220, dir: -1, pose: 'hips', emote: 'anger' }, { who: 'sakib', x: 220, pose: 'hips', emote: 'anger', et: 1.2 }] },
    { type: 'skit', bg: 'street', cast: [{ who: 'tanvir', name: 'তানভীর', x: -280 }, { who: 'sakib', name: 'সাকিব', x: 280, dir: -1 }],
      lines: [
          { w: -1, s: 'রাস্তায় দেখা, কিন্তু কেউ কথা বলে না…', label: 'ঘটনা' },
          { w: 0, s: 'হুঁহ!', p: 'hips', e: 'anger', set: { 0: { dir: -1 } }, d: 1.6, fx: 'swish' },
          { w: 1, s: 'হুঁহ!', p: 'hips', e: 'anger', set: { 1: { dir: 1 } }, d: 1.6, fx: 'swish' },
          { w: -1, s: 'এভাবে তিন দিন পার হয়ে গেল…', label: 'তারপর', fx: 'boing' },
      ] },
    { type: 'ref', kind: 'hadith', text: 'কোনো মুসলমানের জন্য তার ভাইয়ের সাথে তিন দিনের বেশি সম্পর্ক ছিন্ন রাখা বৈধ নয় – দেখা হলে একজন এদিকে, আরেকজন ওদিকে মুখ ফিরিয়ে নেয়। তাদের মধ্যে উত্তম সে, যে আগে সালাম দেয়।', src: 'সহিহ বুখারি, হাদিস ৬০৭৭' },
    { type: 'skit', bg: 'street', cast: [{ who: 'tanvir', name: 'তানভীর', x: -300, dir: -1 }, { who: 'sakib', name: 'সাকিব', x: 300 }],
      lines: [
          { w: -1, s: 'দুজনেই হাদিসটা শুনল… তারপর দৌড়!', label: 'তারপর', set: { 0: { dir: 1, x: -110 }, 1: { dir: -1, x: 110 } }, d: 2.2 },
          { w: 0, s: 'আসসালামু আলাইকুম!', p: 'wave', d: 1.4 },
          { w: 1, s: 'আসসালামু আলাইকুম!', p: 'wave', d: 1.4 },
          { w: -1, s: 'দুজনেই একসাথে বলে ফেলল!', label: 'হা হা', fx: 'boing', em: { 0: '!', 1: '!' } },
          { w: 0, s: 'হা হা! চল, আর রাগ নয়।', p: 'hug', set: { 0: { x: -90, pose: 'hug' }, 1: { x: 90, pose: 'hug' } }, e: 'heart', fx: 'heart' },
      ] },
    { type: 'lesson', title: 'রাগ ভাঙান সালাম দিয়ে', hi: [2], items: [
        ['talk', 'আগে সালাম দিন, আপনিই উত্তম'],
        ['no', 'তিন দিনের বেশি কথা বন্ধ নয়'],
        ['heart', 'বন্ধুত্ব টিকিয়ে রাখুন'],
    ] },
    { type: 'end', line: 'যার সাথে রাগ, তাকেই পাঠান!' },
] });

// 17 – when two are alone, the third is Shaytan (boy and girl)
ISL.video({ id: 17, slug: 'the-third-one', name: 'তৃতীয়জন', mood: 'nahawand', pal: PAL.plum, kind: EDU, scenes: [
    { type: 'hook', q: 'বিয়ের আগে দুজন একা দেখা করলে|তৃতীয়জন কে থাকে?', hi: [6], sub: 'উত্তরটা জানা খুব জরুরি',
      cast: [{ who: 'mehjabin', x: 0, pose: 'phone', item: 'phone', emote: '?', et: 1.6 }] },
    { type: 'skit', bg: 'home', bgo: { night: true, sofa: false }, cast: [], bubbleY: 620, lead: 3.4,
      extra: t => W.chat(t, [['l', 'আসসালামু আলাইকুম', .4], ['l', 'কাল পার্কে একা দেখা করবে?', 1.4], ['l', 'কেউ জানবে না…', 2.4]], { name: 'সহপাঠী', y: -150, scale: .9 }),
      lines: [
          { w: -1, s: 'মেহজাবিন একটু থামল। "কেউ জানবে না" – সত্যিই কি তাই?', label: 'ভাবুন', fx: 'oops' },
      ] },
    { type: 'ref', kind: 'hadith', text: 'কোনো পুরুষ কোনো (মাহরাম নয় এমন) নারীর সাথে নির্জনে থাকলে, তাদের তৃতীয়জন হয় শয়তান।', src: 'তিরমিযী, হাদিস ২১৬৫' },
    { type: 'skit', bg: 'home', bgo: { night: true }, cast: [{ who: 'mehjabin', name: 'মেহজাবিন', x: 0, pose: 'phone', item: 'phone' }],
      lines: [
          { w: 0, s: 'না। সত্যিই পছন্দ করলে আমার বাবার সাথে কথা বলুন।', p: 'phone', e: 'sparkle' },
          { w: -1, s: 'সাহসী আর সঠিক উত্তর!', label: 'মাশাআল্লাহ', fx: 'tada' },
      ] },
    { type: 'ref', kind: 'quran', text: 'মুমিন পুরুষদের বলুন, তারা যেন দৃষ্টি সংযত রাখে… আর মুমিন নারীদের বলুন, তারা যেন দৃষ্টি সংযত রাখে…', src: 'সূরা নূর ২৪:৩০–৩১' },
    { type: 'lesson', title: 'নিজেকে নিরাপদ রাখুন', hi: [0], items: [
        ['no', 'বিয়ের আগে একা দেখা নয়'],
        ['moon', 'দৃষ্টি সংযত রাখুন'],
        ['hand', 'পছন্দ হলে অভিভাবকের মাধ্যমে প্রস্তাব'],
    ] },
    { type: 'end', line: 'ছোট ভাই-বোনদের পাঠিয়ে দিন' },
] });

// 18 – "Do not get angry" (brother and sister fight over the remote)
ISL.video({ id: 18, slug: 'do-not-get-angry', name: 'রাগ কোরো না', mood: 'hijaz', pal: PAL.ocean, kind: FUN, scenes: [
    { type: 'hook', q: 'রিমোট নিয়ে|ভাইবোনের যুদ্ধ!', hi: [3], sub: 'নবীজি (সা.)-এর ছোট্ট একটা উপদেশ',
      cast: [{ who: 'ayan', x: -150, s: 1.3, pose: 'pull', item: 'remote', emote: 'anger' }, { who: 'nusrat', x: 150, dir: -1, s: 1.3, pose: 'pull', emote: 'steam', et: 1.1 }] },
    { type: 'skit', bg: 'home', cast: [{ who: 'ayan', name: 'আয়ান', x: -150, s: 1.3, pose: 'pull', item: 'remote' }, { who: 'nusrat', name: 'নুসরাত', x: 150, s: 1.3, dir: -1, pose: 'pull' }, { who: 'dadi', name: 'দাদি', x: 760, dir: -1 }],
      lines: [
          { w: 0, s: 'রিমোট দে! আমি কার্টুন দেখব!', p: 'pull', e: 'anger', fx: 'boing' },
          { w: 1, s: 'না! আমি আগে নিয়েছি!', p: 'pull', e: 'steam' },
          { w: -1, s: 'টানাটানি… চিৎকার… রাগে মুখ লাল!', label: 'তারপর', em: { 0: 'steam', 1: 'anger' }, fx: 'boing' },
      ] },
    { type: 'ref', kind: 'hadith', ar: 'لا تغضب', text: 'এক ব্যক্তি বললেন: আমাকে উপদেশ দিন। নবীজি (সা.) বললেন: রাগ কোরো না। লোকটি কয়েকবার একই কথা চাইলেন, প্রতিবারই তিনি বললেন: রাগ কোরো না।', src: 'সহিহ বুখারি, হাদিস ৬১১৬' },
    { type: 'ref', kind: 'hadith', text: 'কুস্তিতে জেতা ব্যক্তি বীর নয়; প্রকৃত বীর সে, যে রাগের সময় নিজেকে নিয়ন্ত্রণ করে।', src: 'সহিহ বুখারি, হাদিস ৬১১৪' },
    { type: 'skit', bg: 'home', cast: [{ who: 'ayan', name: 'আয়ান', x: -170, s: 1.3, item: 'remote' }, { who: 'nusrat', name: 'নুসরাত', x: 120, s: 1.3, dir: -1 }, { who: 'dadi', name: 'দাদি', x: 760, dir: -1 }],
      lines: [
          { w: 0, s: 'নে বোন, তুই আগে দেখ।', p: 'give', e: 'sparkle' },
          { w: 1, s: 'না ভাইয়া, চলো একসাথে দেখি!', p: 'cheer', e: 'heart', fx: 'heart' },
          { w: -1, s: 'ঠিক তখনই…', label: 'হঠাৎ', set: { 2: { x: 360 } }, d: 1.8 },
          { w: 2, s: 'এখন খবরের সময়! রিমোট আমার।', p: 'hold', set: { 2: { item: 'remote', pose: 'hold' }, 0: { item: null } }, e: 'sparkle', fx: 'boing' },
          { w: 0, s: 'দাদু!!!', p: 'face', em: { 1: 'haha' }, e: '!?', d: 1.8 },
      ] },
    { type: 'lesson', title: 'রাগ জয় করাই বীরত্ব', hi: [3], items: [
        ['talk', 'রাগ হলে চুপ থাকুন, বসে পড়ুন'],
        ['hand', 'ছাড় দিন – মন জিতে যাবেন'],
        ['heart', 'ভাইবোন মানেই ভাগাভাগি'],
    ] },
    { type: 'end', line: 'ঝগড়ুটে ভাই-বোনকে পাঠান!' },
] });

// 19 – truth leads to goodness (a child)
ISL.video({ id: 19, slug: 'the-broken-glass', name: 'ভাঙা গ্লাস', mood: 'noor', pal: PAL.emerald, kind: EDU, scenes: [
    { type: 'hook', q: 'গ্লাস ভেঙে গেছে!|লুকাবে, নাকি সত্যি বলবে?', hi: [5, 6], sub: 'ছোট্ট মরিয়মের সিদ্ধান্ত',
      cast: [{ who: 'maryam', x: 0, s: 1.4, pose: 'face', emote: '!' }] },
    { type: 'skit', bg: 'kitchen', cast: [{ who: 'maryam', name: 'মরিয়ম', x: -120, s: 1.4, item: 'glass', pose: 'hold' }, { who: 'ammu', name: 'আম্মু', x: 800, dir: -1 }],
      front: (t, d) => shards(t, .6, -60),
      lines: [
          { w: 0, s: 'ইয়া আল্লাহ! গ্লাসটা হাত থেকে পড়ে গেল!', p: 'face', e: '!', fx: [['crash', .1]], set: { 0: { item: null } } },
          { w: 0, s: 'আম্মু তো দেখেনি… লুকিয়ে ফেলি?', p: 'think', e: '?' },
          { w: -1, s: 'একদিকে বকা খাওয়ার ভয়, অন্যদিকে সত্য…', label: 'ভাবুন' },
          { w: 1, s: 'কী হয়েছে মা? কিসের শব্দ হলো?', set: { 1: { x: 250 } }, d: 2.8 },
          { w: 0, s: 'আম্মু, আমি গ্লাস ভেঙে ফেলেছি… মাফ করে দাও।', p: 'sad', e: 'cloud' },
          { w: 1, s: 'সত্যি বলেছ, আমি খুব খুশি! তোমার হাতে লাগেনি তো?', p: 'hug', e: 'heart', fx: 'heart' },
      ] },
    { type: 'ref', kind: 'hadith', text: 'সত্য মানুষকে নেকির পথ দেখায়, আর নেকি জান্নাতের পথ দেখায়। মিথ্যা পাপের পথ দেখায়, আর পাপ জাহান্নামের পথ দেখায়।', src: 'সহিহ বুখারি, হাদিস ৬০৯৪' },
    { type: 'lesson', title: 'সত্যই সাহস', hi: [0], items: [
        ['check', 'ভুল হলে সত্যি বলুন'],
        ['heart', 'সত্যবাদীকে সবাই ভালোবাসে'],
        ['star', 'বাচ্চা সত্যি বললে আগে প্রশংসা করুন'],
    ] },
    { type: 'end', line: 'বাচ্চাদের দেখান' },
] });

// 20 – what to say when someone sneezes (the family)
ISL.video({ id: 20, slug: 'sneeze-chain', name: 'হাঁচির চেইন', mood: 'bahja', pal: PAL.navy, kind: FUN, scenes: [
    { type: 'hook', q: 'হাঁচি দিলে কী বলবেন?|শুনলে কী বলবেন?', hi: [1], sub: 'তিনটা ছোট্ট বাক্য, অনেক বরকত',
      cast: [{ who: 'abbu', x: -200, pose: 'face', emote: '!' }, { who: 'ayan', x: 200, dir: -1, s: 1.3, emote: '?', et: 1.3 }] },
    { type: 'skit', bg: 'home', bgo: { sofa: false },
      cast: [{ who: 'abbu', name: 'আব্বু', x: -360, s: 1.05 }, { who: 'ayan', name: 'আয়ান', x: -120, s: 1.2 }, { who: 'maryam', name: 'মরিয়ম', x: 120, s: 1.2, dir: -1 }, { who: 'dadi', name: 'দাদি', x: 370, s: 1.05, dir: -1 }],
      front: (t, d) => PPL.cat(40, 770, .8, t),
      lines: [
          { w: 0, s: 'হাঁচ্চু!', p: 'face', e: '!', fx: 'sneeze', d: 1.4 },
          { w: 0, s: 'আলহামদুলিল্লাহ!', p: 'dua', d: 1.9 },
          { w: 1, s: 'ইয়ারহামুকাল্লাহ!', p: 'talk', d: 2 },
          { w: 0, s: 'ইয়াহদীকুমুল্লাহু ওয়া ইউসলিহু বালাকুম!', p: 'dua', e: 'heart', d: 3 },
          { w: 3, s: 'হাঁচ্চু!', p: 'face', fx: 'sneeze', d: 1.3 },
          { w: 2, s: 'হাঁচ্চু!', p: 'face', fx: 'sneeze', d: 1.3 },
          { w: 1, s: 'আজ সবার হাঁচি পাচ্ছে নাকি?!', p: 'shrug', e: '!?' },
          { w: -1, s: 'বিড়াল: হাঁচ্চু!', label: 'হঠাৎ', fx: 'sneeze', em: { 0: '!', 1: '!', 2: '!', 3: '!' }, d: 2 },
          { w: 2, s: 'এবার বিড়ালের জন্য কী বলব?!', p: 'shrug', e: '?' },
          { w: 3, s: 'হা হা হা! আগে মানুষের জন্যটা শিখে নাও।', p: 'laugh', e: 'haha', fx: 'boing' },
      ] },
    { type: 'ref', kind: 'hadith', text: 'তোমাদের কেউ হাঁচি দিলে বলবে "আলহামদুলিল্লাহ"। তার ভাই বা সাথী বলবে "ইয়ারহামুকাল্লাহ"। তখন সে বলবে "ইয়াহদীকুমুল্লাহু ওয়া ইউসলিহু বালাকুম"।', src: 'সহিহ বুখারি, হাদিস ৬২২৪' },
    { type: 'lesson', title: 'হাঁচির তিন বাক্য', hi: [0], items: [
        ['n1', 'হাঁচি দিলে: আলহামদুলিল্লাহ (সব প্রশংসা আল্লাহর)'],
        ['n2', 'যে শুনবে: ইয়ারহামুকাল্লাহ (আল্লাহ আপনাকে রহম করুন)'],
        ['n3', 'জবাবে: ইয়াহদীকুমুল্লাহু ওয়া ইউসলিহু বালাকুম'],
    ] },
    { type: 'end', line: 'পরিবারের গ্রুপে পাঠিয়ে দিন' },
] });

/** Pieces of a broken glass on the floor, after time `from`. */
function shards(t, from, x) {
    if (t < from) return;
    const p = DB.E.out(DB.P(t, from, .35)), c = DB.c;
    [[-60, 20, 20], [-10, 34, -30], [40, 18, 50], [80, 40, 10], [-90, 44, -60]].forEach(([dx, dy, r], k) => {
        DB.at(x + dx * (.3 + p * .7), W.FLOOR + dy, 1, r, () => { c.globalAlpha = .85; c.fillStyle = '#cfefff'; c.beginPath(); c.moveTo(-14, 6); c.lineTo(0, -16); c.lineTo(16, 8); c.closePath(); c.fill(); c.globalAlpha = 1; });
    });
}
