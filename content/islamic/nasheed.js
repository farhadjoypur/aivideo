'use strict';
/*
 * Soft nasheed-style background music, generated in code (Web Audio) – our own, no copyright.
 * Voices ("aah" choir pads, an "ooh" drone, a humming melody) in Arabic-style scales,
 * with a quiet frame drum (daf) in some moods. No guitars, no synths in front.
 *   DB.nasheed(mood, seconds, seed) -> Promise<AudioBuffer> (stereo, 48 kHz)
 * Moods: noor (calm, major) · hijaz · nahawand (voices only) · kurd · bahja (light, for the funny ones)
 */
(() => {
    const SR = 48000;
    const hz = m => 440 * Math.pow(2, (m - 69) / 12);
    const MOODS = {
        noor:     { root: 62, scale: [0, 2, 4, 5, 7, 9, 11], bpm: 74, prog: [0, 3, 4, 0, 5, 3, 4, 0], daf: 'soft' },
        hijaz:    { root: 62, scale: [0, 1, 4, 5, 7, 8, 10], bpm: 82, prog: [0, 6, 5, 0, 3, 1, 0, 0], daf: 'maqsum' },
        nahawand: { root: 60, scale: [0, 2, 3, 5, 7, 8, 11], bpm: 68, prog: [0, 5, 3, 4, 0, 3, 4, 0], daf: null },
        kurd:     { root: 64, scale: [0, 1, 3, 5, 7, 8, 10], bpm: 78, prog: [0, 1, 0, 6, 5, 6, 1, 0], daf: 'soft' },
        bahja:    { root: 67, scale: [0, 2, 4, 5, 7, 9, 11], bpm: 96, prog: [0, 4, 5, 3, 0, 4, 3, 4], daf: 'bounce' },
    };
    const DAF = {
        soft:   'D.......T...D...',
        maqsum: 'D...T...T.D.T...',
        bounce: 'D.t.T.t.D.D.T.t.',
    };

    DB.nasheed = async function (mood, seconds, seed = 1) {
        const M = MOODS[mood] || MOODS.noor, BEAT = 60 / M.bpm, BAR = BEAT * 4, LEN = seconds;
        const ac = new OfflineAudioContext(2, Math.ceil(SR * LEN), SR);
        let s = 7 + seed * 131; const rand = () => { s = (s * 16807) % 2147483647; return s / 2147483647; };
        const master = ac.createGain(); master.gain.value = .9;
        const comp = ac.createDynamicsCompressor(); comp.threshold.value = -16; comp.ratio.value = 3; master.connect(comp); comp.connect(ac.destination);
        master.gain.setValueAtTime(.9, LEN - 1.4); master.gain.linearRampToValueAtTime(0, LEN - .02);
        const verb = ac.createConvolver(); { const n = Math.round(SR * 3.2), b = ac.createBuffer(2, n, SR); let r = 17;
            for (let ch = 0; ch < 2; ch++) { const d = b.getChannelData(ch); for (let i = 0; i < n; i++) { r = (r * 16807) % 2147483647; d[i] = (r / 1073741823 - 1) * Math.exp(-i / SR * 1.6); } } verb.buffer = b; }
        const vg = ac.createGain(); vg.gain.value = .55; verb.connect(vg); vg.connect(master);
        const noise = ac.createBuffer(1, SR, SR); { const d = noise.getChannelData(0); let r = 99; for (let i = 0; i < d.length; i++) { r = (r * 16807) % 2147483647; d[i] = r / 1073741823 - 1; } }
        const send = (node, dry, wet, pan = 0) => { const p = ac.createStereoPanner(); p.pan.value = pan; const g = ac.createGain(); g.gain.value = dry; node.connect(g); g.connect(p); p.connect(master);
            const w = ac.createGain(); w.gain.value = wet; node.connect(w); w.connect(verb); };
        /** a vowel: formant band-pass filters (a = aah, o = ooh, m = hum) */
        function vowel(input, kind) {
            const F = kind === 'a' ? [[730, 6, 1], [1090, 8, .5], [2440, 10, .25]] : kind === 'o' ? [[320, 5, 1], [870, 7, .35], [2240, 10, .1]] : [[260, 3, 1], [1800, 6, .08]];
            const out = ac.createGain();
            F.forEach(([f, q, g]) => { const bp = ac.createBiquadFilter(); bp.type = 'bandpass'; bp.frequency.value = f; bp.Q.value = q; const gg = ac.createGain(); gg.gain.value = g * 3; input.connect(bp); bp.connect(gg); gg.connect(out); });
            return out;
        }
        function voice(midi, t, dur, vol, kind, pan = 0, att = .5) {
            const sum = ac.createGain();
            [-9, 0, 8].forEach((dt, k) => { const o = ac.createOscillator(); o.type = 'sawtooth'; o.frequency.value = hz(midi); o.detune.value = dt + (rand() - .5) * 4;
                const lfo = ac.createOscillator(), lg = ac.createGain(); lfo.frequency.value = 4.6 + k * .3; lg.gain.value = 5; lfo.connect(lg); lg.connect(o.detune);
                o.connect(sum); o.start(t); o.stop(t + dur + 1.2); lfo.start(t); lfo.stop(t + dur + 1.2); });
            const v = vowel(sum, kind), g = ac.createGain();
            g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(vol, t + att); g.gain.setValueAtTime(vol, t + dur); g.gain.linearRampToValueAtTime(0, t + dur + 1);
            v.connect(g); send(g, .7, .6, pan);
        }
        function chordNotes(deg) { const sc = M.scale; return [0, 2, 4].map(k => { const i = deg + k; return M.root + sc[i % 7] + 12 * Math.floor(i / 7); }); }

        const bars = Math.ceil(LEN / BAR);
        // drone (tonic + fifth, "ooh"), the whole length
        voice(M.root - 24, 0, LEN, .05, 'o', -.2, 1.5); voice(M.root - 17, 0, LEN, .03, 'o', .2, 2);
        // choir chords, one per bar
        for (let b = 0; b < bars; b++) {
            const t = b * BAR, deg = M.prog[b % M.prog.length], notes = chordNotes(deg);
            notes.forEach((n, i) => voice(n - 12, t, Math.min(BAR, LEN - t), .028, 'a', (i - 1) * .45, .6));
        }
        // humming melody (from bar 2): a phrase A A' B A, built on the chord tones
        const RH = [[2, 1, 1], [1, 1, 2], [1.5, .5, 2], [3, 1], [1, 1, 1, 1], [2, 2]];
        const phrase = [];
        for (let b = 0; b < 4; b++) { const r = RH[Math.floor(rand() * RH.length)], ns = r.map(() => Math.floor(rand() * 5) - 1); phrase.push({ r, ns }); }
        const order = [0, 1, 0, 2, 3, 1, 0, 3];
        const lead = ac.createOscillator(), lead2 = ac.createOscillator(), lg = ac.createGain(), lfo = ac.createOscillator(), lfg = ac.createGain();
        lead.type = 'triangle'; lead2.type = 'sine'; lfo.frequency.value = 5.2; lfg.gain.value = 0; lfo.connect(lfg); lfg.connect(lead.frequency); lfg.connect(lead2.frequency);
        const lsum = ac.createGain(); lead.connect(lsum); lead2.connect(lsum); const lv = vowel(lsum, 'm'); const lp = ac.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 2400;
        lv.connect(lp); lp.connect(lg); send(lg, .85, .5, .05); lg.gain.value = 0;
        const start = BAR * 2, endT = LEN - 1.8;
        let tt = start, bi = 0, lastF = hz(M.root);
        lead.frequency.setValueAtTime(lastF, 0); lead2.frequency.setValueAtTime(lastF * 2, 0);
        while (tt < endT) {
            const ph = phrase[order[bi % order.length]], deg = M.prog[Math.floor(tt / BAR) % M.prog.length];
            ph.r.forEach((beats, k) => {
                const t = tt, dur = beats * BEAT; if (t >= endT) return;
                const step = deg + ph.ns[k] + (bi % 4 === 2 ? 2 : 0), i = ((step % 7) + 7) % 7, oct = Math.floor(step / 7);
                const f = hz(M.root + M.scale[i] + 12 * oct);
                lead.frequency.setTargetAtTime(f, t, .045); lead2.frequency.setTargetAtTime(f * 2, t, .045);
                lfg.gain.setValueAtTime(0, t); lfg.gain.linearRampToValueAtTime(f * .012, t + Math.min(dur, .6));
                lg.gain.setTargetAtTime(.075, t, .05); lg.gain.setTargetAtTime(.045, t + dur * .7, .1);
                tt += dur;
            });
            bi++;
        }
        lg.gain.setTargetAtTime(0, endT, .3);
        [lead, lead2, lfo].forEach(o => { o.start(0); o.stop(LEN); });
        // daf (frame drum), soft
        if (M.daf) {
            const pat = DAF[M.daf], STEP = BEAT / 4;
            for (let b = 1; b < bars; b++) for (let k = 0; k < 16; k++) {
                const t = b * BAR + k * STEP, ch = pat[k]; if (ch === '.' || t > LEN - 1.6) continue;
                const vol = (b === 1 ? .5 : 1) * (M.daf === 'bounce' ? 1.1 : .85);
                if (ch === 'D') { const o = ac.createOscillator(), g = ac.createGain(); o.frequency.setValueAtTime(95, t); o.frequency.exponentialRampToValueAtTime(52, t + .18);
                    g.gain.setValueAtTime(.32 * vol, t); g.gain.exponentialRampToValueAtTime(.001, t + .45); o.connect(g); send(g, .9, .25); o.start(t); o.stop(t + .5); }
                const n = ac.createBufferSource(), f = ac.createBiquadFilter(), g = ac.createGain(); n.buffer = noise; f.type = 'bandpass';
                f.frequency.value = ch === 'D' ? 700 : ch === 'T' ? 2600 : 3600; f.Q.value = 1.2;
                g.gain.setValueAtTime((ch === 'D' ? .05 : ch === 'T' ? .09 : .045) * vol, t); g.gain.exponentialRampToValueAtTime(.0005, t + (ch === 'D' ? .2 : .09));
                n.connect(f); f.connect(g); send(g, .8, .3, ch === 't' ? .25 : -.1); n.start(t, (t * 3.3) % .8); n.stop(t + .25);
            }
        }
        // closing chord on the tonic
        const tEnd = Math.max(BAR, LEN - 2.4);
        chordNotes(0).forEach((n, i) => voice(n, tEnd, LEN - tEnd - .6, .035, 'a', (i - 1) * .4, .3));

        const buf = await ac.startRendering();
        let peak = 0; for (let ch = 0; ch < 2; ch++) { const d = buf.getChannelData(ch); for (let i = 0; i < d.length; i++) peak = Math.max(peak, Math.abs(d[i])); }
        const k = peak > 0 ? .9 / peak : 1; for (let ch = 0; ch < 2; ch++) { const d = buf.getChannelData(ch); for (let i = 0; i < d.length; i++) d[i] *= k; }
        return buf;
    };
})();
