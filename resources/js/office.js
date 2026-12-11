// D414: "এআই দলের অফিস", the live 3D office of the AI team in /desk (owner, 2026-12-11). Designed with a panel (3D art
// direction, characters and motion, UX and information, real-time engineering). Everything shown comes from the JSON the
// page gives (App\Support\TeamOffice); nothing here invents work, money or activity. Geometry is built in code: no model
// files, no textures, no workers, no other hosts (CSP). The same information is on the page as an HTML list.
import * as T from 'three';
import '../css/office.css';

// The logo palette (docs/DESIGN.md). No colour outside it; shades come from the lighting.
const P = {
    sky: '#2DAAE2', skyLight: '#7CCBEE', skyDeep: '#1A86C2', skyNight: '#12304A', red: '#CB1B32', redDeep: '#B0162B', redDark: '#7A1022',
    pink: '#F08D90', peach: '#EFC08D', peachLight: '#FBEBD8', peachDeep: '#E39A6A', navy: '#13212C', paper: '#FFFBF4', ink2: '#4D5A63',
    rule: '#E8DCCB', skyTint: '#DDF1FA',
};

// Where everything is (metres; x right, z towards the viewer). Two rows of rooms, deliberately not symmetric.
const ROOMS = {
    writers: { rug: [-11, -7, -3, -2], fill: P.pink, edge: P.redDark, cloth: P.skyDeep, seats: [[-9.6, -5.5], [-7, -5.7], [-4.4, -5.5], [-8.3, -3.1], [-5.7, -3.2]] },
    editorial: { rug: [-2, -7, 4, -2], fill: P.skyTint, edge: P.skyDeep, cloth: P.red, seats: [[-0.5, -5.6], [2.5, -5.5], [1, -3.2]] },
    research: { rug: [5, -7, 11, -2], fill: P.rule, edge: P.ink2, cloth: P.skyNight, seats: [[6.6, -5.6], [9.4, -5.5], [6.5, -3.2], [9.5, -3.1]] },
    studio: { rug: [-10.5, 1.5, -4.5, 6], fill: P.peach, edge: P.peachDeep, cloth: P.pink, seats: [[-9.2, 3.9], [-7.5, 3.2], [-5.8, 3.9]] },
    growth: { rug: [4.5, 1.5, 11, 6], fill: P.skyLight, edge: P.skyNight, cloth: P.skyLight, seats: [[6.2, 3.0], [9.2, 2.9], [6.1, 5.0], [9.3, 5.1]] },
    chief: { seats: [[0.4, 3.4]], cloth: P.navy },
};
const HAIR = [P.navy, P.skyNight, P.redDark, P.ink2];
const ELDERS = ['chief', 'archivist', 'teacher'];
const bn = (v) => String(v).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const usd = (v) => (v > 0 && v < 0.01 ? '<$' + bn('0.01') : '$' + bn(Number(v || 0).toFixed(2)));
const ago = (iso, now) => {
    if (!iso) return '';
    const m = Math.max(0, Math.round((now - new Date(iso).getTime()) / 60000));
    if (m < 1) return 'এইমাত্র';
    if (m < 60) return bn(m) + ' মিনিট আগে';
    if (m < 1440) return bn(Math.round(m / 60)) + ' ঘণ্টা আগে';
    return bn(Math.round(m / 1440)) + ' দিন আগে';
};
const clock = (iso) => bn(new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'Asia/Kolkata' }).format(new Date(iso)));
const hash = (s) => { let h = 7; for (const c of s) h = (h * 31 + c.charCodeAt(0)) % 9973; return h; };
const mounted = new WeakMap();

function mount(root) {
    if (mounted.has(root)) return mounted.get(root);
    const stage = root.querySelector('[data-office-stage]');
    const source = root.querySelector('[data-office-json]');
    if (!stage || !source) return null;
    const ac = new AbortController();
    const on = (el, ev, fn, opt = {}) => el.addEventListener(ev, fn, { ...opt, signal: ac.signal });
    let data = JSON.parse(source.getAttribute('data-office-json') || '{}');
    let still = localStorage.getItem('hp-office-still') === '1' || matchMedia('(prefers-reduced-motion: reduce)').matches;
    const touch = () => { dirty = true; loop(); };   // every change asks for a frame (still mode draws only on demand)
    let selected = null, period = 'month', chiefBy = 'member', dirty = true, raf = 0, hidden = false, misses = 0;

    stage.innerHTML = `
        <div class="hp-o-strip" data-o-strip></div>
        <div class="hp-o-view" data-o-view>
            <canvas class="hp-o-canvas" tabindex="0" role="img" aria-label="অফিসের ত্রিমাত্রিক ছবি। তীর চিহ্নে ঘোরান, + আর − চেপে বড়-ছোট করুন, 0 চাপলে পুরো ঘর। সব তথ্য নিচের তালিকায় আছে।"></canvas>
            <div class="hp-o-labels" data-o-labels></div>
            <p class="hp-o-banner" data-o-banner hidden></p>
            <p class="hp-o-hint">টেনে ঘুরে দেখুন (Shift চেপে টানলে ঘর সরে), চাকা ঘুরিয়ে বড়-ছোট করুন। কোনো টেবিলে টিপলে তার রিপোর্ট, প্রধান সম্পাদকে টিপলে পুরো দল।</p>
            <div class="hp-o-tools">
                <button type="button" class="hp-o-btn" data-o-reset>পুরো ঘর</button>
                <button type="button" class="hp-o-btn" data-o-still aria-pressed="false"></button>
            </div>
            <div class="hp-o-panel" data-o-panel role="dialog" aria-modal="false" hidden></div>
        </div>
        <p class="hp-o-live" role="status" aria-live="polite" data-o-live></p>`;
    const $ = (s) => stage.querySelector(s);
    const canvas = $('canvas'), labels = $('[data-o-labels]'), panel = $('[data-o-panel]'), view = $('[data-o-view]');

    // ---------- renderer ----------
    let renderer = null;
    try {
        if (!canvas.getContext('webgl2') && !canvas.getContext('webgl')) throw new Error('no webgl');
        renderer = new T.WebGLRenderer({ canvas, antialias: true, alpha: false, stencil: false });
    } catch (e) {
        root.classList.add('hp-o-noweb');   // the list below holds everything
        stage.innerHTML = '';
        return null;
    }
    const coarse = matchMedia('(pointer: coarse)').matches;
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, coarse ? 1.5 : 2));
    renderer.outputColorSpace = T.SRGBColorSpace;
    renderer.toneMapping = T.NoToneMapping;   // the palette is binding: no tone curve
    renderer.shadowMap.enabled = !coarse;
    renderer.shadowMap.type = T.PCFShadowMap;
    renderer.shadowMap.autoUpdate = false;
    const scene = new T.Scene();
    scene.background = new T.Color(P.paper);
    const camera = new T.OrthographicCamera(-10, 10, 10, -10, 0.1, 200);
    const narrow = matchMedia('(max-width: 720px)').matches, home = narrow ? 1.6 : 1;
    const cam = { az: 0.7, el: 0.61, zoom: home, target: new T.Vector3(0, 0.6, -0.4), to: null };
    const hemi = new T.HemisphereLight(new T.Color(P.skyTint), new T.Color(P.peach), 1.15);
    const sun = new T.DirectionalLight(new T.Color(P.paper), 1.9);
    sun.position.set(8, 18, 10);
    sun.castShadow = true;
    sun.shadow.mapSize.set(2048, 2048);
    Object.assign(sun.shadow.camera, { left: -17, right: 17, top: 14, bottom: -14, near: 1, far: 50 });
    sun.shadow.bias = -0.0015;
    scene.add(hemi, sun, sun.target);

    // ---------- small builders (shared geometries and materials) ----------
    const mats = new Map(), geos = new Map(), owned = [];
    const mat = (c, o = {}) => {
        const k = c + JSON.stringify(o);
        if (!mats.has(k)) mats.set(k, new T.MeshLambertMaterial({ color: c, flatShading: true, ...o }));
        return mats.get(k);
    };
    const geo = (k, make) => { if (!geos.has(k)) geos.set(k, make()); return geos.get(k); };
    const add = (parent, g, m, x = 0, y = 0, z = 0, shadow = true) => {
        const mesh = new T.Mesh(g, typeof m === 'string' ? mat(m) : m);
        mesh.position.set(x, y, z);
        mesh.castShadow = shadow; mesh.receiveShadow = true;
        parent.add(mesh);
        return mesh;
    };
    const box = (p, w, h, d, c, x, y, z, sh) => add(p, geo(`b${w},${h},${d}`, () => new T.BoxGeometry(w, h, d)), c, x, y, z, sh);
    const cyl = (p, rt, rb, h, c, x, y, z, seg = 14, sh) => add(p, geo(`c${rt},${rb},${h},${seg}`, () => new T.CylinderGeometry(rt, rb, h, seg)), c, x, y, z, sh);
    const ball = (p, r, c, x, y, z, det = 1) => add(p, geo(`i${r},${det}`, () => new T.IcosahedronGeometry(r, det)), c, x, y, z);
    const group = (p, x = 0, y = 0, z = 0) => { const g = new T.Group(); g.position.set(x, y, z); p.add(g); return g; };
    // the hand fan of the logo: a half (or whole) sun of alternating rays, lying flat on y
    const fan = (p, r, rays, arc, h, a = P.red, b = P.pink) => {
        const g = group(p);
        for (let i = 0; i < rays; i++) {
            add(g, geo(`f${r},${rays},${arc},${h},${i}`, () => new T.CylinderGeometry(r, r, h, 3, 1, false, (arc / rays) * i, arc / rays)), i % 2 ? b : a, 0, 0, 0, false);
        }
        return g;
    };

    // ---------- the room ----------
    const room = group(scene);
    box(room, 24.6, 0.3, 16.6, P.peachLight, 0, -0.15, 0, false);
    for (let x = -11.4; x < 12; x += 1.2) box(room, 0.03, 0.01, 16, P.rule, x, 0.006, 0, false);   // floor boards
    // two walls only (back and left), the two-tone wall of an old Kolkata office
    box(room, 24.6, 1.0, 0.25, P.peach, 0, 0.5, -8.2); box(room, 24.6, 2.3, 0.25, P.paper, 0, 2.15, -8.2);
    box(room, 0.25, 1.0, 16.6, P.peach, -12.2, 0.5, 0); box(room, 0.25, 2.3, 16.6, P.paper, -12.2, 2.15, 0);
    box(room, 24.4, 0.12, 0.06, P.peachDeep, 0, 0.06, -8.05, false); box(room, 0.06, 0.12, 16.4, P.peachDeep, -12.05, 0.06, 0, false);
    box(room, 24.4, 0.05, 0.05, P.peachDeep, 0, 1.02, -8.06, false); box(room, 0.05, 0.05, 16.4, P.peachDeep, -12.06, 1.02, 0, false);
    box(room, 24.6, 0.15, 0.2, P.peachDeep, 0, 0.0, 8.2, false); box(room, 0.2, 0.15, 16.6, P.peachDeep, 12.2, 0.0, 0, false);
    // rugs
    for (const [key, r] of Object.entries(ROOMS)) {
        if (!r.rug) continue;
        const [x1, z1, x2, z2] = r.rug, w = x2 - x1, d = z2 - z1;
        add(room, new T.BoxGeometry(w, 0.02, d), r.edge, x1 + w / 2, 0.012, z1 + d / 2, false);
        add(room, new T.BoxGeometry(w - 0.3, 0.02, d - 0.3), r.fill, x1 + w / 2, 0.022, z1 + d / 2, false);
    }
    // the chief's round rug: the fan as a full circle
    const [cx, cz] = ROOMS.chief.seats[0];
    cyl(room, 1.85, 1.85, 0.03, P.peachDeep, cx, 0.015, cz, 40, false);
    cyl(room, 1.72, 1.72, 0.03, P.peachLight, cx, 0.022, cz, 40, false);
    fan(room, 1.5, 16, Math.PI * 2, 0.03).position.set(cx, 0.03, cz);
    cyl(room, 0.55, 0.55, 0.03, P.peach, cx, 0.04, cz, 24, false);
    // the fan emblem on the back wall
    const emblem = fan(room, 1.9, 9, Math.PI, 0.08);
    emblem.rotation.set(Math.PI / 2, Math.PI / 2, 0);   // turned about its own axis first (rays up), then stood against the wall
    emblem.position.set(1, 1.25, -8.03);
    const hub = cyl(room, 0.6, 0.6, 0.1, P.peach, 1, 1.25, -8.02, 20, false); hub.rotation.x = Math.PI / 2;
    box(room, 4.2, 0.12, 0.2, P.peachDeep, 1, 1.19, -8.0, false);
    // three tall windows with louvred shutters
    const panes = [];
    for (const wx of [-8.6, -4.6, 8.4]) {
        box(room, 1.9, 2.2, 0.06, P.peachDeep, wx, 2.0, -8.05, false);
        panes.push(box(room, 1.6, 1.9, 0.07, mat(P.skyTint, { emissive: new T.Color(P.skyTint), emissiveIntensity: 0.35 }), wx, 2.0, -8.04, false));
        box(room, 0.05, 1.9, 0.09, P.peachDeep, wx, 2.0, -8.03, false);
        for (const side of [-1, 1]) {
            const sh = group(room, wx + side * 1.22, 2.0, -7.98);
            box(sh, 0.5, 1.95, 0.04, P.skyDeep, 0, 0, 0, false);
            for (let i = 0; i < 9; i++) box(sh, 0.42, 0.05, 0.05, P.sky, 0, -0.8 + i * 0.2, 0.01, false);
        }
    }
    // the wall clock (real Kolkata time)
    const clockG = group(room, 5.2, 2.5, -8.0);
    const face = cyl(clockG, 0.48, 0.48, 0.06, P.navy, 0, 0, 0, 24, false); face.rotation.x = Math.PI / 2;
    const face2 = cyl(clockG, 0.42, 0.42, 0.07, P.paper, 0, 0, 0.01, 24, false); face2.rotation.x = Math.PI / 2;
    const hh = group(clockG, 0, 0, 0.06), mh = group(clockG, 0, 0, 0.07);
    box(hh, 0.05, 0.22, 0.02, P.navy, 0, 0.11, 0, false); box(mh, 0.035, 0.34, 0.02, P.red, 0, 0.17, 0, false);
    // bookshelves on the left wall
    for (const z of [-6.2, -3.6]) {
        const sh = group(room, -11.85, 0, z);
        box(sh, 0.45, 2.4, 2.3, P.peachDeep, 0, 1.2, 0);
        for (let row = 0; row < 4; row++) {
            box(sh, 0.4, 0.5, 2.1, P.redDark, 0.04, 0.38 + row * 0.56, 0, false).material = mat(P.navy);
            let zz = -0.98, i = 0;
            while (zz < 0.9) {
                const w = 0.08 + ((hash(`${z}${row}${i}`) % 5) * 0.02), h = 0.3 + (hash(`h${z}${row}${i}`) % 4) * 0.04;
                const b = box(sh, 0.3, h, w, [P.redDark, P.skyDeep, P.peach, P.paper, P.pink, P.sky][hash(`c${z}${row}${i}`) % 6], 0.1, 0.14 + row * 0.56 + h / 2, zz + w / 2, false);
                if (hash(`l${z}${row}${i}`) % 9 === 0) b.rotation.x = 0.25;
                zz += w + 0.012; i++;
            }
        }
    }
    // the notice board: one slip per waiting piece of work (at most 12)
    const board = group(room, -12.02, 1.9, 1.2);
    box(board, 0.08, 1.5, 2.5, P.peachDeep, 0, 0, 0, false); box(board, 0.09, 1.34, 2.34, P.peachLight, 0.01, 0, 0, false);
    const slips = [];
    for (let i = 0; i < 12; i++) {
        const s = box(board, 0.02, 0.34, 0.3, [P.paper, P.skyTint, P.pink][i % 3], 0.07, 0.36 - Math.floor(i / 6) * 0.62, -0.95 + (i % 6) * 0.38, false);
        s.rotation.x = ((hash('s' + i) % 9) - 4) * 0.02;
        box(s, 0.03, 0.05, 0.05, P.red, 0.005, 0.13, 0, false);
        slips.push(s);
    }
    // the tea corner
    const tea = group(room, -11.1, 0, 6.6);
    box(tea, 0.7, 0.06, 1.3, P.peach, 0, 0.72, 0); for (const [a, b] of [[-0.3, -0.58], [0.3, -0.58], [-0.3, 0.58], [0.3, 0.58]]) box(tea, 0.06, 0.72, 0.06, P.peachDeep, a, 0.36, b);
    cyl(tea, 0.14, 0.17, 0.24, P.ink2, 0, 0.87, -0.35); cyl(tea, 0.05, 0.05, 0.08, P.navy, 0, 1.03, -0.35, 8);
    const spout = cyl(tea, 0.025, 0.035, 0.2, P.ink2, 0.17, 0.9, -0.35, 6); spout.rotation.z = -0.9;
    for (let i = 0; i < 6; i++) cyl(tea, 0.055, 0.035, 0.09, P.peachDeep, -0.12 + (i % 2) * 0.24, 0.795, 0.05 + Math.floor(i / 2) * 0.17, 8);
    cyl(tea, 0.1, 0.1, 0.22, P.skyTint, 0.1, 0.86, 0.52, 10);
    const steam = [0, 1, 2].map((i) => ball(tea, 0.05, (() => { const m = new T.MeshLambertMaterial({ color: P.paper, transparent: true, opacity: 0.8 }); owned.push(m); return m; })(), 0.26, 1.05 + i * 0.12, -0.35, 0));
    // plants (the palette has no green: sky foliage) and floor lamps
    for (const [x, z, s] of [[11.2, -7.2, 1], [-2.6, -7.3, 0.8], [11.3, 7.2, 1.1], [-11.2, 0.0, 0.7]]) {
        const pl = group(room, x, 0, z); pl.scale.setScalar(s);
        cyl(pl, 0.34, 0.24, 0.5, P.peachDeep, 0, 0.25, 0, 10);
        ball(pl, 0.5, P.skyDeep, 0, 1.0, 0, 0); ball(pl, 0.38, P.sky, 0.22, 1.42, 0.1, 0); ball(pl, 0.3, P.skyDeep, -0.2, 1.5, -0.1, 0);
        cyl(pl, 0.05, 0.05, 0.4, P.redDark, 0, 0.65, 0, 6);
    }
    const shades = [];
    for (const [x, z] of [[4.4, -7.4], [-3.4, 6.9], [11.4, 0.4]]) {
        const l = group(room, x, 0, z);
        cyl(l, 0.22, 0.26, 0.05, P.navy, 0, 0.025, 0, 12); cyl(l, 0.025, 0.025, 1.7, P.navy, 0, 0.87, 0, 6);
        shades.push(cyl(l, 0.2, 0.34, 0.4, mat(P.peachLight, { emissive: new T.Color(P.peach), emissiveIntensity: 0.25 }), 0, 1.85, 0, 12));
    }
    room.traverse((o) => { o.matrixAutoUpdate = false; o.updateMatrix(); });
    [hh, mh, ...steam].forEach((o) => { o.matrixAutoUpdate = true; });   // the clock hands and the steam move

    // ---------- desks and characters ----------
    const seats = new Map();
    const buildProp = (key, desk, body, extras) => {
        const d = group(desk, 0.5, 0.75, 0.12);   // on the desk, at the viewer's side
        switch (key) {
            case 'editor': for (let i = 0; i < 3; i++) box(d, 0.26, 0.015, 0.34, P.paper, i * 0.01, 0.01 + i * 0.02, 0).rotation.y = i * 0.12; cyl(d, 0.035, 0.05, 0.1, P.red, 0.2, 0.05, 0.1, 8); break;
            case 'proofreader': { box(d, 0.26, 0.015, 0.34, P.paper, 0, 0.01, 0); const p = cyl(d, 0.014, 0.014, 0.26, P.red, 0.05, 0.03, 0.02, 6); p.rotation.set(Math.PI / 2, 0, 0.5); break; }
            case 'plagiarism': { const t = add(d, geo('lens', () => new T.TorusGeometry(0.09, 0.02, 6, 14)), P.navy, 0, 0.03, 0); t.rotation.x = Math.PI / 2; const h = cyl(d, 0.015, 0.015, 0.16, P.navy, 0.13, 0.03, 0.1, 6); h.rotation.set(Math.PI / 2, 0, -0.9); break; }
            case 'serial_mystery': box(d, 0.2, 0.03, 0.05, P.navy, 0, 0.015, 0); add(d, geo('keyr', () => new T.TorusGeometry(0.05, 0.016, 6, 10)), P.navy, -0.14, 0.02, 0).rotation.x = Math.PI / 2; break;
            case 'serial_ghost': cyl(d, 0.04, 0.04, 0.16, P.paper, 0, 0.08, 0, 8); extras.flame = ball(d, 0.035, mat(P.peach, { emissive: new T.Color(P.peach), emissiveIntensity: 0.9 }), 0, 0.2, 0, 0); break;
            case 'serial_family': cyl(d, 0.055, 0.04, 0.09, P.peachDeep, -0.07, 0.045, 0, 8); cyl(d, 0.055, 0.04, 0.09, P.pink, 0.07, 0.045, 0.03, 8); break;
            case 'serial_detective': { const h = group(body.head, 0, 0.17, 0); cyl(h, 0.3, 0.3, 0.025, P.navy, 0, 0, 0, 14); cyl(h, 0.16, 0.19, 0.13, P.navy, 0, 0.07, 0, 12); cyl(h, 0.195, 0.195, 0.03, P.red, 0, 0.025, 0, 12); break; }
            case 'copywriter': box(d, 0.3, 0.02, 0.2, P.peachLight, 0, 0.01, 0).rotation.y = 0.3; cyl(d, 0.03, 0.03, 0.025, P.red, 0, 0.03, 0, 8); break;
            case 'designer': { const e = group(desk, 1.15, 0, -0.3); e.rotation.y = -0.5; for (const s of [-1, 1]) { const l = cyl(e, 0.025, 0.025, 1.5, P.peachDeep, s * 0.22, 0.72, 0.05, 5); l.rotation.z = s * -0.12; } cyl(e, 0.025, 0.025, 1.4, P.peachDeep, 0, 0.68, -0.25, 5).rotation.x = -0.3; box(e, 0.7, 0.9, 0.04, P.paper, 0, 1.05, 0.08); box(e, 0.24, 0.3, 0.02, P.red, -0.16, 1.2, 0.11); box(e, 0.2, 0.2, 0.02, P.sky, 0.15, 1.12, 0.11); cyl(e, 0.12, 0.12, 0.02, P.peach, 0.05, 0.85, 0.11, 12).rotation.x = Math.PI / 2; break; }
            case 'narrator': { cyl(d, 0.07, 0.09, 0.02, P.navy, 0, 0.01, 0, 10); cyl(d, 0.012, 0.012, 0.3, P.navy, 0, 0.15, 0, 5); extras.mic = ball(d, 0.06, P.ink2, 0, 0.33, 0, 1); const hp = add(body.head, geo('hp', () => new T.TorusGeometry(0.22, 0.025, 6, 14, Math.PI)), P.navy, 0, 0.02, 0); hp.rotation.y = Math.PI / 2; for (const s of [-1, 1]) cyl(body.head, 0.06, 0.06, 0.05, P.red, s * 0.22, 0, 0, 8).rotation.z = Math.PI / 2; break; }
            case 'teacher': { const s = box(d, 0.3, 0.24, 0.03, P.navy, 0, 0.13, -0.05); s.rotation.x = -0.25; box(d, 0.34, 0.03, 0.04, P.peachDeep, 0, 0.02, -0.02); box(d, 0.08, 0.02, 0.02, P.paper, 0.1, 0.01, 0.12); break; }
            case 'marketing': { const c = add(d, geo('mega', () => new T.CylinderGeometry(0.03, 0.13, 0.28, 10)), P.red, 0, 0.12, 0); c.rotation.z = Math.PI / 2 - 0.3; box(d, 0.04, 0.1, 0.04, P.navy, -0.06, 0.04, 0); break; }
            case 'seo': cyl(d, 0.015, 0.015, 0.36, P.navy, 0, 0.18, 0, 5); box(d, 0.2, 0.05, 0.015, P.sky, 0.08, 0.32, 0); box(d, 0.2, 0.05, 0.015, P.peach, -0.08, 0.25, 0); box(d, 0.2, 0.05, 0.015, P.pink, 0.08, 0.18, 0); break;
            case 'relations': box(d, 0.2, 0.14, 0.04, P.skyTint, -0.06, 0.16, 0); box(d, 0.18, 0.12, 0.04, P.peachLight, 0.1, 0.08, 0.06); break;
            case 'contest': cyl(d, 0.07, 0.07, 0.02, P.navy, 0, 0.01, 0, 10); cyl(d, 0.015, 0.015, 0.1, P.peach, 0, 0.07, 0, 6); cyl(d, 0.1, 0.045, 0.14, P.peach, 0, 0.19, 0, 10); break;
            case 'strategist': box(d, 0.34, 0.02, 0.34, P.paper, 0, 0.01, 0); for (const [a, b, c] of [[-0.09, -0.08, P.navy], [0.08, -0.05, P.red], [-0.03, 0.09, P.navy], [0.1, 0.1, P.red]]) cyl(d, 0.012, 0.03, 0.08, c, a, 0.06, b, 6); break;
            case 'scout': for (const s of [-1, 1]) cyl(d, 0.045, 0.055, 0.16, P.navy, s * 0.055, 0.055, 0, 8).rotation.x = Math.PI / 2; break;
            case 'analyst': box(d, 0.07, 0.12, 0.07, P.sky, -0.1, 0.06, 0); box(d, 0.07, 0.22, 0.07, P.pink, 0, 0.11, 0); box(d, 0.07, 0.3, 0.07, P.red, 0.1, 0.15, 0); break;
            case 'archivist': box(d, 0.03, 0.2, 0.14, P.navy, -0.14, 0.1, 0); [P.redDark, P.skyDeep, P.peachDeep, P.pink].forEach((c, i) => box(d, 0.05, 0.17 + (i % 2) * 0.03, 0.13, c, -0.09 + i * 0.056, 0.09 + (i % 2) * 0.015, 0)); break;
            default: break;
        }
    };
    const buildCharacter = (parent, key, room, index, standing) => {
        const skin = index % 2 ? P.peach : P.peachDeep, hairC = ELDERS.includes(key) ? P.ink2 : HAIR[(hash(key) + index) % 3];
        const c = group(parent);
        const seatY = standing ? 0.72 : 0.47;
        if (standing) for (const s of [-1, 1]) { cyl(c, 0.065, 0.065, 0.72, P.skyNight, s * 0.09, 0.36, 0, 8); box(c, 0.11, 0.06, 0.2, P.navy, s * 0.09, 0.03, 0.04); }
        else for (const s of [-1, 1]) box(c, 0.13, 0.12, 0.36, P.skyNight, s * 0.1, seatY + 0.04, 0.17);
        const upper = group(c, 0, seatY, 0);
        cyl(upper, 0.15, 0.2, 0.5, room.cloth, 0, 0.27, 0, 10);
        cyl(upper, 0.06, 0.07, 0.06, skin, 0, 0.55, 0, 8);
        const head = group(upper, 0, 0.76, 0);
        ball(head, 0.2, skin, 0, 0, 0, 1);
        const style = (hash(key) + index) % 4;
        const cap = ball(head, 0.21, hairC, 0, 0.045, -0.035, 1); cap.scale.set(1, 0.82, 1);
        if (style === 1) ball(head, 0.09, hairC, 0, 0.16, -0.16, 0);
        if (style === 2) for (const s of [-1, 1]) box(head, 0.06, 0.24, 0.2, hairC, s * 0.19, -0.06, -0.03);
        if (style === 3) cyl(head, 0.04, 0.025, 0.34, hairC, 0, -0.16, -0.2, 6).rotation.x = 0.25;
        const eyes = [-1, 1].map((s) => ball(head, 0.024, P.navy, s * 0.075, 0.0, 0.188, 0));
        if (ELDERS.includes(key)) for (const s of [-1, 1]) { const g = add(head, geo('gl', () => new T.TorusGeometry(0.045, 0.009, 5, 10)), P.navy, s * 0.075, 0, 0.2); g.castShadow = false; }
        const arms = [-1, 1].map((s) => {
            const a = group(upper, s * 0.205, 0.46, 0);
            cyl(a, 0.05, 0.045, 0.3, room.cloth, 0, -0.15, 0, 7); ball(a, 0.055, skin, 0, -0.32, 0, 0);
            return a;
        });
        const bang = group(c, 0, seatY + 1.32, 0);   // "!" above the head: needs the owner
        box(bang, 0.09, 0.26, 0.09, P.red, 0, 0.12, 0, false); box(bang, 0.09, 0.09, 0.09, P.red, 0, -0.1, 0, false);
        bang.visible = false;
        return { c, upper, head, arms, eyes, bang, seatY };
    };
    const buildSeat = (m, index) => {
        const room = ROOMS[m.room] || ROOMS.chief, at = room.seats[index % room.seats.length], isChief = m.key === 'chief';
        const g = group(scene, at[0], 0, at[1]);
        const yaw = isChief ? -0.15 : (((hash(m.key) % 7) - 3) * 0.045);
        const extras = {};
        const ring = add(g, geo('ring', () => new T.RingGeometry(0.98, 1.12, 44)), new T.MeshBasicMaterial({ color: P.skyDeep, transparent: true, opacity: 0.9 }), 0, 0.05, isChief ? 0 : -0.25, false);
        ring.rotation.x = -Math.PI / 2; ring.receiveShadow = false; ring.renderOrder = 2;
        owned.push(ring.material);
        const inner = group(g); inner.rotation.y = yaw;
        let body, screen = null, lamp = null;
        if (isChief) {
            body = buildCharacter(inner, m.key, room, index, true);
            const shawl = box(body.upper, 0.12, 0.6, 0.34, P.red, 0, 0.3, 0); shawl.rotation.z = 0.55; shawl.scale.set(1, 1, 1.02);
            extras.fan = fan(body.arms[1], 0.3, 7, Math.PI, 0.02); extras.fan.rotation.set(Math.PI / 2, 0, 0); extras.fan.position.set(0, -0.36, 0.04);
        } else {
            cyl(g, 1.15, 1.15, 0.02, P.paper, 0, 0.035, -0.25, 36, false);   // the desk mat: rings read on every rug
            box(inner, 1.5, 0.06, 0.75, P.peach, 0, 0.72, 0);
            for (const [a, b] of [[-0.68, -0.3], [0.68, -0.3], [-0.68, 0.3], [0.68, 0.3]]) box(inner, 0.07, 0.7, 0.07, P.peachDeep, a, 0.35, b);
            box(inner, 1.4, 0.3, 0.04, P.peachDeep, 0, 0.52, 0.33);
            const ch = group(inner, 0, 0, -0.72);
            box(ch, 0.5, 0.07, 0.48, P.skyNight, 0, 0.44, 0); box(ch, 0.5, 0.6, 0.07, P.skyNight, 0, 0.78, -0.22); cyl(ch, 0.035, 0.035, 0.42, P.ink2, 0, 0.21, 0, 6); cyl(ch, 0.24, 0.24, 0.04, P.ink2, 0, 0.02, 0, 10);
            const mon = group(inner, -0.42, 0.75, 0.0); mon.rotation.y = 0.75;
            cyl(mon, 0.1, 0.12, 0.02, P.ink2, 0, 0.01, 0, 10); box(mon, 0.05, 0.16, 0.05, P.ink2, 0, 0.09, 0);
            box(mon, 0.05, 0.36, 0.56, P.navy, 0, 0.33, 0);
            const sm = new T.MeshLambertMaterial({ color: P.navy, emissive: new T.Color(P.skyLight), emissiveIntensity: 0 }); owned.push(sm);
            screen = add(mon, geo('scr', () => new T.BoxGeometry(0.012, 0.3, 0.5)), sm, 0.03, 0.33, 0, false);
            const lg = group(inner, 0.6, 0.75, -0.22);
            cyl(lg, 0.07, 0.08, 0.02, P.navy, 0, 0.01, 0, 8); const arm = cyl(lg, 0.012, 0.012, 0.34, P.navy, -0.05, 0.17, 0, 5); arm.rotation.z = 0.3;
            const lm = new T.MeshLambertMaterial({ color: P.paper, flatShading: true, emissive: new T.Color(P.peach), emissiveIntensity: 0 }); owned.push(lm);
            lamp = add(lg, geo('shade', () => new T.CylinderGeometry(0.04, 0.11, 0.12, 10)), lm, -0.12, 0.34, 0.02); lamp.rotation.z = 0.5;
            cyl(inner, 0.045, 0.03, 0.075, P.peachDeep, 0.2, 0.79, -0.12, 8);   // a clay cup of tea
            box(inner, 0.42, 0.02, 0.16, P.ink2, -0.02, 0.76, -0.2);   // keyboard
            const cg = group(inner, 0, 0, -0.66); cg.rotation.y = -0.3;
            body = buildCharacter(cg, m.key, room, index, false);
            buildProp(m.key, inner, body, extras);
        }
        const seat = { key: m.key, g, ring, body, screen, lamp, extras, phase: (hash(m.key) % 100) / 100 * 6.28, pose: { lean: 0, armL: -0.9, armR: -0.9, armZ: 0, turn: 0, bang: 0 },
            box: new T.Box3().setFromCenterAndSize(new T.Vector3(at[0], 0.85, at[1] - (isChief ? 0 : 0.3)), new T.Vector3(isChief ? 1.5 : 2.0, 1.9, isChief ? 1.5 : 2.0)),
            anchor: new T.Vector3(at[0], 0, at[1] + (isChief ? 0.9 : 0.72)), state: m.state, isChief };
        seats.set(m.key, seat);
    };
    const counts = {};
    (data.members || []).forEach((m) => { counts[m.room] = (counts[m.room] || 0) + 1; buildSeat(m, counts[m.room] - 1); });
    const signs = [];
    (data.rooms || []).forEach((r) => {
        const rug = ROOMS[r.key]?.rug; if (!rug) return;
        const el = document.createElement('span'); el.className = 'hp-o-sign'; el.textContent = r.name; labels.appendChild(el);
        signs.push({ el, at: new T.Vector3(rug[0] + 0.5, 0.02, rug[1] + 0.1) });
    });

    // ---------- labels (real HTML over the canvas) ----------
    const pills = new Map();
    for (const m of data.members || []) {
        const b = document.createElement('button');
        b.type = 'button'; b.className = 'hp-o-pill'; b.dataset.key = m.key;
        b.innerHTML = '<span class="hp-o-mark" aria-hidden="true"></span><span class="hp-o-name"></span><span class="hp-o-count"></span><span class="hp-o-last"></span>';
        on(b, 'click', () => select(m.key, true));
        on(b, 'mouseenter', () => { hover = m.key; touch(); }); on(b, 'mouseleave', () => { hover = null; touch(); });
        labels.appendChild(b); pills.set(m.key, b);
    }
    let hover = null;
    const member = (k) => (data.members || []).find((m) => m.key === k);

    // ---------- data to the scene ----------
    function apply(first = false) {
        const now = new Date(data.at || Date.now()).getTime(), t = data.team || {};
        let waiting = 0;
        for (const m of data.members || []) {
            const s = seats.get(m.key), b = pills.get(m.key); if (!s || !b) continue;
            s.state = m.state; s.needs = m.needs;
            waiting += m.waiting || 0;
            b.className = 'hp-o-pill is-' + m.state + (selected === m.key ? ' is-open' : '');
            b.querySelector('.hp-o-mark').textContent = m.mark;
            b.querySelector('.hp-o-name').textContent = m.short;
            b.querySelector('.hp-o-count').textContent = m.state === 'ready' ? 'নতুন' : (m.waiting ? bn(m.waiting) : '');
            const j = m.jobs?.[0];
            b.querySelector('.hp-o-last').textContent = j ? `${j.what} · ${ago(j.at, now)}` : 'এখনও কোনো কাজ হয়নি';
            b.setAttribute('aria-label', `${m.name}: ${m.word}${m.waiting ? ', ' + bn(m.waiting) + 'টি কাজ বাকি' : ''}`);
        }
        slips.forEach((s, i) => { s.visible = i < Math.min(12, waiting); });
        const off = !t.enabled || t.paused;
        const hour = Number(new Intl.DateTimeFormat('en-GB', { hour: 'numeric', hour12: false, timeZone: 'Asia/Kolkata' }).format(new Date(now)));
        const evening = hour >= 17 || hour < 6;
        sun.intensity = off ? 1.0 : evening ? 1.55 : 1.9; hemi.intensity = off ? 0.85 : evening ? 1.05 : 1.15;
        sun.color.set(evening && !off ? P.peachLight : P.paper);
        shades.forEach((s) => { s.material.emissiveIntensity = off ? 0 : evening ? 0.9 : 0.25; });
        panes.forEach((p) => { p.material.emissiveIntensity = evening ? 0.05 : 0.35; });
        const banner = $('[data-o-banner]');
        const msg = !t.enabled ? 'এআই বন্ধ আছে। দল এখন কোনো কাজ করছে না।' : t.paused ? 'পুরো দল থামানো আছে।' : t.clockStopped ? `ঘড়ি থেমে আছে · শেষ কাজ ${ago(t.heartbeat, now)}` : '';
        banner.hidden = !msg; banner.textContent = msg;
        renderStrip();
        if (selected) renderPanel();
        if (still) seats.forEach((s) => pose(s, 0, 1));
        renderer.shadowMap.needsUpdate = true; touch();
        if (first) return;
    }
    const keepFocus = (box, draw) => {
        const a = box.contains(document.activeElement) ? document.activeElement : null;
        const sel = a && ['oOpen', 'oPeriod', 'oBy'].map((k) => (a.dataset[k] ? `[data-${k.replace(/[A-Z]/g, (c) => '-' + c.toLowerCase())}="${a.dataset[k]}"]` : '')).join('') || (a?.hasAttribute('data-o-close') ? '[data-o-close]' : a ? 'a' : '');
        draw();
        if (sel) box.querySelector(sel)?.focus({ preventScroll: true });
    };
    function renderStrip() {
        const t = data.team || {}, el = stage.querySelector('[data-o-strip]'); if (!el) return;
        const state = !t.enabled ? '‖ এআই বন্ধ' : t.paused ? '‖ দল থামানো' : `◉ দল কাজ করছে · এখন ${bn(t.working || 0)} জন ব্যস্ত`;
        keepFocus(el, () => { el.innerHTML = `
            <button type="button" class="hp-o-chip" data-o-open="chief">${esc(state)}</button>
            <button type="button" class="hp-o-chip ${t.needs ? 'is-need' : ''}" data-o-open="chief">${t.needs ? '? আপনাকে দরকার: ' + bn(t.needs) : '✓ আপনাকে এখন দরকার নেই'}</button>
            <button type="button" class="hp-o-chip" data-o-open="chief">আজ ${usd(t.today)} · এই মাসে ${usd(t.month)}</button>
            <span class="hp-o-more">এই মাসে কাজ ${bn((t.monthJobs || 0).toLocaleString('en-IN'))} · মাস শেষে আনুমানিক ${usd(t.forecast)}${t.next?.[0] ? ` · পরের কাজ: ${esc(t.next[0].title)} · ${clock(t.next[0].at)}` : ''}</span>`; });
    }

    // ---------- the side panel ----------
    const costBlock = (c, share) => `
        <div class="hp-o-tabs" role="group" aria-label="সময়">${[['today', 'আজ'], ['week', '৭ দিন'], ['month', 'এই মাস']].map(([k, l]) => `<button type="button" class="hp-o-tab" data-o-period="${k}" aria-pressed="${period === k}">${l}</button>`).join('')}</div>
        <p class="hp-o-big">${usd(c.usd)} <span>${bn(c.jobs)}টি কাজ</span></p>
        ${share != null && period === 'month' ? `<p class="hp-o-share">দলের মোট খরচের ${bn(share)}%<i style="--w:${Math.min(100, share)}%"></i></p>` : ''}`;
    const table = (head, rows) => rows.length ? `<table class="hp-o-table"><thead><tr>${head.map((h, i) => `<th${i ? ' class="n"' : ''}>${h}</th>`).join('')}</tr></thead><tbody>${rows.join('')}</tbody></table>` : '<p class="hp-o-none">এই সময়ে কোনো খরচ নেই।</p>';
    const reqWord = { asking: 'আপনার উত্তর চাই', failed: 'কাজ হয়নি', done: 'আপনার দেখার জন্য তৈরি', running: 'চলছে', queued: 'অপেক্ষায়' };
    function renderPanel() {
        const m = member(selected); if (!m) return;
        const now = new Date(data.at || Date.now()).getTime(), t = data.team || {}, isChief = m.key === 'chief', teamUrl = root.dataset.teamUrl || '#';
        const head = `<header><div><h2 id="hp-o-title">${esc(isChief ? 'পুরো দল' : m.name)}</h2><p class="hp-o-state is-${m.state}"><span aria-hidden="true">${m.mark}</span> ${esc(m.word)}</p></div><button type="button" class="hp-o-x" data-o-close aria-label="বন্ধ">×</button></header><p class="hp-o-role">${esc(m.role)}</p>`;
        const j = m.jobs?.[0];
        const nowBlock = `<section><h3>${m.state === 'working' ? 'এখন' : 'শেষ কাজ'}</h3>${j ? `<p><b>${esc(j.what)}</b>${j.title ? ` · “${esc(j.title)}”` : ''} · ${ago(j.at, now)}</p>` : '<p class="hp-o-none">এখনও কোনো কাজ হয়নি।</p>'}</section>`;
        const reqs = (list) => list.map((r) => `<li><b>${esc(reqWord[r.status] || r.status)}</b>${r.text ? ': ' + esc(r.text) : ''} <span>${ago(r.at, now)}</span></li>`).join('');
        let body = '';
        if (isChief) {
            const all = (data.members || []).flatMap((x) => x.requests || []).filter((r) => ['asking', 'done', 'failed'].includes(r.status));
            const others = (data.members || []).filter((x) => x.key !== 'chief');
            const byMember = [...(data.members || [])].filter((x) => x.cost[period].usd > 0).sort((a, b) => b.cost[period].usd - a.cost[period].usd)
                .map((x) => `<tr><td><button type="button" class="hp-o-link" data-o-open="${x.key}">${esc(x.name)}</button></td><td class="n">${bn(x.cost[period].jobs)}</td><td class="n">${usd(x.cost[period].usd)}</td></tr>`);
            const kinds = {};
            for (const x of data.members || []) for (const r of x.cost[period].by) { kinds[r.what] = kinds[r.what] || { n: 0, usd: 0 }; kinds[r.what].n += r.n; kinds[r.what].usd += r.usd; }
            const byKind = Object.entries(kinds).sort((a, b) => b[1].usd - a[1].usd).map(([w, r]) => `<tr><td>${esc(w)}</td><td class="n">${bn(r.n)}</td><td class="n">${usd(r.usd)}</td></tr>`);
            const total = { usd: (data.members || []).reduce((a, x) => a + x.cost[period].usd, 0), jobs: (data.members || []).reduce((a, x) => a + x.cost[period].jobs, 0) };
            const queues = others.flatMap((x) => (x.queues || []).map((q) => `<li>${esc(q.label)} <b>${bn(q.n)}</b> <span>${esc(x.short)}</span></li>`));
            body = `
                <section><h3>আপনাকে দরকার</h3>${(t.alerts || []).length || all.length ? `<ul class="hp-o-list">${(t.alerts || []).map((a) => `<li><b>সতর্কতা</b>: ${esc(a.title)} <span>${ago(a.at, now)}</span></li>`).join('')}${reqs(all)}</ul><a class="hp-o-go" href="${esc(teamUrl)}">উত্তর দিন / দেখুন →</a>` : '<p class="hp-o-none">✓ আপনাকে এখন দরকার নেই।</p>'}</section>
                <section><h3>খরচ</h3>${costBlock(total, null)}<p class="hp-o-fore">মাস শেষে আনুমানিক ${usd(t.forecast)} <span>(গত ৭ দিনের গড় ধরে হিসাব)</span></p>
                    <div class="hp-o-tabs" role="group" aria-label="কীভাবে দেখবেন"><button type="button" class="hp-o-tab" data-o-by="member" aria-pressed="${chiefBy === 'member'}">সদস্য অনুযায়ী</button><button type="button" class="hp-o-tab" data-o-by="kind" aria-pressed="${chiefBy === 'kind'}">কাজ অনুযায়ী</button></div>
                    ${chiefBy === 'member' ? table(['সদস্য', 'কতবার', 'খরচ'], byMember) : table(['কাজ', 'কতবার', 'খরচ'], byKind)}</section>
                <section><h3>যে কাজ বাকি</h3>${queues.length ? `<ul class="hp-o-list">${queues.join('')}</ul><p class="hp-o-note">দল এগুলো ধীরে ধীরে শেষ করছে; আপনাকে কিছু করতে হবে না।</p>` : '<p class="hp-o-none">কোনো কাজ জমে নেই।</p>'}${t.batch ? `<p class="hp-o-note">অর্ধেক দামের রাতের কাজে অপেক্ষায়: ${bn(t.batch)}</p>` : ''}</section>
                <section><h3>পরের কাজ</h3>${(t.next || []).length ? `<ul class="hp-o-list">${t.next.map((e) => `<li><b>${esc(e.title)}</b> · ${clock(e.at)} <span>${esc((e.who || []).join(', '))}</span></li>`).join('')}</ul>` : '<p class="hp-o-none">সূচি পাওয়া যায়নি।</p>'}</section>`;
        } else {
            const c = m.cost[period];
            body = `${nowBlock}
                ${(m.requests || []).length ? `<section><h3>আপনার দেওয়া কাজ</h3><ul class="hp-o-list">${reqs(m.requests)}</ul><a class="hp-o-go" href="${esc(teamUrl)}">উত্তর দিন / দেখুন →</a></section>` : ''}
                <section><h3>যে কাজ বাকি</h3>${(m.queues || []).length ? `<ul class="hp-o-list">${m.queues.map((q) => `<li>${esc(q.label)} <b>${bn(q.n)}</b></li>`).join('')}</ul><p class="hp-o-note">দল এগুলো ধীরে ধীরে শেষ করছে; আপনাকে কিছু করতে হবে না।</p>` : '<p class="hp-o-none">কোনো কাজ জমে নেই।</p>'}</section>
                <section><h3>খরচ</h3>${costBlock(c, m.share)}<h4>কোন কাজে</h4>${table(['কাজ', 'কতবার', 'খরচ'], c.by.map((r) => `<tr><td>${esc(r.what)}</td><td class="n">${bn(r.n)}</td><td class="n">${usd(r.usd)}</td></tr>`))}</section>
                <section><h3>সাম্প্রতিক কাজ</h3>${(m.jobs || []).length ? `<ul class="hp-o-list">${m.jobs.map((x) => `<li><b>${esc(x.what)}</b>${x.title ? ` · “${esc(x.title)}”` : ''} <span>${ago(x.at, now)}${x.usd != null ? ' · ' + usd(x.usd) : ''}</span></li>`).join('')}</ul>` : '<p class="hp-o-none">এখনও কোনো কাজ হয়নি।</p>'}</section>`;
        }
        const keep = panel.scrollTop;
        keepFocus(panel, () => { panel.innerHTML = head + body + `<footer><a class="hp-o-btn is-red" href="${esc(teamUrl)}">কাজ দিন, থামান বা চালু করুন: এআই দলের পাতা →</a></footer>`; });
        panel.setAttribute('aria-labelledby', 'hp-o-title'); panel.scrollTop = keep;
    }
    function select(key, focus = false) {
        selected = key; panel.hidden = !key; view.classList.toggle('has-panel', !!key);
        pills.forEach((b, k) => b.classList.toggle('is-open', k === key));
        if (key) {
            renderPanel();
            const s = seats.get(key);
            if (s) cam.to = { target: new T.Vector3(s.anchor.x + (innerWidth > 900 ? 1.6 : 0), 0.6, s.anchor.z - 0.6), zoom: Math.max(cam.zoom, key === 'chief' ? 1.25 : 1.9) };
            if (focus) panel.querySelector('[data-o-close]')?.focus();
        }
        touch();
    }
    on(stage, 'click', (e) => {
        const b = e.target.closest('[data-o-open],[data-o-close],[data-o-period],[data-o-by],[data-o-reset],[data-o-still]'); if (!b) return;
        if (b.dataset.oOpen) select(b.dataset.oOpen, true);
        else if (b.hasAttribute('data-o-close')) { const k = selected; select(null); pills.get(k)?.focus(); }
        else if (b.dataset.oPeriod) { period = b.dataset.oPeriod; renderPanel(); panel.querySelector(`[data-o-period="${period}"]`)?.focus(); }
        else if (b.dataset.oBy) { chiefBy = b.dataset.oBy; renderPanel(); panel.querySelector(`[data-o-by="${chiefBy}"]`)?.focus(); }
        else if (b.hasAttribute('data-o-reset')) { select(null); cam.to = { target: new T.Vector3(0, 0.6, -0.4), zoom: home, az: 0.7, el: 0.61 }; }
        else if (b.hasAttribute('data-o-still')) { still = !still; localStorage.setItem('hp-office-still', still ? '1' : '0'); stillButton(); seats.forEach((s) => pose(s, 0, 1)); touch(); }
    });
    on(stage, 'keydown', (e) => { if (e.key === 'Escape' && selected) { const k = selected; select(null); pills.get(k)?.focus(); } });
    const stillButton = () => { const b = $('[data-o-still]'); b.textContent = still ? 'নড়াচড়া চালু' : 'নড়াচড়া বন্ধ'; b.setAttribute('aria-pressed', String(still)); };
    stillButton();

    // ---------- camera: drag to look, wheel or pinch to zoom ----------
    const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
    const pointers = new Map(); let moved = 0, downAt = 0, pinch = 0, armed = false;
    on(canvas, 'pointerdown', (e) => { canvas.setPointerCapture(e.pointerId); pointers.set(e.pointerId, [e.clientX, e.clientY]); moved = 0; downAt = performance.now(); armed = true; cam.to = null; });
    on(canvas, 'pointermove', (e) => {
        if (!pointers.has(e.pointerId)) { pick(e, false); return; }
        const p = pointers.get(e.pointerId), dx = e.clientX - p[0], dy = e.clientY - p[1];
        pointers.set(e.pointerId, [e.clientX, e.clientY]); moved += Math.abs(dx) + Math.abs(dy);
        if (pointers.size === 2) {
            const [a, b] = [...pointers.values()], d = Math.hypot(a[0] - b[0], a[1] - b[1]);
            if (pinch) cam.zoom = clamp(cam.zoom * (d / pinch), 0.8, 3.2);
            pinch = d;
        } else if (e.shiftKey || e.buttons === 2 || e.pointerType === 'touch') {
            const k = 0.02 / cam.zoom; cam.target.x = clamp(cam.target.x - (dx * Math.cos(cam.az) + dy * Math.sin(cam.az)) * k, -11, 11); cam.target.z = clamp(cam.target.z - (-dx * Math.sin(cam.az) + dy * Math.cos(cam.az)) * k, -7, 7);
        } else {
            cam.az = clamp(cam.az - dx * 0.006, 0.14, 1.43); cam.el = clamp(cam.el + dy * 0.004, 0.44, 1.05);
        }
        touch();
    });
    const up = (e) => { if (pointers.size === 1 && moved < 6 && performance.now() - downAt < 400) pick(e, true); pointers.delete(e.pointerId); pinch = 0; };
    on(canvas, 'pointerup', up); on(canvas, 'pointercancel', (e) => { pointers.delete(e.pointerId); pinch = 0; });
    on(canvas, 'contextmenu', (e) => e.preventDefault());
    on(canvas, 'wheel', (e) => { if (!armed && document.activeElement !== canvas) return; const z = clamp(cam.zoom * Math.exp(-e.deltaY * 0.0012), 0.8, 3.2); if (z === cam.zoom) return; e.preventDefault(); cam.zoom = z; cam.to = null; touch(); }, { passive: false });
    on(canvas, 'keydown', (e) => {
        const k = e.key; let hit = true;
        if (k === 'ArrowLeft') cam.az = clamp(cam.az + 0.2, 0.14, 1.43); else if (k === 'ArrowRight') cam.az = clamp(cam.az - 0.2, 0.14, 1.43);
        else if (k === '+' || k === '=') cam.zoom = clamp(cam.zoom * 1.2, 0.8, 3.2); else if (k === '-') cam.zoom = clamp(cam.zoom / 1.2, 0.8, 3.2);
        else if (k === '0') cam.to = { target: new T.Vector3(0, 0.6, -0.4), zoom: home, az: 0.7, el: 0.61 }; else hit = false;
        if (hit) { e.preventDefault(); touch(); }
    });
    on(document, 'pointerdown', (e) => { if (!stage.contains(e.target)) armed = false; });
    const ray = new T.Ray(), ndc = new T.Vector3(), tmp = new T.Vector3();
    function pick(e, click) {
        const r = canvas.getBoundingClientRect();
        ndc.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1, -1).unproject(camera);
        ray.origin.copy(ndc); camera.getWorldDirection(ray.direction);
        let best = null, bd = Infinity;
        seats.forEach((s) => { const p = ray.intersectBox(s.box, tmp); if (p) { const d = p.distanceTo(ray.origin); if (d < bd) { bd = d; best = s.key; } } });
        if (click) { if (best) select(best); } else if (hover !== best) { hover = best; canvas.style.cursor = best ? 'pointer' : 'grab'; touch(); }
    }

    // ---------- poses and motion (only what the data says) ----------
    const lerp = (a, b, k) => a + (b - a) * k;
    function pose(s, t, k) {
        const st = s.state, p = s.pose, ph = s.phase, need = s.needs;
        let lean = -0.1, armL = -0.55, armR = -0.55, armZ = 0, turn = Math.sin(t * 0.25 + ph) * 0.25, glow = 0.35, lampOn = 0, breath = 1 + Math.sin(t * 1.5 + ph) * 0.012;
        if (st === 'working') {
            const burst = ((t + ph) % 2) < 1.4 ? 1 : 0;
            lean = 0.1; armL = -1.12 + Math.sin(t * 20 + ph) * 0.07 * burst; armR = -1.12 + Math.cos(t * 20 + ph) * 0.07 * burst; turn = -0.12 + Math.sin(t * 0.5 + ph) * 0.05;
            glow = 0.8 + Math.sin(t * 2.6 + ph) * 0.2; lampOn = 0.9;
            if (s.extras.mic) s.extras.mic.scale.setScalar(1 + Math.sin(t * 6.28) * 0.08);
        } else if (st === 'paused') { lean = 0.95; armL = armR = -1.5; turn = 0.5; glow = 0; breath = 1 + Math.sin(t * 1.2 + ph) * 0.01; }
        if (need) { armR = -3.0; armZ = -0.15 + (((t + ph) % 3) < 0.8 ? Math.sin(t * 8) * 0.17 : 0); lean = 0; turn = 0.3; glow = Math.max(glow, 0.5); }
        if (s.isChief) {
            lean = 0; armL = -0.1;
            if (!need) { const f = ((t + ph) % 8) < 3 && st !== 'paused' ? 1 : 0; armR = -1.0 + Math.sin(t * 7.5) * 0.12 * f; armZ = 0; turn = Math.sin(t * 0.2) * 0.5; }
        }
        if (still) { turn = need ? 0.3 : 0; breath = 1; if (st === 'working') { armL = armR = -1.12; glow = 0.9; } if (need) armZ = 0; if (s.isChief && !need) armR = -1.0; }
        if (hover === s.key || selected === s.key) turn = 0.45;
        p.lean = lerp(p.lean, lean, k); p.armL = lerp(p.armL, armL, k); p.armR = lerp(p.armR, armR, k); p.armZ = lerp(p.armZ, armZ, k); p.turn = lerp(p.turn, turn, k);
        const b = s.body;
        b.upper.rotation.x = p.lean; b.upper.scale.y = breath; b.arms[0].rotation.x = p.armL; b.arms[1].rotation.x = p.armR; b.arms[1].rotation.z = p.armZ; b.head.rotation.y = p.turn;
        b.head.rotation.x = st === 'paused' && !need ? 0.35 : 0;
        const blink = !still && ((t * 1000 + ph * 900) % 5200) < 130 ? 0.12 : 1; b.eyes.forEach((e) => { e.scale.y = st === 'paused' && !need ? 0.12 : blink; });
        b.bang.visible = !!need; if (need) { b.bang.position.y = b.seatY + 1.32 + (still ? 0 : Math.sin(t * 3.9 + ph) * 0.04); b.bang.rotation.y = cam.az; }
        if (s.screen) s.screen.material.emissiveIntensity = lerp(s.screen.material.emissiveIntensity, glow, k);
        if (s.lamp) s.lamp.material.emissiveIntensity = lerp(s.lamp.material.emissiveIntensity, lampOn, k);
        if (s.extras.flame) s.extras.flame.scale.y = still ? 1 : 1 + Math.sin(t * 9 + ph) * 0.15;
        s.ring.visible = st !== 'paused' || need;
        s.ring.material.color.set(need ? P.red : st === 'working' ? P.skyDeep : P.ink2);
        s.ring.material.opacity = need || st === 'working' ? 0.95 : 0.4;
        const pulse = need && !still ? 1 + Math.sin(t * 3.9) * 0.04 : (hover === s.key || selected === s.key ? 1.06 : 1); s.ring.scale.set(pulse, pulse, 1);
    }

    // ---------- frame ----------
    const v = new T.Vector3(); let W = 0, H = 0, last = 0, resize = true, zoomClass = '';
    const ro = new ResizeObserver(() => { resize = true; touch(); }); ro.observe(view);
    function frame(ms) {
        raf = 0;
        const t = ms / 1000, dt = Math.min(0.05, t - last || 0.016); last = t;
        if (resize) { resize = false; W = view.clientWidth; H = view.clientHeight; renderer.setSize(W, H, false); }
        if (cam.to) {
            const k = still ? 1 : 1 - Math.exp(-dt * 6);
            cam.target.lerp(cam.to.target, k); cam.zoom = lerp(cam.zoom, cam.to.zoom, k);
            if (cam.to.az != null) { cam.az = lerp(cam.az, cam.to.az, k); cam.el = lerp(cam.el, cam.to.el, k); }
            if (cam.target.distanceTo(cam.to.target) < 0.01 && Math.abs(cam.zoom - cam.to.zoom) < 0.005) cam.to = null;
            dirty = true;
        }
        if (!still) { const k = 1 - Math.exp(-dt * 7); seats.forEach((s) => pose(s, t, k)); const working = (data.team?.working || 0) > 0; steam.forEach((s, i) => { s.visible = working; s.position.y = 1.05 + ((t * 0.12 + i * 0.33) % 0.4); s.material.opacity = 0.8 - ((t * 0.12 + i * 0.33) % 0.4) * 1.8; }); }
        else { steam.forEach((s) => { s.visible = false; }); if (dirty) seats.forEach((s) => pose(s, 0, 1)); }
        const d = new Date(Date.now() + 19800000), hr = d.getUTCHours() % 12 + d.getUTCMinutes() / 60;
        hh.rotation.z = -hr / 12 * 6.283; mh.rotation.z = -d.getUTCMinutes() / 60 * 6.283;
        if (dirty || !still) {
            const aspect = W / Math.max(1, H), half = Math.max(8.7, 14.6 / aspect) / cam.zoom;
            camera.left = -half * aspect; camera.right = half * aspect; camera.top = half; camera.bottom = -half;
            camera.position.set(cam.target.x + Math.sin(cam.az) * Math.cos(cam.el) * 60, cam.target.y + Math.sin(cam.el) * 60, cam.target.z + Math.cos(cam.az) * Math.cos(cam.el) * 60);
            camera.lookAt(cam.target); camera.updateProjectionMatrix(); camera.updateMatrixWorld();
            renderer.render(scene, camera);
            const place = (el, at, dy) => { v.copy(at).project(camera); el.style.visibility = Math.abs(v.x) > 1.02 || Math.abs(v.y) > 1.02 ? 'hidden' : ''; el.style.transform = `translate3d(${Math.round((v.x + 1) / 2 * W)}px, ${Math.round((1 - v.y) / 2 * H + dy)}px, 0) translate(-50%, 0)`; };
            seats.forEach((s, k) => place(pills.get(k), s.anchor, 2));
            signs.forEach((s) => place(s.el, s.at, -26));
            const zc = cam.zoom >= home * 1.45 ? 'is-near' : ''; if (zc !== zoomClass) { zoomClass = zc; labels.classList.toggle('is-near', !!zc); }
            dirty = false;
        }
        loop();
    }
    function loop() { if (!raf && !hidden && (!still || dirty || cam.to || resize)) raf = requestAnimationFrame(frame); }
    on(document, 'visibilitychange', () => { hidden = document.hidden; loop(); });
    const io = new IntersectionObserver((es) => { hidden = document.hidden || !es[0].isIntersecting; loop(); }, { threshold: 0.02 }); io.observe(view);
    on(canvas, 'webglcontextlost', (e) => { e.preventDefault(); root.classList.add('hp-o-noweb'); });
    on(canvas, 'webglcontextrestored', () => { root.classList.remove('hp-o-noweb'); renderer.shadowMap.needsUpdate = true; touch(); });

    // ---------- live data: the page refreshes the JSON; we only read it ----------
    const mo = new MutationObserver(() => {
        try {
            const next = JSON.parse(source.getAttribute('data-office-json') || '{}');
            const before = data.team?.needs || 0; data = next; misses = 0; apply();
            if ((next.team?.needs || 0) > before) $('[data-o-live]').textContent = `আপনাকে দরকার: ${bn(next.team.needs)}`;
        } catch (e) { misses++; }
    });
    mo.observe(source, { attributes: true, attributeFilter: ['data-office-json'] });

    apply(true); loop();
    const api = {
        info: () => ({ calls: renderer.info.render.calls, triangles: renderer.info.render.triangles, seats: seats.size, selected, still }),
        select, point: (key) => { const s = seats.get(key); v.copy(s.box.getCenter(new T.Vector3())).project(camera); return [(v.x + 1) / 2 * W, (1 - v.y) / 2 * H]; },
        destroy() { cancelAnimationFrame(raf); ac.abort(); ro.disconnect(); io.disconnect(); mo.disconnect(); geos.forEach((g) => g.dispose()); mats.forEach((m) => m.dispose()); owned.forEach((m) => m.dispose()); renderer.dispose(); renderer.forceContextLoss(); mounted.delete(root); stage.innerHTML = ''; },
    };
    mounted.set(root, api); window.__hpOffice = api;
    return api;
}

const boot = () => document.querySelectorAll('[data-hp-office]').forEach((el) => mount(el));
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
document.addEventListener('livewire:navigated', boot);
document.addEventListener('livewire:navigating', () => document.querySelectorAll('[data-hp-office]').forEach((el) => mounted.get(el)?.destroy()));
