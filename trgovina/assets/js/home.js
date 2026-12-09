// ---------------------------------------------------------------------------
// Domača stran: 3D lovec in zgodba ob drsenju.
//
// 1. Prizor Three.js: lovec, sestavljen iz geometrije (brez zunanjega modela),
//    kovinski material z odsevi okolja, zlato steklo pokrova, delci v zraku in
//    sapa iz šobe motorja.
// 2. Stanja kamere za vsako poglavje; ScrollTrigger izbere ciljno stanje, zanka
//    upodabljanja pa se mu mehko približa, zato je gibanje gladko v obe smeri.
// 3. Mikro interakcije: naslov po črkah, števci, magnetni gumb, nagib k miški,
//    vodoravni trak izbranih modelov.
// ---------------------------------------------------------------------------

import * as THREE from 'three';
import { RoomEnvironment } from '../vendor/three/RoomEnvironment.js';

const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
const gsap = window.gsap;
const ScrollTrigger = window.ScrollTrigger;
if (gsap && ScrollTrigger) gsap.registerPlugin(ScrollTrigger);

/* ======================================================================== */
/* 1. Prizor                                                                 */
/* ======================================================================== */

const canvas = document.getElementById('jet-canvas');
let renderer;
try {
    renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
} catch {
    document.documentElement.classList.add('no-webgl');
}

const COLORS = { accent: 0xd4f36a, body: 0x7b8088, dark: 0x2a2c30, steel: 0x3d4045 };

/** Ploščat del (krilo, stabilizator) iz točk [x, z]; leži v ravnini XZ. */
function plate(points, thickness) {
    const shape = new THREE.Shape();
    shape.moveTo(points[0][0], points[0][1]);
    points.slice(1).forEach(([x, z]) => shape.lineTo(x, z));
    const g = new THREE.ExtrudeGeometry(shape, {
        depth: thickness, bevelEnabled: true, bevelThickness: thickness * .45, bevelSize: thickness * .7, bevelSegments: 2,
    });
    g.rotateX(Math.PI / 2);
    g.translate(0, thickness / 2, 0);
    return g;
}

/** Vrtenina okoli osi X (trup, rakete) iz profila [polmer, položaj]. */
function lathe(profile, segments = 56) {
    const g = new THREE.LatheGeometry(profile.map(([r, y]) => new THREE.Vector2(r, y)), segments);
    g.rotateZ(-Math.PI / 2);
    return g;
}

/** Mehka okrogla tekstura za delce. */
function dotTexture() {
    const c = document.createElement('canvas');
    c.width = c.height = 64;
    const ctx = c.getContext('2d');
    const grad = ctx.createRadialGradient(32, 32, 0, 32, 32, 32);
    grad.addColorStop(0, 'rgba(255,255,255,1)');
    grad.addColorStop(.35, 'rgba(255,255,255,.45)');
    grad.addColorStop(1, 'rgba(255,255,255,0)');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 64, 64);
    const t = new THREE.CanvasTexture(c);
    t.colorSpace = THREE.SRGBColorSpace;
    return t;
}

/** Lovec v slogu F-16: nos gleda v smer +X. */
function buildJet() {
    const jet = new THREE.Group();

    const body = new THREE.MeshPhysicalMaterial({
        color: COLORS.body, metalness: .62, roughness: .34, clearcoat: .45, clearcoatRoughness: .25,
    });
    const dark = new THREE.MeshPhysicalMaterial({ color: COLORS.dark, metalness: .5, roughness: .45 });
    const steel = new THREE.MeshPhysicalMaterial({ color: COLORS.steel, metalness: .95, roughness: .28, side: THREE.DoubleSide });
    const glass = new THREE.MeshPhysicalMaterial({
        color: 0x5a4a22, metalness: .15, roughness: .02, transparent: true, opacity: .62,
        clearcoat: 1, clearcoatRoughness: 0, iridescence: .7, iridescenceIOR: 1.6, envMapIntensity: 2.2,
    });

    // Trup
    const fuselage = new THREE.Mesh(lathe([
        [.17, -2.05], [.22, -1.8], [.27, -1.3], [.3, -.6], [.3, .3], [.27, .9],
        [.22, 1.35], [.15, 1.8], [.08, 2.15], [.025, 2.38], [0, 2.42],
    ]), body);
    fuselage.scale.set(1, .86, 1.05);
    jet.add(fuselage);

    // Temnejši radom na nosu
    const radome = new THREE.Mesh(lathe([[.152, 1.79], [.08, 2.15], [.025, 2.38], [0, 2.42]]), new THREE.MeshPhysicalMaterial({ color: 0x55595f, metalness: .3, roughness: .5 }));
    radome.scale.set(1.002, .862, 1.052);
    jet.add(radome);

    // Hrbet za kabino
    const spine = new THREE.Mesh(new THREE.SphereGeometry(1, 40, 20), body);
    spine.scale.set(1.25, .2, .2);
    spine.position.set(-.05, .2, 0);
    jet.add(spine);

    // Pokrov kabine
    const canopy = new THREE.Mesh(new THREE.SphereGeometry(1, 48, 24, 0, Math.PI * 2, 0, Math.PI / 2), glass);
    canopy.scale.set(.62, .24, .19);
    canopy.position.set(1.12, .14, 0);
    jet.add(canopy);

    // Dovodnik zraka pod trupom
    const intake = new THREE.Mesh(new THREE.CylinderGeometry(.24, .26, 1.15, 32), body);
    intake.rotation.z = Math.PI / 2;
    intake.scale.set(1, 1, .9);
    intake.position.set(.32, -.27, 0);
    intake.scale.y = 1;
    jet.add(intake);
    const mouth = new THREE.Mesh(new THREE.CircleGeometry(.2, 32), new THREE.MeshBasicMaterial({ color: 0x050505 }));
    mouth.rotation.y = Math.PI / 2;
    mouth.position.set(.9, -.27, 0);
    jet.add(mouth);

    // Krila, LERX, stabilizatorji (desna stran, nato zrcalno)
    const wing = plate([[.75, .22], [-.5, 1.62], [-.92, 1.62], [-1.05, .22]], .045);
    const lerx = plate([[1.55, .14], [.7, .4], [.55, .22]], .03);
    const stab = plate([[-1.45, .2], [-2.0, .98], [-2.25, .98], [-2.15, .2]], .035);
    for (const side of [1, -1]) {
        const w = new THREE.Mesh(wing, body);
        w.scale.z = side;
        w.position.y = -.06;
        jet.add(w);
        const l = new THREE.Mesh(lerx, body);
        l.scale.z = side;
        l.position.y = -.02;
        jet.add(l);
        const s = new THREE.Mesh(stab, body);
        s.scale.z = side;
        s.position.y = -.03;
        s.rotation.x = side * -.08;
        jet.add(s);

        // Raketi AIM-9 na koncih kril
        const missile = new THREE.Group();
        const tube = new THREE.Mesh(lathe([[.0, -.58], [.032, -.55], [.032, .42], [.02, .52], [0, .58]], 20), steel);
        missile.add(tube);
        const fins = new THREE.Mesh(new THREE.BoxGeometry(.16, .14, .006), dark);
        fins.position.x = -.48;
        missile.add(fins, fins.clone().rotateX(Math.PI / 2));
        missile.position.set(-.72, -.06, side * 1.67);
        jet.add(missile);
    }

    // Smerni stabilizator
    const finShape = new THREE.Shape();
    [[-.95, .18], [-1.72, 1.32], [-2.02, 1.32], [-2.1, .18]].forEach(([x, y], i) => (i ? finShape.lineTo(x, y) : finShape.moveTo(x, y)));
    const finGeo = new THREE.ExtrudeGeometry(finShape, { depth: .04, bevelEnabled: true, bevelThickness: .015, bevelSize: .025, bevelSegments: 2 });
    finGeo.translate(0, 0, -.02);
    jet.add(new THREE.Mesh(finGeo, body));

    // Šoba in plamen
    const nozzle = new THREE.Mesh(new THREE.CylinderGeometry(.17, .21, .42, 36, 1, true), steel);
    nozzle.rotation.z = Math.PI / 2;
    nozzle.position.x = -2.24;
    jet.add(nozzle);
    const flame = new THREE.Mesh(
        new THREE.ConeGeometry(.13, .5, 32, 1, true),
        new THREE.MeshBasicMaterial({ color: 0xffc58a, transparent: true, opacity: .14, blending: THREE.AdditiveBlending, depthWrite: false, side: THREE.DoubleSide }),
    );
    flame.rotation.z = Math.PI / 2;
    flame.position.x = -2.66;
    jet.add(flame);
    const core = new THREE.Mesh(new THREE.CircleGeometry(.16, 32), new THREE.MeshBasicMaterial({ color: 0xffd9a0 }));
    core.rotation.y = -Math.PI / 2;
    core.position.x = -2.4;
    jet.add(core);

    // Pitotova cev
    const pitot = new THREE.Mesh(new THREE.CylinderGeometry(.008, .012, .4, 8), steel);
    pitot.rotation.z = Math.PI / 2;
    pitot.position.x = 2.6;
    jet.add(pitot);

    // Sapa iz šobe: delci, ki odplavajo nazaj in se razširijo
    const COUNT = 260;
    const pos = new Float32Array(COUNT * 3);
    const life = new Float32Array(COUNT);
    const speed = new Float32Array(COUNT);
    const reset = (i, randomAge) => {
        pos[i * 3] = -2.45;
        pos[i * 3 + 1] = (Math.random() - .5) * .14;
        pos[i * 3 + 2] = (Math.random() - .5) * .14;
        life[i] = randomAge ? Math.random() : 0;
        speed[i] = 1.2 + Math.random() * 1.6;
    };
    for (let i = 0; i < COUNT; i++) reset(i, true);
    const steamGeo = new THREE.BufferGeometry();
    steamGeo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
    const steam = new THREE.Points(steamGeo, new THREE.PointsMaterial({
        size: .3, map: dotTexture(), transparent: true, opacity: .1, depthWrite: false,
        blending: THREE.AdditiveBlending, color: 0xdfe6ee,
    }));
    jet.add(steam);

    jet.userData = {
        flame, core,
        updateSteam(dt) {
            for (let i = 0; i < COUNT; i++) {
                life[i] += dt * .55;
                if (life[i] >= 1) reset(i, false);
                const spread = 1 + life[i] * 5;
                pos[i * 3] -= speed[i] * dt;
                pos[i * 3 + 1] *= 1 + dt * spread * .25;
                pos[i * 3 + 2] *= 1 + dt * spread * .25;
                pos[i * 3 + 1] += dt * .05;
            }
            steamGeo.attributes.position.needsUpdate = true;
        },
    };
    return jet;
}

/** Prah in iskrice v zraku za globino. */
function buildDust() {
    const N = 700;
    const p = new Float32Array(N * 3);
    for (let i = 0; i < N; i++) {
        p[i * 3] = (Math.random() - .5) * 30;
        p[i * 3 + 1] = (Math.random() - .5) * 16;
        p[i * 3 + 2] = -Math.random() * 18 + 4;
    }
    const g = new THREE.BufferGeometry();
    g.setAttribute('position', new THREE.BufferAttribute(p, 3));
    const dust = new THREE.Points(g, new THREE.PointsMaterial({
        size: .05, map: dotTexture(), transparent: true, opacity: .5, depthWrite: false, color: 0xbfc4ca,
    }));
    const sparks = dust.clone();
    sparks.material = dust.material.clone();
    sparks.material.color = new THREE.Color(COLORS.accent);
    sparks.material.size = .035;
    sparks.material.opacity = .45;
    sparks.scale.set(.8, .8, .8);
    sparks.rotation.y = Math.PI;
    const group = new THREE.Group();
    group.add(dust, sparks);
    return group;
}

/* Stanja: kje in kako je letalo obrnjeno v vsakem delu strani.
   rx/ry/rz = vrtenje, x/y = položaj, s = velikost, rim = moč limetine luči. */
const STATES = {
    hero:   { rx: .3, ry: -.55, rz: -.1, x: 2.0, y: .15, s: .88, rim: 1 },
    scale:  { rx: .06, ry: .02, rz: 0, x: 1.75, y: -.1, s: .95, rim: .6 },
    canopy: { rx: .35, ry: -.75, rz: -.05, x: -2.6, y: -.35, s: 1.9, rim: .8 },
    decals: { rx: 1.3, ry: -.25, rz: .02, x: 1.9, y: 0, s: 1.0, rim: .5 },
    flight: { rx: .2, ry: -2.5, rz: -.62, x: -1.9, y: .2, s: 1.0, rim: 1.4 },
};
const NARROW = { x: 0, y: .9 };

if (renderer) {
    renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;
    renderer.outputColorSpace = THREE.SRGBColorSpace;

    const scene = new THREE.Scene();
    const pmrem = new THREE.PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), .04).texture;
    scene.environmentIntensity = .75;

    const camera = new THREE.PerspectiveCamera(30, 1, .1, 100);
    camera.position.set(0, 0, 11.5);

    const key = new THREE.DirectionalLight(0xffffff, 2.4);
    key.position.set(5, 6, 5);
    const rim = new THREE.PointLight(COLORS.accent, 40, 20, 1.6);
    rim.position.set(-4, 2.5, -3.5);
    const under = new THREE.PointLight(0x8ab4f8, 8, 14, 2);
    under.position.set(2, -3, 2);
    scene.add(key, rim, under, new THREE.AmbientLight(0xffffff, .15));

    const pivot = new THREE.Group();       // položaj in velikost
    const tilt = new THREE.Group();        // nagib k miški
    const jet = buildJet();
    tilt.add(jet);
    pivot.add(tilt);
    scene.add(pivot);
    const dust = buildDust();
    scene.add(dust);

    const current = { ...STATES.hero };
    let target = STATES.hero;
    const pointer = { x: 0, y: 0 };
    let narrow = false;

    function resize() {
        const w = innerWidth, h = innerHeight;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        narrow = w < 960;
    }
    resize();
    addEventListener('resize', resize);
    addEventListener('pointermove', (e) => {
        pointer.x = e.clientX / innerWidth - .5;
        pointer.y = e.clientY / innerHeight - .5;
    }, { passive: true });

    window.setJetState = (name) => { if (STATES[name]) target = STATES[name]; };

    const clock = new THREE.Clock();
    let visible = true;
    new IntersectionObserver(([e]) => { visible = e.isIntersecting; }).observe(document.querySelector('.h-hero'));

    function frame() {
        const dt = Math.min(clock.getDelta(), .05);
        const t = clock.elapsedTime;
        const k = reduceMotion ? 1 : 1 - Math.pow(.025, dt);   // mehko približevanje cilju

        for (const prop of Object.keys(current)) {
            let goal = target[prop];
            if (narrow && prop in NARROW && target === STATES.hero) goal = NARROW[prop];
            if (narrow && prop === 'x') goal = 0;
            if (narrow && prop === 's') goal *= .7;
            current[prop] += (goal - current[prop]) * k;
        }

        const idle = reduceMotion ? 0 : 1;
        pivot.position.set(current.x, current.y + Math.sin(t * 1.1) * .06 * idle, 0);
        pivot.scale.setScalar(current.s);
        jet.rotation.set(current.rx, current.ry + Math.sin(t * .35) * .12 * idle, current.rz + Math.sin(t * .8) * .03 * idle);
        tilt.rotation.x += ((pointer.y * .25) - tilt.rotation.x) * .05;
        tilt.rotation.y += ((pointer.x * .35) - tilt.rotation.y) * .05;

        rim.intensity = 40 * current.rim;
        key.position.x = 5 * Math.cos(t * .15);
        key.position.z = 5 * Math.sin(t * .15) + 2;

        const { flame, core, updateSteam } = jet.userData;
        const flicker = .85 + Math.sin(t * 40) * .08 + Math.random() * .07;
        flame.scale.set(1, flicker, 1);
        flame.material.opacity = .14 * flicker;
        core.material.color.setHSL(.08, 1, .7 + flicker * .08);
        if (!reduceMotion) updateSteam(dt);

        dust.rotation.y = scrollY * .00025 + t * .01 * idle;
        dust.position.y = scrollY * .0012;

        renderer.render(scene, camera);
    }

    // Upodabljamo samo, ko je prizor viden (uvod ali zgodba).
    const storyEnd = () => document.querySelector('.h-series').getBoundingClientRect().top < 0;
    renderer.setAnimationLoop(() => { if (visible || !storyEnd()) frame(); });
}

/* ======================================================================== */
/* 2. Zgodba ob drsenju                                                      */
/* ======================================================================== */

if (gsap && ScrollTrigger) {
    const setState = (s) => window.setJetState && window.setJetState(s);

    // Uvod: naslov po črkah
    document.querySelectorAll('[data-split]').forEach((line) => {
        line.innerHTML = [...line.textContent].map((c) => `<span class="ch">${c === ' ' ? '&nbsp;' : c}</span>`).join('');
    });
    if (!reduceMotion) {
        gsap.from('.h-title .ch', { yPercent: 110, duration: 1.1, ease: 'expo.out', stagger: .035, delay: .15 });
        gsap.from('.h-kicker, .h-sub, .h-cta, .h-readout', { y: 24, opacity: 0, duration: 1, ease: 'expo.out', stagger: .08, delay: .5 });
        gsap.from('.jet-stage', { opacity: 0, duration: 1.6, ease: 'power2.out' });
    }

    // Števci v odčitku
    document.querySelectorAll('[data-count]').forEach((el) => {
        const end = parseFloat(el.dataset.count);
        const dec = Number(el.dataset.dec ?? 0);
        const fmt = new Intl.NumberFormat('sl-SI', { minimumFractionDigits: dec, maximumFractionDigits: dec });
        const obj = { v: 0 };
        gsap.to(obj, {
            v: end, duration: reduceMotion ? 0 : 1.8, ease: 'power3.out', delay: .9,
            onUpdate: () => { el.textContent = fmt.format(obj.v); },
        });
    });

    // Poglavja: vsako nastavi stanje letala in prikaže besedilo
    ScrollTrigger.create({ trigger: '.h-hero', start: 'top top', end: 'bottom 40%', onEnterBack: () => setState('hero') });
    document.querySelectorAll('.h-chapter').forEach((ch) => {
        const name = ch.dataset.chapter;
        ScrollTrigger.create({
            trigger: ch, start: 'top 55%', end: 'bottom 45%',
            onEnter: () => setState(name), onEnterBack: () => setState(name),
        });
        if (!reduceMotion) {
            gsap.from(ch.querySelectorAll('.h-index, .h-chapter-title, .h-metric, .h-chapter-text'), {
                y: 60, opacity: 0, duration: 1, ease: 'expo.out', stagger: .08,
                scrollTrigger: { trigger: ch, start: 'top 70%', toggleActions: 'play none none reverse' },
            });
        }
    });

    // Po zgodbi platno zbledi
    gsap.to('.jet-stage', {
        opacity: 0, ease: 'none',
        scrollTrigger: { trigger: '.h-series', start: 'top 70%', end: 'top 15%', scrub: true },
    });

    // Razdelki se pojavijo ob drsenju
    if (!reduceMotion) {
        gsap.utils.toArray('.h-section-head, .series-card, .detail-tile, .h-radar-text, .h-radar .scope').forEach((el) => {
            gsap.from(el, {
                y: 70, opacity: 0, duration: 1.1, ease: 'expo.out',
                scrollTrigger: { trigger: el, start: 'top 88%', toggleActions: 'play none none reverse' },
            });
        });
    }

    // Izbrani modeli: vodoravni trak, pripet med drsenjem (samo na širokem zaslonu)
    const mm = gsap.matchMedia();
    mm.add('(min-width: 961px) and (prefers-reduced-motion: no-preference)', () => {
        const viewport = document.querySelector('.showcase-viewport');
        const track = document.querySelector('.showcase-track');
        viewport.style.overflow = 'visible';
        const distance = () => Math.max(0, track.scrollWidth - innerWidth);
        gsap.to(track, {
            x: () => -distance(), ease: 'none',
            scrollTrigger: { trigger: '.h-showcase', start: 'top top', end: () => '+=' + distance(), pin: true, scrub: .6, invalidateOnRefresh: true },
        });
        return () => { viewport.style.overflow = ''; };
    });
}

/* ======================================================================== */
/* 3. Magnetni gumb                                                          */
/* ======================================================================== */

if (!reduceMotion) {
    document.querySelectorAll('.magnetic').forEach((el) => {
        el.addEventListener('pointermove', (e) => {
            const r = el.getBoundingClientRect();
            const dx = (e.clientX - r.left - r.width / 2) * .25;
            const dy = (e.clientY - r.top - r.height / 2) * .35;
            el.style.transform = `translate(${dx}px, ${dy}px)`;
        });
        el.addEventListener('pointerleave', () => { el.style.transform = ''; });
    });
}
