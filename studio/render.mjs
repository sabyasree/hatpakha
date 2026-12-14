// The marketing studio (D182): draws the cards and reels the marketing team planned, with no person and no open page.
// Runs in GitHub Actions (.github/workflows/studio.yml), never on the web server:
//   node studio/render.mjs jobs.json out/
// jobs.json is what `php artisan hatpakha:studio list` prints: [{id, format, slides: [...], reel: {...}}].
// Each job gets out/<id>/1.jpg, 2.jpg… (cards, 1080×1350) and, for a reel, out/<id>/reel.mp4 (1080×1920) + cover.jpg.
// A writer's link preview (D337, id "a<author id>", format og) gets out/a<id>/1.jpg at 1200×630.
import { chromium } from 'playwright';
import { spawn, spawnSync } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const [jobsFile, outDir = 'out'] = process.argv.slice(2);
const jobs = JSON.parse(readFileSync(jobsFile, 'utf8'));
const FPS = 25;

/**
 * The music of a reel, written here sample by sample from plain tones, so no music licence or copyright claim is involved
 * (owner, 2026-12-07: "for reels there is no sound… can we add engaging music"). About 100 beats a minute: a dholak-like
 * keherwa beat, a plucked bass on Sa, Dha and Pa, a soft tanpura-like drone, and a santoor-like tune in raga Bhupali
 * (Sa Re Ga Pa Dha). One of four tunes, chosen by the reel's text, so the same post always sounds the same. In a riddle the
 * beat stops while the clock counts down (ticks only), and comes back with the answer.
 */
const RATE = 44100;
const EIGHTH = 0.3;                       // 100 beats a minute
const NOTE = { p: 196, d: 220, S: 261.63, R: 293.66, G: 329.63, P: 392, D: 440, s: 523.25, r: 587.33, g: 659.25, x: 783.99 };
const TUNES = [   // sixteen eighths each (two bars); '-' holds the note before
    ['S R G - P - G R', 'G - R S d - S -'],
    ['G P D - s - D P', 'G - P G R - S -'],
    ['P - G R G P D -', 's D P G R - S -'],
    ['s - D P D - P G', 'R G P - G R S -'],
];
const pick = (text) => [...String(text || '')].reduce((h, c) => (h * 31 + c.codePointAt(0)) % 9973, 7) % TUNES.length;

function music(spec, seconds, onlyEffects = false) {
    const n = Math.ceil(seconds * RATE), L = new Float32Array(n), R = new Float32Array(n);
    const add = (at, len, gain, pan, fn) => {
        const a = Math.floor(at * RATE), b = Math.min(n, a + Math.floor(len * RATE));
        for (let i = Math.max(0, a); i < b; i++) {
            const v = fn((i - a) / RATE) * gain;
            L[i] += v * (1 - pan); R[i] += v * (1 + pan);
        }
    };
    const pluck = (at, hz, len, gain, pan = 0) => add(at, len, gain, pan, (t) =>
        Math.min(1, t * 150) * Math.exp(-3 * t) * (Math.sin(2 * Math.PI * hz * t) + 0.4 * Math.sin(4 * Math.PI * hz * t) * Math.exp(-4 * t) + 0.15 * Math.sin(6 * Math.PI * hz * t) * Math.exp(-6 * t)));
    const bass = (at, hz, gain) => add(at, 0.55, gain, 0, (t) => Math.min(1, t * 200) * Math.exp(-5 * t) * (Math.sin(2 * Math.PI * hz * t) + 0.3 * Math.sin(4 * Math.PI * hz * t)));
    const dha = (at, gain) => add(at, 0.35, gain, -0.1, (t) => Math.exp(-11 * t) * Math.sin(2 * Math.PI * (75 * t + 3 * (1 - Math.exp(-25 * t)))));
    let seed = 1;
    const noise = () => ((seed = (seed * 16807) % 2147483647) / 2147483647) * 2 - 1;
    const na = (at, gain) => { let last = 0; add(at, 0.12, gain, 0.2, (t) => { const x = noise(); const y = x - last; last = x; return Math.exp(-40 * t) * y * 0.6 + Math.exp(-30 * t) * Math.sin(2 * Math.PI * 520 * t) * 0.5; }); };
    const tick = (at) => add(at, 0.07, 0.22, 0, (t) => Math.sin(2 * Math.PI * 880 * t) * (1 - t / 0.07));

    const riddle = spec.t === 'riddle';
    const quiet = riddle ? [6.1, 11.2] : [seconds, seconds];   // the countdown: no beat, no tune
    const playing = (t) => t < quiet[0] || t >= quiet[1];
    const start = 0.6, end = seconds - 1.2;

    // drone through the whole reel
    if (!onlyEffects) add(0, seconds, 1, 0, (t) => (0.75 + 0.25 * Math.sin(2 * Math.PI * 0.21 * t)) *
        (0.045 * Math.sin(2 * Math.PI * 130.81 * t) + 0.03 * Math.sin(2 * Math.PI * 196 * t) + 0.025 * Math.sin(2 * Math.PI * 261.63 * t)));

    // the beat (keherwa: dha ge na ti na ka dhi na) and the bass, one bar = eight eighths
    const roots = [130.81, 110, 98, 130.81];
    for (let k = 0, t = start; t < end && !onlyEffects; k++, t = start + k * EIGHTH) {
        if (!playing(t)) continue;
        const e = k % 8, bar = Math.floor(k / 8);
        if (e === 0 || e === 6) dha(t, 0.5);
        if (e === 3) dha(t, 0.25);
        if (e === 2 || e === 4 || e === 7) na(t, 0.22);
        if (e === 5 || e === 1) na(t, 0.1);
        if (e === 0 || e === 4) bass(t, roots[bar % 4], 0.18);
    }

    // the tune, from the second bar
    const tune = TUNES[pick(riddle ? spec.clue : spec.quote)].join(' ').split(' ');
    const from = start + 8 * EIGHTH;
    for (let k = 0, t = from; t < end - 0.3 && !onlyEffects; k++, t = from + k * EIGHTH) {
        const tok = tune[k % tune.length], high = Math.floor(k / tune.length) % 2 === 1;
        if (!playing(t) || !NOTE[tok]) continue;
        let hold = 1;
        while (tune[(k + hold) % tune.length] === '-' && hold < 4) hold++;
        pluck(t, NOTE[tok], 0.4 + hold * EIGHTH, 0.2, 0.15);
        if (high) pluck(t, NOTE[tok] * 2, 0.3 + hold * EIGHTH, 0.07, -0.25);   // second time round, a soft octave above
    }

    if (riddle) {
        [6.2, 7.2, 8.2, 9.2, 10.2].forEach(tick);
        ['S', 'G', 'P', 's', 'g'].forEach((x, i) => pluck(11.2 + i * 0.12, NOTE[x], 2.5, 0.22, i % 2 ? 0.3 : -0.3));
    } else if (!onlyEffects) {
        pluck(0.15, NOTE.s, 2, 0.12);
    }
    if (!onlyEffects) { pluck(end, NOTE.S, 1.2, 0.18); bass(end, 130.81, 0.18); dha(end, 0.4); }   // a closing Sa

    // a little room (two echoes, crossed), fades at both ends, and a gentle limit
    const d1 = Math.floor(0.11 * RATE), d2 = Math.floor(0.23 * RATE);
    for (let i = n - 1; i >= d2; i--) { L[i] += 0.22 * R[i - d1] + 0.12 * L[i - d2]; R[i] += 0.22 * L[i - d1] + 0.12 * R[i - d2]; }
    const pcm = Buffer.alloc(44 + n * 4), lift = onlyEffects ? 1.6 : 1.35;
    for (let i = 0; i < n; i++) {
        const t = i / RATE, fade = Math.min(1, t / 0.4, (seconds - t) / 1.2);
        for (const [c, v] of [[0, L[i]], [1, R[i]]]) pcm.writeInt16LE(Math.round(32767 * Math.tanh(v * fade * lift) * 0.92), 44 + i * 4 + c * 2);
    }
    pcm.write('RIFF', 0); pcm.writeUInt32LE(36 + n * 4, 4); pcm.write('WAVEfmt ', 8); pcm.writeUInt32LE(16, 16); pcm.writeUInt16LE(1, 20);
    pcm.writeUInt16LE(2, 22); pcm.writeUInt32LE(RATE, 24); pcm.writeUInt32LE(RATE * 4, 28); pcm.writeUInt16LE(4, 32); pcm.writeUInt16LE(16, 34);
    pcm.write('data', 36); pcm.writeUInt32LE(n * 4, 40);
    return pcm;
}

/** D395: the owner's track for this reel (studio/music, fetched by the job), or null for the studio's own tune. */
function track(job) {
    const name = String(job.music || '');
    const file = join(here, 'music', name);
    return /^[a-z0-9]{24}\.(mp3|m4a|aac|ogg|wav)$/.test(name) && existsSync(file) ? file : null;
}

/** How long a sound file runs, in seconds (0 when ffprobe cannot tell). */
function length(file) {
    const r = spawnSync('ffprobe', ['-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', file], { encoding: 'utf8' });
    return parseFloat(r.stdout) || 0;
}

/**
 * The sound: with a track, a part of it (the same part for the same reel), evened to about -14 LUFS, faded in and out,
 * and in a riddle turned down while the clock counts, with the ticks and the answer chime on top. Without, our own tune.
 */
function sound(job, spec, seconds, wav) {
    const song = track(job);
    if (!song) {
        writeFileSync(wav, music(spec, seconds));
        return { inputs: ['-i', wav], filter: null };
    }
    const room = Math.max(0, length(song) - seconds - 1);
    const from = room > 0 ? (([...String(job.id)].reduce((h, c) => (h * 31 + c.charCodeAt(0)) % 997, 3) % 4) * room / 4).toFixed(2) : '0';
    const out = Math.max(0, seconds - 1.5);
    let chain = `[1:a]aresample=44100,loudnorm=I=-14:TP=-1.5:LRA=11,aresample=44100,afade=t=in:st=0:d=0.6,afade=t=out:st=${out}:d=1.5`;
    if (spec.t !== 'riddle') return { inputs: ['-ss', from, '-t', String(seconds), '-i', song], filter: chain + '[a]' };
    writeFileSync(wav, music(spec, seconds, true));
    chain += ",volume='if(between(t,6.1,11.2),0.3,1)':eval=frame[m];[m][2:a]amix=inputs=2:duration=first:normalize=0,alimiter=limit=0.95[a]";
    return { inputs: ['-ss', from, '-t', String(seconds), '-i', song, '-i', wav], filter: chain };
}

async function reel(page, job, file) {
    const spec = job.reel;
    const seconds = await page.evaluate((k) => window.LENGTH[k] ?? 13, spec.t);
    const wav = file.replace(/\.mp4$/, '.wav');
    const audio = sound(job, spec, seconds, wav);
    const ff = spawn('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'image2pipe', '-framerate', String(FPS), '-c:v', 'mjpeg', '-i', '-', ...audio.inputs,
        ...(audio.filter ? ['-filter_complex', audio.filter, '-map', '0:v', '-map', '[a]'] : ['-map', '0:v', '-map', '1:a']),
        '-c:v', 'libx264', '-preset', 'medium', '-crf', '20', '-pix_fmt', 'yuv420p',
        '-r', String(FPS), '-c:a', 'aac', '-b:a', '160k', '-ar', '44100', '-movflags', '+faststart', '-t', String(seconds), file], { stdio: ['pipe', 'inherit', 'inherit'] });
    const done = new Promise((ok, fail) => ff.on('close', (code) => (code === 0 ? ok() : fail(new Error('ffmpeg exit ' + code)))));
    for (let f = 0; f < seconds * FPS; f++) {
        await page.evaluate(([s, t]) => window.draw(s, t), [spec, f / FPS]);
        const shot = await page.locator('#stage').screenshot({ type: 'jpeg', quality: 92 });
        if (!ff.stdin.write(shot)) await new Promise((r) => ff.stdin.once('drain', r));
    }
    ff.stdin.end();
    await done;
    rmSync(wav, { force: true });
}

const browser = await chromium.launch();
let made = 0;
for (const job of jobs) {
    try {
        const dir = join(resolve(outDir), String(job.id));
        mkdirSync(dir, { recursive: true });
        const tall = job.format === 'reel';
        // 720 wide at 1.5× = 1080 pixels: the same picture, drawn faster.
        const page = await browser.newPage({ viewport: { width: 1080, height: tall ? 1920 : 1350 }, deviceScaleFactor: 1 });
        await page.goto(pathToFileURL(join(here, 'template.html')).href);
        await page.evaluate(() => window.ready);
        let n = 0;
        for (const slide of job.slides || []) {
            // D337: a writer's link preview is 1200 × 630
            await page.setViewportSize(job.format === 'og' ? { width: 1200, height: 630 } : { width: 1080, height: 1350 });
            await page.evaluate((s) => window.draw(s, null), slide);
            // D429: wait for the pictures on the slide (a writer's photo comes from the site), at most 15 seconds;
            // one that does not come is left out by the template
            await page.waitForFunction(() => [...document.images].every((i) => i.complete), null, { timeout: 15000 }).catch(() => {});
            await page.locator('#stage').screenshot({ path: join(dir, `${++n}.jpg`), type: 'jpeg', quality: 90 });
        }
        if (tall && job.reel) {
            await page.setViewportSize({ width: 1080, height: 1920 });
            await page.evaluate((s) => window.draw(s, 3), job.reel);
            await page.locator('#stage').screenshot({ path: join(dir, 'cover.jpg'), type: 'jpeg', quality: 90 });
            await reel(page, job, join(dir, 'reel.mp4'));
        }
        await page.close();
        made++;
        console.log(`drawn: ${job.id} (${job.format})`);
    } catch (e) {
        console.error(`failed: ${job.id}: ${e.message}`);   // one bad job never stops the others
    }
}
await browser.close();
console.log(`${made} of ${jobs.length} drawn`);
