'use strict';
/*
 * The soundtrack of an Islamic short: nasheed-style music (nasheed.js) + a whoosh at every scene change + small effects (V.fx)
 * + the voice-over when it exists.
 *   DB.soundtrack(id) -> Promise<AudioBuffer> (stereo, 48 kHz, V.duration seconds)
 *
 * Voice (later, when ElevenLabs works again): V.voice = [[start, text], ...]; files voice/v<id>-<n>.mp3.
 * When every file of a video is there, it is mixed in and the music steps back while somebody speaks.
 */
(() => {
    const SR = 48000;
    async function loadVoice(ac, id, n) {
        const clips = [];
        for (let i = 1; i <= n; i++) {
            try {
                const r = await fetch(`voice/v${id}-${i}.mp3`, { cache: 'no-store' });
                if (!r.ok) return null;
                const buf = await ac.decodeAudioData(await r.arrayBuffer()), len = buf.length, out = ac.createBuffer(1, len, buf.sampleRate), o = out.getChannelData(0);
                for (let ch = 0; ch < buf.numberOfChannels; ch++) { const d = buf.getChannelData(ch); for (let k = 0; k < len; k++) o[k] += d[k] / buf.numberOfChannels; }
                let a = 0, z = len - 1, peak = 0; for (let k = 0; k < len; k++) peak = Math.max(peak, Math.abs(o[k]));
                while (a < len && Math.abs(o[a]) < peak * .03) a++; while (z > a && Math.abs(o[z]) < peak * .03) z--;
                a = Math.max(0, a - 700); z = Math.min(len - 1, z + 2800);
                const cut = ac.createBuffer(1, z - a + 1, buf.sampleRate), co = cut.getChannelData(0); let sum = 0;
                for (let k = 0; k < co.length; k++) { co[k] = o[a + k]; sum += co[k] * co[k]; }
                const g = Math.min(8, .13 / Math.max(1e-4, Math.sqrt(sum / co.length))); for (let k = 0; k < co.length; k++) co[k] *= g;
                clips.push(cut);
            } catch (e) { return null; }
        }
        return clips;
    }

    DB.soundtrack = async function (id) {
        const V = DB.VIDEOS[id], LEN = V.duration;
        const music = await DB.nasheed(V.music, LEN, id);
        const ac = new OfflineAudioContext(2, Math.ceil(SR * LEN), SR);
        const voice = V.voice && V.voice.length ? await loadVoice(ac, id, V.voice.length) : null;
        const master = ac.createDynamicsCompressor();
        master.threshold.value = -4; master.knee.value = 4; master.ratio.value = 12; master.attack.value = .002; master.release.value = .1;
        master.connect(ac.destination);

        const MUS = voice ? .8 : 1, DUCK = .28;
        const mg = ac.createGain(), ms = ac.createBufferSource(); ms.buffer = music; ms.connect(mg); mg.connect(master); ms.start(0);
        mg.gain.setValueAtTime(MUS, 0);
        if (voice) {
            const starts = []; V.voice.forEach(([t], i) => starts.push(Math.max(t, i ? starts[i - 1] + voice[i - 1].duration + .1 : t)));
            starts.forEach((s, i) => {
                const e = s + voice[i].duration;
                mg.gain.setValueAtTime(MUS, Math.max(0, s - .2)); mg.gain.linearRampToValueAtTime(DUCK, s);
                mg.gain.setValueAtTime(DUCK, e); mg.gain.linearRampToValueAtTime(MUS, e + .4);
                const src = ac.createBufferSource(), g = ac.createGain(), hp = ac.createBiquadFilter(), pres = ac.createBiquadFilter();
                hp.type = 'highpass'; hp.frequency.value = 85; pres.type = 'peaking'; pres.frequency.value = 3300; pres.gain.value = 3; g.gain.value = 1.5;
                src.buffer = voice[i]; src.connect(hp); hp.connect(pres); pres.connect(g); g.connect(master); src.start(s);
            });
        }

        const noise = ac.createBuffer(1, SR, SR); { const d = noise.getChannelData(0); let s = 99; for (let i = 0; i < d.length; i++) { s = (s * 16807) % 2147483647; d[i] = s / 1073741823 - 1; } }
        V.scenes.forEach((sc, k) => {                                           // whoosh at every scene change
            if (!k) return; const t0 = sc.start - .3;
            const src = ac.createBufferSource(), f = ac.createBiquadFilter(), g = ac.createGain();
            src.buffer = noise; src.loop = true; f.type = 'bandpass'; f.Q.value = 1.4;
            f.frequency.setValueAtTime(350, t0); f.frequency.exponentialRampToValueAtTime(4200, t0 + .5);
            g.gain.setValueAtTime(.0001, t0); g.gain.exponentialRampToValueAtTime(.05, t0 + .28); g.gain.exponentialRampToValueAtTime(.0001, t0 + .6);
            src.connect(f); f.connect(g); g.connect(master); src.start(t0); src.stop(t0 + .65);
        });
        const note = (f, t, dur, vol, type = 'sine') => { const o = ac.createOscillator(), g = ac.createGain(); o.type = type; o.frequency.value = f;
            g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(vol, t + .005); g.gain.exponentialRampToValueAtTime(.0004, t + dur);
            o.connect(g); g.connect(master); o.start(t); o.stop(t + dur + .03); };
        const burst = (t, dur, vol, type, freq, q = 1) => { const s = ac.createBufferSource(), f = ac.createBiquadFilter(), g = ac.createGain(); s.buffer = noise; s.loop = true;
            f.type = type; f.frequency.value = freq; f.Q.value = q; g.gain.setValueAtTime(vol, t); g.gain.exponentialRampToValueAtTime(.0004, t + dur);
            s.connect(f); f.connect(g); g.connect(master); s.start(t, (t * 3.7) % .9); s.stop(t + dur + .02); return { f, g }; };
        (V.fx || []).forEach(([t, kind]) => {
            if (kind === 'pop') { const o = ac.createOscillator(), g = ac.createGain(); o.frequency.setValueAtTime(560, t); o.frequency.exponentialRampToValueAtTime(170, t + .09);
                g.gain.setValueAtTime(.11, t); g.gain.exponentialRampToValueAtTime(.0005, t + .13); o.connect(g); g.connect(master); o.start(t); o.stop(t + .16); }
            else if (kind === 'ding') { note(1318.5, t, .45, .05); note(1975.5, t + .06, .4, .035); }
            else if (kind === 'coin') { note(1568, t, .09, .05, 'triangle'); note(2093, t + .075, .32, .05, 'triangle'); }
            else if (kind === 'chime') [1046.5, 1318.5, 1568, 2093].forEach((f, k) => { note(f, t + k * .07, .75, .05); note(f * 2, t + k * .07, .3, .012); });
            else if (kind === 'right') { note(880, t, .18, .07, 'triangle'); note(1318.5, t + .09, .4, .07, 'triangle'); }
            else if (kind === 'wrong') { note(196, t, .25, .09, 'sawtooth'); note(185, t + .12, .3, .07, 'square'); }
            else if (kind === 'tick') burst(t, .03, .06, 'bandpass', 3200, 3);
            else if (kind === 'tock') { burst(t, .04, .07, 'bandpass', 1800, 3); note(900, t, .05, .03); }
            else if (kind === 'stamp') { const o = ac.createOscillator(), g = ac.createGain(); o.frequency.setValueAtTime(140, t); o.frequency.exponentialRampToValueAtTime(42, t + .22);
                g.gain.setValueAtTime(.32, t); g.gain.exponentialRampToValueAtTime(.0005, t + .4); o.connect(g); g.connect(master); o.start(t); o.stop(t + .45); burst(t, .12, .2, 'lowpass', 1800); }
            else if (kind === 'swish') { const { f, g } = burst(t, .26, .0001, 'bandpass', 700, 1.2); f.frequency.setValueAtTime(700, t); f.frequency.exponentialRampToValueAtTime(4200, t + .2);
                g.gain.cancelScheduledValues(t); g.gain.setValueAtTime(.0001, t); g.gain.exponentialRampToValueAtTime(.1, t + .09); g.gain.exponentialRampToValueAtTime(.0004, t + .26); }
            else if (kind === 'riser') { const { f, g } = burst(t, 1.0, .0001, 'bandpass', 400, 1); f.frequency.setValueAtTime(400, t); f.frequency.exponentialRampToValueAtTime(5000, t + .95);
                g.gain.cancelScheduledValues(t); g.gain.setValueAtTime(.0001, t); g.gain.exponentialRampToValueAtTime(.08, t + .9); g.gain.linearRampToValueAtTime(.0001, t + 1); }
            else if (kind === 'vroom') { const o = ac.createOscillator(), f = ac.createBiquadFilter(), g = ac.createGain(); o.type = 'sawtooth';
                o.frequency.setValueAtTime(55, t); o.frequency.exponentialRampToValueAtTime(130, t + .45); o.frequency.exponentialRampToValueAtTime(50, t + .9);
                f.type = 'lowpass'; f.frequency.value = 700; g.gain.setValueAtTime(.0001, t); g.gain.exponentialRampToValueAtTime(.13, t + .15); g.gain.exponentialRampToValueAtTime(.0005, t + 1);
                o.connect(f); f.connect(g); g.connect(master); o.start(t); o.stop(t + 1.05); }
            else if (kind === 'ring') { for (let k = 0; k < 8; k++) note(k % 2 ? 1568 : 1318.5, t + k * .07, .08, .05); }
            else if (kind === 'shutter') { burst(t, .05, .2, 'highpass', 2200); burst(t + .09, .07, .16, 'highpass', 2200); }
            else if (kind === 'key') burst(t, .035, .07, 'bandpass', 2100 + ((t * 977) % 700), 5);
            else if (kind === 'crash') { burst(t, .5, .25, 'highpass', 3000); for (let k = 0; k < 6; k++) note(2400 + k * 530, t + k * .04, .25, .03, 'triangle'); }
            else if (kind === 'sneeze') { const { f, g } = burst(t, .35, .0001, 'bandpass', 1200, 1.5); f.frequency.setValueAtTime(900, t); f.frequency.exponentialRampToValueAtTime(3200, t + .12);
                g.gain.cancelScheduledValues(t); g.gain.setValueAtTime(.0001, t); g.gain.exponentialRampToValueAtTime(.22, t + .05); g.gain.exponentialRampToValueAtTime(.0005, t + .35); }
            else if (kind === 'boing') { const o = ac.createOscillator(), g = ac.createGain(); o.type = 'triangle'; o.frequency.setValueAtTime(180, t); o.frequency.exponentialRampToValueAtTime(520, t + .12); o.frequency.exponentialRampToValueAtTime(240, t + .4);
                g.gain.setValueAtTime(.1, t); g.gain.exponentialRampToValueAtTime(.0005, t + .45); o.connect(g); g.connect(master); o.start(t); o.stop(t + .5); }
            else if (kind === 'oops') { note(660, t, .15, .06, 'triangle'); note(440, t + .14, .3, .06, 'triangle'); }
            else if (kind === 'tada') { [523, 659, 784, 1047].forEach((f, k) => note(f, t + k * .06, .6, .05, 'triangle')); }
            else if (kind === 'sparkle') { for (let k = 0; k < 6; k++) note(1800 + k * 260, t + k * .05, .3, .025); }
            else if (kind === 'heart') { note(784, t, .3, .05); note(1046, t + .12, .5, .05); }
            else if (kind === 'door') { note(330, t, .3, .05, 'triangle'); burst(t, .25, .08, 'lowpass', 600); }
        });
        const outBuf = await ac.startRendering();
        let peak = 0;
        for (let ch = 0; ch < 2; ch++) { const d = outBuf.getChannelData(ch); for (let i = 0; i < d.length; i++) peak = Math.max(peak, Math.abs(d[i])); }
        const k = peak > 0 ? .93 / peak : 1, fade = Math.round(SR * .3);
        for (let ch = 0; ch < 2; ch++) { const d = outBuf.getChannelData(ch); for (let i = 0; i < d.length; i++) d[i] *= k * Math.min(1, (d.length - 1 - i) / fade); }
        return outBuf;
    };
})();
