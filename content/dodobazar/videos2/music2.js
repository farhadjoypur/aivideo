'use strict';
/*
 * Background music for the second set of shorts – generated in code (Web Audio), our own, no copyright.
 * Ten styles, one per video, each with its own tempo, chords, drums, bass and lead sound:
 *   quiz · rock · house · lofi · funk · electro · synthwave · folk · winter · desi
 * DB.music2(style, seconds) -> Promise<AudioBuffer> (stereo, 48 kHz)
 * Form: 2 quiet bars, then the full groove, a short break in the middle, a closing hit in the last bar.
 */
(() => {
    const SR = 48000;
    const hz = m => 440 * Math.pow(2, (m - 69) / 12);
    const ROOT = { C: 0, 'C#': 1, Db: 1, D: 2, Eb: 3, E: 4, F: 5, 'F#': 6, G: 7, Ab: 8, A: 9, Bb: 10, B: 11 };
    const Q = { '': [0, 4, 7], m: [0, 3, 7], 7: [0, 4, 7, 10], m7: [0, 3, 7, 10], maj7: [0, 4, 7, 11], sus: [0, 5, 7], 5: [0, 7, 12] };
    /** "Am7" -> { notes (around middle C), root (bass octave) } */
    function chord(name) {
        const m = name.match(/^([A-G][b#]?)(.*)$/), r = ROOT[m[1]], q = Q[m[2]] || Q[''];
        let notes = q.map(i => 60 + r + i); while (notes[0] > 64) notes = notes.map(n => n - 12);
        return { notes, root: 36 + r + (r > 7 ? -12 : 0), r };
    }
    const MAJOR = [0, 2, 4, 5, 7, 9, 11];
    const STYLES = {
        quiz:      { bpm: 118, prog: ['C', 'G', 'Am', 'F'], kick: 'x...x...x...x...', snare: '....x.......x...', hat: 'x.x.x.x.x.x.x.x.', bass: 'pluck', bassPat: 'x..x..x.x..x..x.', chords: 'stab', chordPat: '..x...x...x...x.', lead: 'marimba', leadRhythm: 'x.x.x...x.xx....', key: 0 },
        rock:      { bpm: 138, prog: ['E5', 'C5', 'G5', 'D5'], kick: 'x.x.....x.x..x..', snare: '....x.......x...', hat: 'x.x.x.x.x.x.x.x.', bass: 'drive', bassPat: 'x.x.x.x.x.x.x.x.', chords: 'power', chordPat: 'x..x..x...x..x..', lead: 'saw', leadRhythm: 'x...x.x.x...x...', key: 4, minor: true },
        house:     { bpm: 122, prog: ['Am7', 'Dm7', 'Fmaj7', 'Em7'], kick: 'x...x...x...x...', snare: '....x.......x...', clap: true, hat: '..x...x...x...x.', bass: 'sub', bassPat: '..x...x...x...x.', chords: 'pad', chordPat: 'x...............', stab: '...x..x....x..x.', lead: 'bell', leadRhythm: 'x.....x...x.....', key: 9, minor: true },
        lofi:      { bpm: 84, swing: .18, prog: ['Fmaj7', 'Em7', 'Dm7', 'Cmaj7'], kick: 'x.....x...x.....', snare: '....x.......x...', hat: 'x.x.x.x.x.x.x.x.', bass: 'sub', bassPat: 'x.........x.....', chords: 'piano', chordPat: 'x.......x.......', lead: 'bell', leadRhythm: 'x...x.....x.....', key: 0, crackle: true },
        funk:      { bpm: 108, prog: ['Em7', 'A7', 'Em7', 'A7'], kick: 'x..x..x...x..x..', snare: '....x.......x...', clap: true, hat: 'xxxxxxxxxxxxxxxx', bass: 'slap', bassPat: 'x..x.xx...x.x.xx', chords: 'stab', chordPat: '.x..x.x..x...x.x', lead: 'square', leadRhythm: 'x..x..x.....x...', key: 4, minor: true },
        electro:   { bpm: 128, prog: ['F', 'C', 'G', 'Am'], kick: 'x...x...x...x...', snare: '....x.......x...', clap: true, hat: '..x...x...x...x.', bass: 'saw', bassPat: '..x...x...x...x.', chords: 'pluck', chordPat: 'x.xx.x.xx.x.xx.x', lead: 'saw', leadRhythm: 'x.x.x.x.x...x.x.', key: 0, riser: true },
        synthwave: { bpm: 100, prog: ['Am', 'F', 'C', 'G'], kick: 'x.......x.......', snare: '....x.......x...', hat: 'x.x.x.x.x.x.x.x.', bass: 'drive', bassPat: 'xxxxxxxxxxxxxxxx', chords: 'pad', chordPat: 'x...............', arp: true, lead: 'square', leadRhythm: 'x.....x.x.......', key: 9, minor: true, bigSnare: true },
        folk:      { bpm: 98, prog: ['G', 'D', 'Em', 'C'], kick: 'x.......x.......', snare: '....x.......x...', clap: true, soft: true, shaker: 'x.x.x.x.x.x.x.x.', bass: 'pluck', bassPat: 'x.......x...x...', chords: 'strum', chordPat: 'x..x..x.x.x..x..', lead: 'flute', leadRhythm: 'x...x.x.x.......', key: 7 },
        winter:    { bpm: 112, prog: ['D', 'Bm', 'G', 'A'], kick: 'x.......x.......', snare: '....x.......x...', bells: 'x.x.x.x.x.x.x.x.', bass: 'pluck', bassPat: 'x...x...x...x...', chords: 'piano', chordPat: 'x..x..x.x..x..x.', lead: 'celesta', leadRhythm: 'x.x.x...x.x.x...', key: 2 },
        desi:      { bpm: 104, prog: ['Am', 'F', 'G', 'Em'], chaal: 'D..nD.n.D..nD.n.', shaker: 'x.x.x.x.x.x.x.x.', bass: 'sub', bassPat: 'x..x....x..x..x.', chords: 'harmonium', chordPat: '..x...x...x...x.', riff: true, lead: 'flute', leadRhythm: 'x...x.x.x...x...', key: 9, minor: true },
    };

    DB.music2 = async function (style, seconds) {
        const S = STYLES[style] || STYLES.quiz, BEAT = 60 / S.bpm, STEP = BEAT / 4, BAR = BEAT * 4, LEN = seconds;
        const bars = Math.ceil(LEN / BAR), lastBar = Math.max(3, Math.floor((LEN - 1.6) / BAR));   // the closing hit rings at least 1.6 s
        const ac = new OfflineAudioContext(2, Math.ceil(SR * LEN), SR);
        const master = ac.createGain(); master.gain.value = .9;
        const comp = ac.createDynamicsCompressor(); comp.threshold.value = -15; comp.ratio.value = 3.5; comp.attack.value = .005; comp.release.value = .15;
        master.connect(comp); comp.connect(ac.destination);
        master.gain.setValueAtTime(.9, LEN - .9); master.gain.linearRampToValueAtTime(0, LEN - .02);
        let seed = 1 + style.length * 97 + S.bpm;
        const rand = () => { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };
        const noise = ac.createBuffer(1, SR * 2, SR); { const d = noise.getChannelData(0); let s = 4242; for (let i = 0; i < d.length; i++) { s = (s * 16807) % 2147483647; d[i] = s / 1073741823 - 1; } }
        const out = (node, pan = 0) => { const p = ac.createStereoPanner(); p.pan.value = pan; node.connect(p); p.connect(master); return p; };
        const room = ac.createConvolver(); { const len = Math.round(SR * 1.6), b = ac.createBuffer(2, len, SR); let s = 91;
            for (let ch = 0; ch < 2; ch++) { const d = b.getChannelData(ch); for (let i = 0; i < len; i++) { s = (s * 16807) % 2147483647; d[i] = (s / 1073741823 - 1) * Math.exp(-i / SR * 3.2); } } room.buffer = b; }
        const roomGain = ac.createGain(); roomGain.gain.value = .25; room.connect(roomGain); roomGain.connect(master);
        const dist = ac.createWaveShaper(); { const n = 1024, cu = new Float32Array(n); for (let i = 0; i < n; i++) { const x = i / n * 2 - 1; cu[i] = Math.tanh(x * 4); } dist.curve = cu; }
        const distGain = ac.createGain(); distGain.gain.value = .22; const distLp = ac.createBiquadFilter(); distLp.type = 'lowpass'; distLp.frequency.value = 3200;
        dist.connect(distLp); distLp.connect(distGain); out(distGain);

        function env(g, t, vol, a, dur) { g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(vol, t + a); g.gain.exponentialRampToValueAtTime(.0006, t + dur); }
        function osc(type, f, t, dur, vol, pan = 0, a = .004, wet = 0, detune = 0) {
            const o = ac.createOscillator(), g = ac.createGain(); o.type = type; o.frequency.value = f; o.detune.value = detune;
            env(g, t, vol, a, dur); o.connect(g); out(g, pan); if (wet) { const w = ac.createGain(); w.gain.value = wet; g.connect(w); w.connect(room); }
            o.start(t); o.stop(t + dur + .05); return g;
        }
        function hit(t, dur, vol, type, freq, pan = 0, q = .8) {
            const s = ac.createBufferSource(), f = ac.createBiquadFilter(), g = ac.createGain(); s.buffer = noise; s.loop = true; f.type = type; f.frequency.value = freq; f.Q.value = q;
            g.gain.setValueAtTime(vol, t); g.gain.exponentialRampToValueAtTime(.0008, t + dur); s.connect(f); f.connect(g); out(g, pan); s.start(t, (t * 7.31) % 1.5); s.stop(t + dur + .02);
            return g;
        }
        function karplus(f, dur, bright = .5) {
            const n = Math.round(SR * dur), b = ac.createBuffer(1, n, SR), d = b.getChannelData(0), N = Math.max(2, Math.round(SR / f)), buf = new Float32Array(N);
            for (let i = 0; i < N; i++) buf[i] = (rand() * 2 - 1);
            let p = 0, prev = 0;
            for (let i = 0; i < n; i++) { const cur = buf[p], nx = buf[(p + 1) % N], v = (cur + nx) * .5 * .996; d[i] = cur; buf[p] = v * (1 - .2 * bright) + prev * .2 * bright; prev = v; p = (p + 1) % N; }
            return b;
        }
        function play(buf, t, vol, pan = 0, wet = 0) { const s = ac.createBufferSource(), g = ac.createGain(); s.buffer = buf; g.gain.value = vol; s.connect(g); out(g, pan); if (wet) { const w = ac.createGain(); w.gain.value = wet; g.connect(w); w.connect(room); } s.start(t); }

        // ---- drums ----
        const soft = S.soft ? .6 : 1;
        function kick(t, vol = .7) {
            const o = ac.createOscillator(), g = ac.createGain(); o.frequency.setValueAtTime(style === 'house' || style === 'electro' ? 130 : 155, t); o.frequency.exponentialRampToValueAtTime(44, t + .13);
            g.gain.setValueAtTime(vol * soft, t); g.gain.exponentialRampToValueAtTime(.001, t + .32); o.connect(g); out(g); o.start(t); o.stop(t + .35);
            hit(t, .02, .2 * vol * soft, 'highpass', 3000);
        }
        function snare(t, vol = .4) {
            if (S.clap) { [0, .011, .024].forEach(d => hit(t + d, .12, vol * .75 * soft, 'bandpass', 1500, .05, 1.1)); return; }
            osc('triangle', 190, t, .1, vol * .5 * soft); const g = hit(t, S.bigSnare ? .4 : .16, vol * .8 * soft, 'highpass', 1800);
            if (S.bigSnare) { const w = ac.createGain(); w.gain.value = .9; g.connect(w); w.connect(room); }
        }
        const hat = (t, vol = .07, open) => hit(t, open ? .2 : .04, vol, 'highpass', 8500, .25);
        const shake = (t, vol) => hit(t, .06, vol, 'highpass', 6500, -.3, .7);
        const sleigh = (t, vol) => { [0, .018, .036].forEach(d => hit(t + d, .09, vol, 'bandpass', 9000, .3, 2)); };
        function dha(t, vol = .65) { const o = ac.createOscillator(), g = ac.createGain(); o.frequency.setValueAtTime(118, t); o.frequency.exponentialRampToValueAtTime(52, t + .2); env(g, t, vol, .003, .42); o.connect(g); out(g); o.start(t); o.stop(t + .45); hit(t, .07, vol * .35, 'lowpass', 900); }
        function na(t, vol = .4) { osc('triangle', 410, t, .09, vol * .5, .12); hit(t, .06, vol * .7, 'bandpass', 2600, .12, 1.6); }

        // ---- bass ----
        function bass(m, t, dur) {
            const f = hz(m);
            if (S.bass === 'sub') { osc('sine', f, t, dur, .5); osc('triangle', f * 2, t, dur * .5, .08); }
            else if (S.bass === 'pluck') { osc('triangle', f, t, Math.min(dur, .35), .5); osc('sine', f * 2, t, .15, .12); }
            else if (S.bass === 'slap') { const g = osc('square', f, t, .22, .16); osc('sine', f, t, .3, .42); hit(t, .02, .12, 'bandpass', 1200, 0, 2); void g; }
            else if (S.bass === 'saw' || S.bass === 'drive') {
                const o = ac.createOscillator(), lp = ac.createBiquadFilter(), g = ac.createGain(); o.type = 'sawtooth'; o.frequency.value = f;
                lp.type = 'lowpass'; lp.Q.value = 4; lp.frequency.setValueAtTime(S.bass === 'drive' ? 900 : 1400, t); lp.frequency.exponentialRampToValueAtTime(180, t + Math.min(dur, .25));
                env(g, t, .28, .004, Math.min(dur, .3)); o.connect(lp); lp.connect(g); out(g); o.start(t); o.stop(t + .35); osc('sine', f, t, Math.min(dur, .3), .3);
            }
        }
        // ---- chords ----
        function chordHit(ch, t, dur, bar) {
            const ns = ch.notes;
            if (S.chords === 'stab') ns.forEach((m, i) => { osc('square', hz(m + 12), t, .14, .035, (i - 1) * .3); osc('sawtooth', hz(m + 12), t, .1, .02, (i - 1) * -.3); });
            else if (S.chords === 'power') { [ch.root + 12, ch.root + 19, ch.root + 24].forEach(m => { const o = ac.createOscillator(), g = ac.createGain(); o.type = 'sawtooth'; o.frequency.value = hz(m); env(g, t, .25, .004, .45); o.connect(g); g.connect(dist); o.start(t); o.stop(t + .5); }); }
            else if (S.chords === 'pad') ns.forEach((m, i) => {
                const lp = ac.createBiquadFilter(), g = ac.createGain(); lp.type = 'lowpass'; lp.frequency.value = 1400;
                g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(.035, t + .35); g.gain.setValueAtTime(.035, t + dur - .2); g.gain.linearRampToValueAtTime(0, t + dur);
                [-8, 8].forEach(dt => { const o = ac.createOscillator(); o.type = 'sawtooth'; o.frequency.value = hz(m); o.detune.value = dt; o.connect(lp); o.start(t); o.stop(t + dur + .05); });
                lp.connect(g); out(g, (i - 1.5) * .35); const w = ac.createGain(); w.gain.value = .4; g.connect(w); w.connect(room);
            });
            else if (S.chords === 'piano') ns.forEach((m, i) => { osc('sine', hz(m), t + i * .012, 1.1, .09, (i - 1.5) * .2, .003, .3); osc('sine', hz(m) * 2, t + i * .012, .4, .025, 0); osc('triangle', hz(m) * 3, t + i * .012, .12, .012); });
            else if (S.chords === 'pluck') ns.forEach((m, i) => { osc('sine', hz(m + 12), t, .22, .06, (i - 1) * .35); osc('triangle', hz(m + 24), t, .08, .02, 0); });
            else if (S.chords === 'strum') ns.concat([ns[0] + 12]).forEach((m, i) => play(karplus(hz(m), .9, .4), t + i * .018, .22, (i - 1.5) * .25, .2));
            else if (S.chords === 'harmonium') ns.forEach((m, i) => {
                const g = ac.createGain(), lp = ac.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 2200;
                g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(.04, t + .02); g.gain.setValueAtTime(.04, t + dur * .7); g.gain.linearRampToValueAtTime(0, t + dur * .8);
                ['sawtooth', 'square'].forEach((ty, k) => { const o = ac.createOscillator(); o.type = ty; o.frequency.value = hz(m + 12) * (k ? 1.003 : .998); o.connect(lp); o.start(t); o.stop(t + dur); });
                lp.connect(g); out(g, (i - 1) * .3);
            });
            void bar;
        }
        // ---- lead ----
        function lead(m, t, dur) {
            const f = hz(m);
            if (S.lead === 'marimba') { osc('sine', f, t, .3, .16, .15, .002, .15); osc('sine', f * 4, t, .05, .04, .15); }
            else if (S.lead === 'bell' || S.lead === 'celesta') { osc('sine', f * (S.lead === 'celesta' ? 2 : 1), t, .8, .1, .1, .003, .45); osc('sine', f * 2.76, t, .25, .025, .1); osc('sine', f * 5.4, t, .1, .01, .1); }
            else if (S.lead === 'saw') { osc('sawtooth', f, t, Math.max(.15, dur), .05, -.1, .01, .25, -6); osc('sawtooth', f, t, Math.max(.15, dur), .05, .1, .01, .25, 6); }
            else if (S.lead === 'square') { osc('square', f, t, Math.max(.15, dur), .04, .1, .01, .3); }
            else if (S.lead === 'flute') {
                const o = ac.createOscillator(), g = ac.createGain(), lfo = ac.createOscillator(), lg = ac.createGain();
                o.type = 'sine'; o.frequency.setValueAtTime(f * .94, t); o.frequency.exponentialRampToValueAtTime(f, t + .06);
                lfo.frequency.value = 5.3; lg.gain.setValueAtTime(0, t); lg.gain.linearRampToValueAtTime(f * .011, t + Math.min(dur, .4)); lfo.connect(lg); lg.connect(o.frequency);
                g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(.13, t + .05); g.gain.setValueAtTime(.11, t + Math.max(.08, dur - .06)); g.gain.linearRampToValueAtTime(0, t + dur + .05);
                o.connect(g); out(g, .15); const w = ac.createGain(); w.gain.value = .5; g.connect(w); w.connect(room); [o, lfo].forEach(x => { x.start(t); x.stop(t + dur + .1); });
                hit(t, .1, .025, 'bandpass', f * 2, .15, 2);
            }
        }
        // a melody from the chord tones and the scale: a 2-bar motif, repeated with a new ending
        const scale = (S.minor ? [0, 2, 3, 5, 7, 8, 10] : MAJOR).map(i => i + S.key);
        const inScale = m => scale.includes(((m % 12) + 12) % 12);
        const motif = [];
        for (let b = 0; b < 2; b++) { const r = []; for (let k = 0; k < 16; k++) if (S.leadRhythm[k] === 'x') r.push(k); motif.push(r.map(() => Math.floor(rand() * 4))); }
        function melodyNote(ch, idx, k) {
            const tones = ch.notes.map(n => n + 12); let m = tones[idx % tones.length];
            if (k % 4 === 2 && rand() < .4) { m += 2; while (!inScale(m)) m++; }
            return m;
        }

        const prog = S.prog.map(chord);
        const breakBar = lastBar > 8 ? Math.floor(lastBar / 2) + 1 : -1;
        for (let bar = 0; bar < bars; bar++) {
            const t0 = bar * BAR, ch = prog[bar % prog.length], intro = bar < 2, brk = bar === breakBar;
            if (t0 >= LEN - .1) break;
            if (bar === lastBar) {                                              // closing hit
                const c0 = prog[0];
                kick(t0, .8); bass(c0.root, t0, 1.4); hit(t0, 1.8, .13, 'highpass', 5000);
                c0.notes.forEach((m, i) => { osc('sine', hz(m), t0, 2, .13, (i - 1) * .3, .005, .4); osc('triangle', hz(m + 12), t0, 1, .04, (i - 1) * -.3); });
                if (style === 'desi') { dha(t0, .9); dha(t0 + STEP * 2, .5); }
                [0, 1, 2].forEach(k => lead(c0.notes[k % c0.notes.length] + 24, t0 + .12 + k * .12, .3));
                // a soft chord that rings on under the logo until the very end (no silence at the end)
                const hold = LEN - t0;
                c0.notes.concat([c0.notes[0] + 12]).forEach((m, i) => {
                    const g = ac.createGain(), lp = ac.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 1800;
                    g.gain.setValueAtTime(0, t0); g.gain.linearRampToValueAtTime(.045, t0 + .4); g.gain.setValueAtTime(.045, LEN - 1.2); g.gain.linearRampToValueAtTime(0, LEN);
                    [-6, 6].forEach(dt => { const o = ac.createOscillator(); o.type = i % 2 ? 'triangle' : 'sine'; o.frequency.value = hz(m); o.detune.value = dt; o.connect(lp); o.start(t0); o.stop(LEN); });
                    lp.connect(g); out(g, (i - 1.5) * .3); const w = ac.createGain(); w.gain.value = .5; g.connect(w); w.connect(room);
                });
                for (let k = 0; t0 + .5 + k * BEAT < LEN - .6; k++) { hat(t0 + .5 + k * BEAT, .03); if (S.chords === 'strum' || S.riff) play(karplus(hz(c0.notes[k % 3] + 12), .7, .4), t0 + .5 + k * BEAT, .1, (k % 2 ? .3 : -.3)); else osc('sine', hz(c0.notes[k % 3] + 24), t0 + .5 + k * BEAT, .5, .03, k % 2 ? .3 : -.3, .003, .4); }
                void hold;
                break;
            }
            const sw = k => (k % 2 ? STEP * (S.swing || 0) : 0);
            for (let k = 0; k < 16; k++) {
                const t = t0 + k * STEP + sw(k);
                if (!intro && !brk) {
                    if (S.kick && S.kick[k] === 'x') kick(t);
                    if (S.snare && S.snare[k] === 'x') snare(t);
                    if (S.chaal) { const c = S.chaal[k]; if (c === 'D') { dha(t, .6); na(t, .3); } else if (c === 'n') na(t, .4); }
                }
                if (!brk || k < 8) {
                    if (S.hat && S.hat[k] === 'x' && (bar >= 1)) hat(t, S.hat === 'xxxxxxxxxxxxxxxx' ? (k % 4 === 2 ? .08 : .035) : .065, style === 'house' && !intro);
                    if (S.shaker && S.shaker[k] === 'x' && bar >= 1) shake(t, k % 4 === 2 ? .06 : .03);
                    if (S.bells && S.bells[k] === 'x' && bar >= 1) sleigh(t, k % 4 === 0 ? .05 : .03);
                }
                if (!intro && S.bassPat[k] === 'x') bass(ch.root + (S.bass === 'drive' && k % 2 ? 12 : 0), t, STEP * 2);
                if (S.chordPat[k] === 'x') chordHit(ch, t, S.chords === 'pad' ? BAR : STEP * 3, bar);
                if (S.stab && S.stab[k] === 'x' && !intro) { ch.notes.forEach((m, i) => osc('triangle', hz(m + 12), t, .12, .03, (i - 1) * .3)); }
                if (S.arp && !brk) osc('square', hz(ch.notes[[0, 1, 2, 1][k % 4]] + 12 + (k >= 8 ? 12 : 0)), t, .12, .022, k % 2 ? .35 : -.35, .002, .3);
                if (S.riff) { const RIFF = { 0: 57, 2: 64, 3: 67, 4: 69, 6: 67, 7: 64, 8: 62, 10: 64, 11: 60, 12: 57, 14: 60, 15: 62 }; if (RIFF[k] && (bar < 2 || k % 4 === 0 || bar >= breakBar)) play(karplus(hz(RIFF[k]), .8, .6), t, .2, -.2); }
            }
            // lead from bar 2 (or bar 4 for long intros), and through the break
            if (bar >= 2) {
                const rhythm = []; for (let k = 0; k < 16; k++) if (S.leadRhythm[k] === 'x') rhythm.push(k);
                const mo = motif[bar % 2], ending = bar % 4 === 3;
                rhythm.forEach((k, i) => {
                    const idx = ending && i === rhythm.length - 1 ? 0 : mo[i];
                    const next = i + 1 < rhythm.length ? rhythm[i + 1] : 16;
                    lead(melodyNote(ch, idx, k), t0 + k * STEP + sw(k), (next - k) * STEP * .9);
                });
            }
            if (S.riser && (bar === 1 || bar === breakBar)) {                     // noise swell into the drop
                const s = ac.createBufferSource(), f = ac.createBiquadFilter(), g = ac.createGain(); s.buffer = noise; s.loop = true; f.type = 'bandpass'; f.Q.value = 1;
                f.frequency.setValueAtTime(400, t0); f.frequency.exponentialRampToValueAtTime(6000, t0 + BAR); g.gain.setValueAtTime(.0001, t0); g.gain.exponentialRampToValueAtTime(.09, t0 + BAR * .95); g.gain.linearRampToValueAtTime(0, t0 + BAR);
                s.connect(f); f.connect(g); out(g); s.start(t0); s.stop(t0 + BAR);
            }
            if (bar === 2 || bar === breakBar + 1) hit(t0, 1.2, .1, 'highpass', 6000);   // cymbal at the drop
        }
        if (S.crackle) for (let i = 0; i < LEN * 9; i++) { const t = rand() * LEN; hit(t, .008, .05 + rand() * .05, 'highpass', 3000, rand() - .5); }

        const buf = await ac.startRendering();
        let peak = 0;
        for (let ch = 0; ch < 2; ch++) { const d = buf.getChannelData(ch); for (let i = 0; i < d.length; i++) { const v = Math.abs(d[i]); if (v > peak) peak = v; } }
        const k = peak > 0 ? .9 / peak : 1;
        for (let ch = 0; ch < 2; ch++) { const d = buf.getChannelData(ch); for (let i = 0; i < d.length; i++) d[i] *= k; }
        return buf;
    };
    DB.musicStyles = Object.keys(STYLES);
})();
