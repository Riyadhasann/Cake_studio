import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { fillClear, paintTop, readTop, repeatSide, samePhoto } from './photo-wrap.js';
import { photoTop } from './photo-top.js';
import { runOut, toppingBody } from './topping-body.js';
import { FAR, lensOf, solveCamera } from './photo-camera.js';
import { designBody, findPiping, topRelief } from './design-body.js';

/*
 * A round layer cake that looks photographed rather than drawn: per layer a sponge and a cream band whose edges
 * are slightly uneven (a hand-made cake is never a perfect cylinder), a frosted top with spatula swirls, piped
 * rosettes, on the same champagne-gold pedestal stand as the designs, lit by a warm studio light (matte, no shine) with soft shadows and darkening where layers meet.
 * Each layer wears its flavor's picture, or a crumb or cream pattern drawn from its color while none is uploaded.
 *
 * Spec passed to render(): { kg, layers: [{ sponge: Surface, cream: Surface }], design?, message? }, bottom layer first,
 * where Surface = { color, side, scale, top? } (side and top are picture URLs or null, scale is the grain size)
 * and message = { text, color } is piped on the plain cake's top in that icing color (makeWriting()); changing only
 * the message swaps the writing without building the cake again. photo (a picture URL, or null) makes a photo cake:
 * the picture is printed over the plain cake's whole top (cropped to a circle) in place of the rosettes, the message piped over it.
 *
 * With a design ({ image, fit, toppings, topImage, frames?, topPhoto?, topFit? }) the outside is that design's photo instead: the photo is projected back onto a
 * cylinder (its front half as photographed, eased in towards the edges, mirrored round the back) and onto the top, on a pedestal stand like the photos, and
 * the cake turns slowly. With a turn of photos (frames: two or more URLs, the cover first, evenly spaced round the cake, each
 * next one showing the side that was on the right; turn: false says they are only extra pictures, not a turn) every side wears the
 * photo taken of it instead of a mirror (turnTexture()); frameFits (one per frame, null where unmeasured) say where the cake
 * was found in each photo, so one that drifted on the turntable is read where its cake is. fit says where the cake sits in the photo, as shares of its width (x, r) and height
 * (top and bottom: the side's top and bottom edge straight in front; top_curve and bottom_curve: how far those
 * edges curve up towards the sides). topPhoto (a photo straight down onto the top) is laid on the top where topFit
 * says the round top sits in it; such a design can also be tilted to look down on its top.
 */

// TUNING. World units: a 2 kg cake has radius 2. The layer heights match the cake photo (97 px sponge, 66 px cream, 973 px wide).
export const SPONGE_H = 0.4;
export const CREAM_H = 0.27;
export const CREAM_BULGE = 0.024; // how far the cream bulges past the sponge, as a share of the radius (more in some places, less in others)
export const CREAM_RIDGE = 0.005; // the fine ridges a palette knife leaves running round the cream, as a share of the radius
export const TOP_H = 0.12; // frosting thickness
export const TOP_ROUND = 0.07; // how much the frosting edge curves down
export const TILE_WORLD = 1.2; // the size of one repeat of a tileable picture at grain size 1
export const BUMP = { sponge: 2.2, cream: 0.35 }; // how bumpy sponge and cream look in the light
export const WOBBLE = { side: 0.007, top: 0.012 }; // unevenness of the side and the top, as a share of the radius
export const EDGE_SHADE = 0.32; // darkening where sponge meets cream (0 = none)
export const CRUMB_PITS = 0.006; // how deep the open crumb on a sponge's side is, as a share of the radius
export const CRUST = 0.45; // how much of a sponge's side shows browned, baked patches (0 = none)
export const GLOW = { sponge: 0.03, cream: 0.07 }; // light that passes through sponge and cream (they are soft, not plastic): lifts their shadows
export const CRUMBS = 2; // loose crumbs on the plate round the foot, per unit of radius (0 = none)
export const WRITING = { width: 1.24, height: 0.8, font: '"Dancing Script", "Brush Script MT", cursive', relief: 6, thick: 0.07, maxSize: 260 }; // the message's area on the top (shares of the radius, inside the rosettes), its piped look, the extra stroke that makes it bolder (share of the letter size) and the biggest letters (px on a 1024 px wide sheet)
export const AUTO_ROTATE = true; // the plain cake turns slowly too (a design always turns); false = a still shot until dragged
export const DESIGN_EDGE = 1.2; // how far round from the front (radians) the photo is read: past it the photo is too foreshortened (and its outline shows background)
export const DESIGN_TRUE = 0.4; // up to this angle from the front the side is exactly the photo; from there to the cake's edge it eases out to DESIGN_EDGE
export const DESIGN_SHADE = 0.15; // how much a design's side darkens as it turns away (the photo has its own light)
export const TOPPING_SINK = 0.08; // how much of a topping's picture sits below the top (it is pressed into the cream)
export const STAND_IN = 0.08; // how much lower (share of the radius) a topping too deep for the top's back edge may show from the front, moved in so its body fits
export const DESIGN_SPIN = 1.6; // turning speed of a design (OrbitControls units: 2 = one turn in 30 s)
export const PLAIN_SPIN = 2; // turning speed of the plain cake (same units; one turn in 30 s)
export const DESIGN_TILT = false; // true = a design with a top photo can be dragged up/down to look at its top; false = every design is held at its photo's height (an up/down swipe scrolls the page)
export const DESIGN_TURN = 1; // which way a turn of photos goes round: 1 = each next photo shows the side that was on the right, -1 = on the left
export const PLAIN_TOP = { dressed: 0.62, bare: 0.9, covered: 0.25 }; // the share of a design's top that must be plain for it to be painted in its own colors; less is a pattern, kept as photographed (bare: no toppings known, so anything lying on it would be lost). covered: with less than this showing between the toppings there is no pattern to keep, so it is painted anyway
export const ENHANCE = { size: 520, edges: 0.7 }; // a design photo is enlarged until the cake's radius is this many pixels, and how much its edges are sharpened then (0 = not)
export const TURN_BLEND = 0.35; // how wide (radians, at most) neighbouring photos of a turn cross-fade into each other
export const PHOTO_TOP = 0.995; // a photo cake's printed picture: its radius as a share of the cake's (it covers the whole top and curves over the rounded edge)
export const CONTACT_SHADE = 0.45; // how dark the soft shadow is where the cake stands on the plate (0 = none)
const SEGMENTS = 192;
/**
 * The photographed front (photoFront()): how far (radians) the cake has turned from it when the modelled toppings
 * appear behind the photo and when the photo fades off it, and how finely the photo is laid on the cake.
 */
const FRONT = { model: [0.02, 0.09], photo: [0.09, 0.3], grid: [96, 96] };
const STAND_FOOT = -0.66; // the bottom of the stand, in radii below the cake
const STRIP_RATIO = 6; // wider than this (width / height) is a strip, wrapped once around the cake

const VIEWS = { front: 1.4, angle: 1.13, top: 0.16 }; // camera angle from straight above, in radians
const FALLBACK_COLOR = { sponge: '#e8cfa4', cream: '#fbf1e1' };
// The table scene behind the stage (resources/images/cake-scene.svg, 300 x 400, background-size: cover): the stand's
// foot is kept on its empty spot, y = 298 of 400 (just above the centre of the scene's contact shadow).
const SCENE = { aspect: 300 / 400, footY: 298 / 400 };
// An uploaded background (Shop & pictures) sets its own shape and table spot on the page as CSS variables.
function sceneOfPage() {
    const style = getComputedStyle(document.documentElement);
    const aspect = parseFloat(style.getPropertyValue('--scene-aspect'));
    const footY = parseFloat(style.getPropertyValue('--scene-foot'));

    return { aspect: aspect > 0 ? aspect : SCENE.aspect, footY: footY > 0 && footY < 1 ? footY : SCENE.footY };
}

/** Cake radius for a size: 1 kg 1.8, 2 kg 2.0, 3 kg 2.2, kept within 1.6 to 2.6. */
export function radiusForKg(kg) {
    const weight = Number(kg) || 2;

    return Math.min(2.6, Math.max(1.6, 1.6 + 0.2 * weight));
}

export function createCakeViewer(container) {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // On sharp (2x) screens the extra pixels already smooth the edges: antialiasing there would only cost frames.
    const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);
    const renderer = new THREE.WebGLRenderer({ antialias: pixelRatio < 1.5, alpha: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(pixelRatio);
    renderer.setClearColor(0x000000, 0);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.NeutralToneMapping; // keeps the flavors' real colors (ACES washes them out)
    renderer.toneMappingExposure = 1.0;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;
    // The light and the cake stand still while the camera goes round, so the shadows are only drawn again when the
    // cake (or its writing) changes: see castShadows().
    renderer.shadowMap.autoUpdate = false;
    renderer.domElement.style.cssText = 'display:block;width:100%;height:100%;touch-action:none;outline:none;';
    container.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    const pmrem = new THREE.PMREMGenerator(renderer);
    const room = new RoomEnvironment();
    scene.environment = pmrem.fromScene(room, 0.04).texture;
    scene.environmentIntensity = 0.65;
    room.dispose();
    pmrem.dispose();

    // Studio lighting: a warm key light with soft shadows and a cool fill (no rim light or shine on the cake).
    const key = new THREE.DirectionalLight(0xfff0dc, 2.4);
    key.castShadow = true;
    key.shadow.mapSize.set(2048, 2048);
    key.shadow.radius = 9;
    key.shadow.bias = -0.0004;
    key.shadow.normalBias = 0.02;
    scene.add(key, key.target);
    scene.add(new THREE.HemisphereLight(0xf4f1ff, 0xd9c3a0, 0.55)); // the warm ground color is light bounced off the plate

    const camera = new THREE.PerspectiveCamera(26, 1, 0.1, 100);
    camera.position.setFromSphericalCoords(16, VIEWS.angle, Math.PI / 5);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.enablePan = false;
    // The plain cake can be dragged up and down too, between the top and the front views (a swipe on it then tilts
    // instead of scrolling the page). A design is held at its photo's height (lockTilt): an up or down swipe scrolls.
    // With DESIGN_TILT, a design with a photo of its top can be tilted from its photo's height up to the top view.
    controls.minPolarAngle = VIEWS.top;
    controls.maxPolarAngle = VIEWS.front;
    renderer.domElement.style.touchAction = 'none';
    const tilts = () => !shownDesign || designTilts;
    const lockTilt = (phi) => {
        controls.minPolarAngle = tilts() ? VIEWS.top : phi;
        controls.maxPolarAngle = shownDesign ? phi : VIEWS.front;
        renderer.domElement.style.touchAction = tilts() ? 'none' : 'pan-y';
    };
    let spinning = AUTO_ROTATE && !reduceMotion;
    controls.autoRotate = spinning;
    controls.autoRotateSpeed = PLAIN_SPIN;

    // With auto-rotate on: it stops at the first touch and starts again 4 seconds after letting go.
    let resumeTimer = null;
    controls.addEventListener('start', () => {
        controls.autoRotate = false;
        clearTimeout(resumeTimer);
    });
    controls.addEventListener('end', () => {
        if (spinning) resumeTimer = setTimeout(() => { controls.autoRotate = true; }, 4000);
    });

    // Left and right arrow keys turn the cake (OrbitControls would pan, which is off); up and down tilt the plain cake.
    const onKey = (event) => {
        const turn = { ArrowLeft: -1, ArrowRight: 1 }[event.key] ?? 0;
        const tilt = tilts() ? ({ ArrowUp: -1, ArrowDown: 1 }[event.key] ?? 0) : 0;
        if (!turn && !tilt) return;
        event.preventDefault();
        controls.dispatchEvent({ type: 'start' });
        const offset = camera.position.clone().sub(controls.target);
        const spherical = new THREE.Spherical().setFromVector3(offset);
        spherical.theta += turn * (Math.PI / 12);
        spherical.phi = THREE.MathUtils.clamp(spherical.phi + tilt * 0.12, controls.minPolarAngle, controls.maxPolarAngle);
        camera.position.copy(controls.target).add(new THREE.Vector3().setFromSpherical(spherical));
        controls.dispatchEvent({ type: 'end' });
    };
    container.addEventListener('keydown', onKey);

    // Camera moves (a new view, or a taller or wider cake) ease over a moment instead of jumping.
    let tween = null;
    let fit = { distance: 16, targetY: 1 };
    let phiGoal = VIEWS.angle;

    // theta: turn round to that side too (0 = the front of a design photo), the short way.
    function moveCamera(ms = 700, theta = null) {
        const offset = camera.position.clone().sub(controls.target);
        const from = new THREE.Spherical().setFromVector3(offset);
        const turn = theta === null ? 0 : Math.atan2(Math.sin(theta - from.theta), Math.cos(theta - from.theta));
        // The locked height opens just enough for the move, and locks again at its end.
        controls.minPolarAngle = Math.min(from.phi, phiGoal);
        controls.maxPolarAngle = Math.max(from.phi, phiGoal);
        tween = {
            start: performance.now(),
            ms: reduceMotion ? 0 : ms,
            phi: [from.phi, phiGoal],
            theta: [from.theta, from.theta + turn],
            radius: [from.radius, fit.distance],
            targetY: [controls.target.y, fit.targetY],
        };
    }

    function stepTween(now) {
        if (!tween) return;
        const t = tween.ms ? Math.min(1, (now - tween.start) / tween.ms) : 1;
        const e = 1 - Math.pow(1 - t, 3);
        const lerp = ([a, b]) => a + (b - a) * e;

        controls.target.y = lerp(tween.targetY);
        const spherical = new THREE.Spherical().setFromVector3(camera.position.clone().sub(controls.target));
        spherical.phi = lerp(tween.phi);
        if (tween.theta[0] !== tween.theta[1]) spherical.theta = lerp(tween.theta);
        spherical.radius = lerp(tween.radius);
        camera.position.copy(controls.target).add(new THREE.Vector3().setFromSpherical(spherical));
        if (t >= 1) {
            tween = null;
            lockTilt(phiGoal);
        }
    }

    // Keeps the foot of the stand on the scene's table: the view is shifted up or down so the foot lands on the
    // table's spot, wherever the camera is. Looking down from nearly overhead the foot is hidden under the cake, so
    // the shift fades out there (it would push the cake off the stage).
    let footY = 0;
    const foot = new THREE.Vector3();
    const backdrop = sceneOfPage();
    function standOnTable() {
        camera.clearViewOffset();
        if (!cake) return;
        const w = container.clientWidth;
        const h = container.clientHeight;
        if (!w || !h) return;

        // Where the spot is on the stage: the share of the scene's height that cover shows, then the spot within it.
        const shown = Math.min(1, backdrop.aspect / (w / h));
        const spotNdc = 1 - 2 * ((backdrop.footY - (1 - shown) / 2) / shown);

        camera.updateMatrixWorld();
        const footNdc = foot.set(0, footY, 0).project(camera).y;
        const shift = (spotNdc - footNdc) * smoothstep(0.55, 1.0, controls.getPolarAngle());
        if (Math.abs(shift) > 0.001) camera.setViewOffset(w, h, 0, (shift * h) / 2, w, h);
    }

    // A design's standing toppings fade out as the camera rises towards its top photo (which shows them from above):
    // fully there at the photo's height, gone well before the top view.
    function fadeToppings() {
        const fade = cake?.userData.fadeToppings;
        if (!fade) return;
        const shown = smoothstep(fade.phi - 0.55, fade.phi - 0.08, controls.getPolarAngle());
        fade.materials.forEach((material) => {
            material.opacity = shown;
            material.alphaTest = Math.max(0.01, 0.4 * shown);
        });
    }

    // Seen from where it was photographed a design is the photo itself (photoFront()); behind it stands the modelled
    // cake, without its toppings. As it turns away those appear, then the photo fades off.
    function fadeFront() {
        const front = cake?.userData.front;
        if (!front) return;
        const away = Math.abs(Math.atan2(camera.position.x, camera.position.z));
        // A photo that cuts the cake off at its sides needs the model beside it from the start.
        const model = front.cutOff ? 1 : smoothstep(FRONT.model[0], FRONT.model[1], away);
        const photo = 1 - smoothstep(FRONT.photo[0], FRONT.photo[1], away);
        front.mesh.visible = photo > 0;
        front.mesh.material.opacity = photo;
        front.behind.forEach(({ material, opacity, transparent }) => {
            material.transparent = transparent || model < 1;
            material.opacity = opacity * model;
        });
    }

    // Draw only while the viewer is on screen and the tab is visible, and then only frames where something changed:
    // the camera moved (a drag, the slow turn, a camera move) or the cake did (redraw()). A still cake costs nothing.
    let onScreen = true;
    let dirty = true;
    const redraw = () => { dirty = true; };
    const castShadows = () => {
        renderer.shadowMap.needsUpdate = true;
        redraw();
    };
    const tick = (now) => {
        const tweening = Boolean(tween);
        stepTween(now);
        const moved = controls.update();
        if (!tweening && !moved && !dirty) return;
        dirty = false;
        fadeToppings();
        fadeFront();
        standOnTable();
        renderer.render(scene, camera);
    };
    const updateLoop = () => {
        redraw();
        renderer.setAnimationLoop(onScreen && !document.hidden ? tick : null);
    };
    const visibility = new IntersectionObserver(([entry]) => { onScreen = entry.isIntersecting; updateLoop(); });
    visibility.observe(container);
    document.addEventListener('visibilitychange', updateLoop);

    const resize = () => {
        const width = container.clientWidth;
        const height = container.clientHeight;
        if (!width || !height) return;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        renderer.render(scene, camera); // resizing clears the canvas: draw again now, not a frame later (no flash)
        redraw(); // and once more with the stand's foot put back on the table for the new shape
    };
    const resizer = new ResizeObserver(resize);
    resizer.observe(container);
    resize();
    updateLoop();

    let cake = null;
    let renderToken = 0;
    let stillDesign = false; // showFront(): a design held still, its photographed side to the camera
    let shownDesign = null; // the design photo on show, so a new design turns its front to the camera
    let designTilts = false; // the design on show has a photo of its top, so it can be tilted to look down on it
    let shownShape = null; // everything render() was last given except the message, to tell a message-only change
    let writing = null; // the message on the plain cake's top
    let topOf = null; // { radius, y } of the plain cake's top, where the writing goes
    let writeTimer = null;
    let stopWarming = null;

    // A new cake (or new writing) arrives smoothly: a still of the cake on show is laid over the stage and fades
    // out while the new one is already drawn beneath it. The still is taken right after drawing, while the
    // canvas still holds that frame.
    if (getComputedStyle(container).position === 'static') container.style.position = 'relative';
    let still = null;
    function crossfade(ms = 450) {
        const canvas = renderer.domElement;
        if (reduceMotion || !cake || !canvas.width || !canvas.height) return;
        standOnTable();
        renderer.render(scene, camera);
        const shot = document.createElement('canvas');
        shot.width = canvas.width;
        shot.height = canvas.height;
        shot.getContext('2d').drawImage(canvas, 0, 0);
        shot.setAttribute('aria-hidden', 'true');
        shot.style.cssText = `position:absolute;inset:0;width:100%;height:100%;pointer-events:none;transition:opacity ${ms}ms ease;`;
        still?.remove();
        still = shot;
        container.appendChild(shot);
        requestAnimationFrame(() => requestAnimationFrame(() => { shot.style.opacity = '0'; }));
        setTimeout(() => { shot.remove(); if (still === shot) still = null; }, ms + 100);
    }

    // Where the camera stands for a design: seen nearly from the side, the stand's plate must fit across, the cake with
    // its toppings (about a third of the radius above its top) and the stand top to bottom.
    function frameDesign(height, foot, radius) {
        const halfV = Math.tan(THREE.MathUtils.degToRad(camera.fov / 2));
        const plate = radius * 1.21;
        const across = (plate * 1.08) / (halfV * camera.aspect);
        const tall = (((height + radius * 0.35 - foot) / 2) * 1.08) / halfV;

        return { distance: Math.max(across, tall) + plate, targetY: (height + radius * 0.35 + foot) / 2 };
    }

    async function render(spec) {
        const token = ++renderToken;
        clearTimeout(writeTimer);
        const shape = JSON.stringify({ ...spec, message: null });
        if (cake && shape === shownShape) {
            // Only the message changed: keep the cake and rewrite its top once typing pauses (every letter would
            // otherwise paint a new 1024 px picture).
            writeTimer = setTimeout(() => placeWriting(spec?.message, token, true), 180);
            return;
        }
        const layers = spec?.layers ?? [];
        const radius = radiusForKg(spec?.kg);
        const topCream = layers[layers.length - 1]?.cream ?? {};
        const design = spec?.design?.image ? spec.design : null;

        // Every picture this cake needs, loaded once and kept for the next pick.
        const toppings = design?.toppings ?? [];
        const frames = design?.turn !== false && (design?.frames ?? []).length > 1 ? design.frames : [];
        const urls = design
            ? [...new Set([design.image, design.topImage, design.frontImage, design.topPhoto, ...frames, ...toppings.map((topping) => topping.image)].filter(Boolean))]
            : [...new Set(layers.flatMap((layer) => [layer.sponge?.side, layer.cream?.side]).concat(topCream.top, spec?.photo).filter(Boolean))];
        const loaded = new Map(await Promise.all(urls.map(async (url) => [url, await loadTexture(url)])));
        if (token !== renderToken) return; // a newer pick arrived while loading

        const photo = design ? loaded.get(design.image) : null;
        // A turn is only used whole: with a photo missing the rest would no longer be evenly spaced.
        const turn = frames.map((url) => loaded.get(url));
        const anisotropy = renderer.capabilities.getMaxAnisotropy();
        const first = !cake;
        const built = photo
            ? buildDesignCake(photo, design.fit, toppings.filter((t) => modelled(t) || loaded.get(t.image)).map((t) => ({ ...t, texture: loaded.get(t.image) ?? null })), radius, anisotropy, loaded.get(design.topImage), turn.every(Boolean) ? turn : [],
                loaded.get(design.topPhoto) ? { texture: loaded.get(design.topPhoto), fit: design.topFit } : null, design.frameFits ?? [], (height) => frameDesign(height, STAND_FOOT * radius, radius), loaded.get(design.frontImage))
            : buildCake(layers, radius, loaded, anisotropy, loaded.get(spec?.photo) ?? null);
        // Its materials are made ready on the graphics card first (in the background where the browser can), so
        // showing it never stalls a frame.
        await renderer.compileAsync?.(built.group, camera, scene).catch(() => null);
        if (token !== renderToken) {
            disposeGroup(built.group);
            return;
        }
        crossfade();
        // The writing is kept for the new cake when it says the same (placeWriting() moves it onto the new top).
        cake?.remove(writing);
        if (cake) {
            scene.remove(cake);
            disposeGroup(cake);
        }
        cake = built.group;
        footY = built.foot;
        scene.add(cake);
        shownShape = shape;
        topOf = photo ? null : { radius, y: built.height };
        stopWarming?.();
        stopWarming = photo ? null : warmShapes(radius);
        placeWriting(spec?.message, token);

        const height = built.height;

        // A design turns slowly, starting from the side that was photographed, seen from the photo's height.
        const turnToFront = Boolean(photo) && design.image !== shownDesign;
        if (photo) phiGoal = built.viewPhi; // a new fit can change it
        else if (shownDesign) phiGoal = VIEWS.angle; // back to the plain cake's usual angle
        shownDesign = photo ? design.image : null;
        designTilts = DESIGN_TILT && Boolean(photo && built.tilts);
        spinning = (photo ? !stillDesign : AUTO_ROTATE) && !reduceMotion;
        clearTimeout(resumeTimer);
        controls.autoRotate = spinning;
        controls.autoRotateSpeed = photo ? DESIGN_SPIN : PLAIN_SPIN;

        // Light from the front left and above; its shadow box just covers the plate.
        key.position.set(-radius * 1.6, height + 11, radius * 2.2);
        key.target.position.set(0, height / 2, 0);
        const box = radius * 1.9;
        Object.assign(key.shadow.camera, { left: -box, right: box, top: box, bottom: -box, near: 1, far: 30 });
        key.shadow.camera.updateProjectionMatrix();
        castShadows();

        // Frame the whole cake and its pedestal stand (built.foot is the bottom of the stand).
        // The narrower of the two view angles decides: the stage is taller than wide.
        const halfV = THREE.MathUtils.degToRad(camera.fov / 2);
        const halfH = Math.atan(Math.tan(halfV) * camera.aspect);
        const reach = Math.hypot(radius * 1.25, (height - built.foot) / 2 + 0.2);
        fit = photo
            ? frameDesign(height, built.foot, radius)
            : { distance: (reach / Math.sin(Math.min(halfV, halfH))) * 1.08, targetY: (height + built.foot) / 2 };
        controls.minDistance = fit.distance * 0.55;
        controls.maxDistance = fit.distance * 1.6;
        moveCamera(first ? 0 : 600, turnToFront ? 0 : null);
    }

    // Writes the message on the plain cake's top (a design has its own top: nothing is written there).
    // fade: the cake stays and only its writing changes, so the old writing fades into the new.
    async function placeWriting(message, token, fade = false) {
        const text = topOf && message?.text?.trim() ? message.text.trim() : '';
        const key = text ? `${text}|${message.color}|${topOf.radius}` : '';
        if (writing && key && writing.userData.key === key && cake) {
            // The same writing on a new cake: moved onto its top, not painted again.
            writing.position.y = topOf.y;
            cake.add(writing);
            castShadows();
            return;
        }
        if (text) {
            // The script font comes from Google Fonts; wait for it so the first letters aren't drawn in a fallback.
            await document.fonts?.load(`700 120px ${WRITING.font}`).catch(() => null);
            if (token !== renderToken) return;
        }
        // The new writing is made and readied on the graphics card before the old one goes, so nothing stalls.
        const next = text && cake ? makeWriting(text, message.color, topOf.radius, topOf.y, renderer.capabilities.getMaxAnisotropy()) : null;
        if (next) {
            next.userData.key = key;
            await renderer.compileAsync?.(next, camera, scene).catch(() => null);
            if (token !== renderToken) {
                disposeWriting(next);
                return;
            }
        }
        if (fade) crossfade(300);
        if (writing) {
            writing.parent?.remove(writing);
            disposeWriting(writing);
            writing = null;
        }
        if (next) {
            writing = next;
            cake.add(writing);
        }
        castShadows();
    }

    function setView(name) {
        if (shownDesign) return; // a design stays at its photo's height
        phiGoal = VIEWS[name] ?? VIEWS.angle;
        controls.dispatchEvent({ type: 'start' });
        moveCamera();
        controls.dispatchEvent({ type: 'end' });
    }

    // Turns a design's photographed side to the camera and holds it there (still = true), or lets it turn again.
    function showFront(still = true) {
        stillDesign = still;
        spinning = (shownDesign ? !still : AUTO_ROTATE) && !reduceMotion;
        clearTimeout(resumeTimer);
        controls.autoRotate = spinning;
        if (still) moveCamera(600, 0);
    }

    function dispose() {
        renderer.setAnimationLoop(null);
        clearTimeout(resumeTimer);
        clearTimeout(writeTimer);
        stopWarming?.();
        still?.remove();
        if (writing) disposeWriting(writing);
        visibility.disconnect();
        resizer.disconnect();
        document.removeEventListener('visibilitychange', updateLoop);
        container.removeEventListener('keydown', onKey);
        controls.dispose();
        if (cake) disposeGroup(cake);
        scene.environment?.dispose();
        renderer.dispose();
        renderer.domElement.remove();
    }

    return { render, setView, showFront, dispose };
}

/** A plain cake from its layers, or a photo cake with the picture on top: { group, height, foot } (foot: the bottom of its stand). */
function buildCake(layers, radius, loaded, anisotropy, photo = null) {
    const group = new THREE.Group();
    const circumference = 2 * Math.PI * radius;
    const side = (kind, surface, height, offset = 0) => sideMaterial(kind, surface, loaded.get(surface?.side), height, circumference, anisotropy, offset);
    const add = (mesh) => {
        mesh.castShadow = true;
        mesh.receiveShadow = true;
        group.add(mesh);
        return mesh;
    };
    let y = 0;

    layers.forEach((layer, index) => {
        // The pictures start at a different place on each layer, so they don't line up.
        add(new THREE.Mesh(spongeShape(radius, y), side('sponge', layer.sponge, SPONGE_H, index * 0.37))).position.y = y;
        y += SPONGE_H;

        add(new THREE.Mesh(creamShape(radius, y), side('cream', layer.cream, CREAM_H, index * 0.61))).position.y = y;
        y += CREAM_H;
    });

    // Frosting on top, in the top layer's cream: a rounded edge, a swirled top with its top picture, piped rosettes.
    const topCream = layers[layers.length - 1]?.cream ?? {};
    add(new THREE.Mesh(rimShape(radius, y), side('cream', topCream, TOP_H))).position.y = y;
    add(new THREE.Mesh(shared(`top:${radius}`, () => topGeometry(radius - TOP_ROUND, radius)), topMaterial(topCream, loaded, radius, anisotropy))).position.y = y + TOP_H;

    if (photo) {
        group.add(makePhotoTop(photo, radius, y + TOP_H, anisotropy));
    } else {
        const creamTone = averageColor(loaded.get(topCream.top) ?? loaded.get(topCream.side), topCream.color || FALLBACK_COLOR.cream);
        group.add(makeRosettes(radius, y + TOP_H, creamTone));
    }

    // A few crumbs fallen on the plate, in the bottom sponge's color.
    const bottomSponge = layers[0]?.sponge ?? {};
    if (CRUMBS > 0) group.add(makeCrumbs(radius, averageColor(loaded.get(bottomSponge.side), bottomSponge.color || FALLBACK_COLOR.sponge)));

    // The same pedestal stand as the designs.
    const foot = addStand(group, radius);

    return { group, height: y + TOP_H, foot };
}

/** Stands a cake (sitting at y = 0) on the champagne-gold pedestal, with a soft shadow under its foot. Returns the foot's height. */
function addStand(group, radius) {
    const stand = { foot: -0.66 * radius, geometry: shared(`stand:${radius}`, () => standGeometry(radius).geometry) };
    const mesh = new THREE.Mesh(stand.geometry, new THREE.MeshPhysicalMaterial({
        color: 0xcbbf9f, metalness: 0.6, roughness: 0.32, clearcoat: 0.6, clearcoatRoughness: 0.2, envMapIntensity: 1.1,
    }));
    mesh.receiveShadow = true; // the cake's shadow falls on the plate
    group.add(mesh);

    const contact = new THREE.Mesh(
        new THREE.PlaneGeometry(radius * 1.4, radius * 1.4),
        new THREE.MeshBasicMaterial({ map: shadowTexture(), transparent: true, depthWrite: false }),
    );
    contact.rotation.x = -Math.PI / 2;
    contact.position.y = stand.foot + 0.002;
    group.add(contact);

    // Where the cake stands on the plate little light gets in: a soft dark band just round its foot (under the cake it is hidden).
    const occlusion = new THREE.Mesh(
        new THREE.PlaneGeometry(radius * 2.4, radius * 2.4),
        new THREE.MeshBasicMaterial({ map: occlusionTexture(), transparent: true, depthWrite: false, polygonOffset: true, polygonOffsetFactor: -2 }),
    );
    occlusion.rotation.x = -Math.PI / 2;
    occlusion.position.y = 0.004;
    group.add(occlusion);

    return stand.foot;
}

/** Where a cake sits in a design photo when the admin hasn't fitted it: the bundled photos' average. */
const DEFAULT_FIT = { x: 0.5, r: 0.4, top: 0.35, bottom: 0.65, top_curve: 0.065, bottom_curve: 0.085 };
// Where the round top sits in a design's top photo when unmeasured (CakeDesign::DEFAULT_TOP_FIT): middle, radius, turn,
// and oval (its height per width: less than 1 when the photo was taken a little from the side).
const DEFAULT_TOP_FIT = { x: 0.5, y: 0.5, r: 0.45, turn: 0, oval: 1 };

/**
 * A finished design: the photo projected back onto the cake it shows. The side is the photo's front, with its sharp
 * middle repeated round the rest (repeatSide() in photo-wrap.js); a plain top is painted in its own colors (readTop()),
 * a patterned one takes the photo's view of it, squashed back to a circle.
 * toppings: [{ texture, count, ring, size, angle }] (see render()); cleanTop: the photo with them painted out of the top, or null.
 * turn: two or more photos round the cake (the cover first, same framing): the side is then unrolled from all of them
 * (turnTexture()), so the back and the sides are what was photographed there, not the front's mirror image.
 * topPhoto: { texture, fit } a photo taken straight down onto the top (fit: DEFAULT_TOP_FIT): the top wears it instead
 * of the cover's squashed view of it, and the standing toppings fade out as the camera rises to look at it.
 * Returns { group, height, foot, viewPhi, tilts } (viewPhi: the camera angle the photo was taken from; tilts: there is
 * a top photo to look down on).
 */
function buildDesignCake(photo, fitIn, toppings, radius, anisotropy, cleanTop = null, turn = [], topPhoto = null, frameFits = [], frame = null, frontCut = null) {
    const fit = { ...DEFAULT_FIT, ...(fitIn ?? {}) };
    const aspect = photo.image.width / photo.image.height; // photo width per height
    // Photo heights, in photo widths: the unit radius (fit.r) is in widths too.
    const perWidth = (share) => share / aspect;
    // How far from above it was photographed. When the photo cuts the cake off at its sides, the widest part of the
    // top's ellipse isn't in it and its curve reads too flat: the bottom's, seen longer, tells it better.
    const tilt = fit.r > 0.5 ? Math.max(fit.top_curve, fit.bottom_curve * 0.95) : fit.top_curve;
    // The photo sees the side foreshortened: how high the cake really is, and from where the stage shows it as photographed.
    const solved = solveCamera(perWidth(tilt) / fit.r, perWidth(fit.bottom - fit.top) / fit.r, (tall) => {
        const { distance, targetY } = frame(tall * radius);
        return { distance: distance / radius, targetY: targetY / radius };
    });
    const height = radius * solved.height;
    const viewPhi = solved.phi;
    const lens = lensOf(photo.image, fit);

    const map = photo.clone();
    map.anisotropy = anisotropy;
    map.wrapS = map.wrapT = THREE.ClampToEdgeWrapping;
    map.needsUpdate = true;

    const group = new THREE.Group();
    // A photo point (shares of width and height) as a texture coordinate (v counts up from the bottom).
    const uvAt = (x, y) => [x, 1 - y];

    // The side, unrolled (u = once round from the front, v = up).
    // One photo (or the same one sent several times, which shows no other side) is repeated round the cake.
    const cover = pixelsOf(photo.image, 2048);
    const picture = sharpened(cover, fit);
    const reads = [cover, ...turn.slice(1).map((frame) => pixelsOf(frame.image, 2048))];
    const distinct = reads.length > 1 && reads.every((a, i) => reads.slice(0, i).every((b) => !samePhoto(a, b)));
    const unrolled = new THREE.CanvasTexture(distinct ? turnTexture(reads, turnFits(fit, frameFits, reads.length)) : repeatTexture(pixelsOf(picture, 2048), fit));
    unrolled.colorSpace = THREE.SRGBColorSpace;
    unrolled.wrapS = THREE.RepeatWrapping; // round the back the last column meets the first
    unrolled.wrapT = THREE.ClampToEdgeWrapping;
    unrolled.anisotropy = anisotropy;
    const sidePixels = pixelsOf(unrolled.image, 2048);

    // The top: a point (x, z) on it is seen in the photo across the ellipse of the top (z towards the camera is lower).
    let topUv = (x, z) => {
        const [u, v] = lens.see(x, z);
        return uvAt(fit.x + fit.r * u, fit.top - fit.top_curve + (fit.top_curve * v) / lens.sin);
    };
    let relief = null;
    // The top without the photo's toppings printed on it (they stand on it instead), so nothing smears as it turns:
    // the photo with them painted out when the server made one, else their colors filled away here. A photo taken
    // straight down onto the top replaces all that: its round top is laid flat, turned so its front is the cover's.
    const isTopping = toppingColors(cover, fit, toppings.map((t) => t.texture).filter(Boolean));
    const face = readTop(cover, fit, isTopping, toppings.map((t) => ({
        count: t.count || 1, ring: t.ring || 0, size: t.size || 0, angle: t.angle || 0,
        tall: modelled(t) || !t.texture ? 0.8 : t.texture.image.height / t.texture.image.width,
    })));
    // Without a photo of the top, the toppings lying on it (piping, roses, curls) are raised from the cover's view of
    // it. Toppings already cut out stand on it by themselves: then only what is left on the painted top is raised.
    const topView = cleanTop ? pixelsOf(cleanTop.image, 2048) : cover;
    const raised = !topPhoto && (cleanTop || !toppings.length) ? raisedTop((cleanTop ?? photo).image, topView, fit, cleanTop ? cover : null) : null;
    let bareMap = null;
    let toppingMap = null;
    let topMap = map;
    if (raised) {
        const seen = raised.bleed(pixelsOf(cleanTop ? sharpened(topView, fit) : picture, 2048));
        topMap = new THREE.CanvasTexture(canvasOf(seen));
        toppingMap = new THREE.CanvasTexture(canvasOf(raised.atlas(seen)));
        toppingMap.anisotropy = anisotropy;
        bareMap = new THREE.CanvasTexture(canvasOf(raised.clean));
        topMap.colorSpace = toppingMap.colorSpace = bareMap.colorSpace = THREE.SRGBColorSpace;
    } else if (topPhoto) {
        const tf = { ...DEFAULT_TOP_FIT, ...(topPhoto.fit ?? {}) };
        const across = (topPhoto.texture.image?.width || 1) / (topPhoto.texture.image?.height || 1); // r is in widths
        const a = THREE.MathUtils.degToRad(tf.turn);
        topUv = (x, z) => {
            const px = x * Math.cos(a) - z * Math.sin(a);
            const py = x * Math.sin(a) + z * Math.cos(a);
            return uvAt(tf.x + tf.r * px, tf.y + tf.r * across * tf.oval * py);
        };
        // A cut-out picture of the toppings alone has see-through parts: the top's own color shows there,
        // and the toppings stand up from it.
        const pixels = pixelsOf(topPhoto.texture.image, 2048);
        relief = topRelief(pixels, topUv);
        if (face && fillClear(pixels, face.middle)) {
            topMap = new THREE.CanvasTexture(canvasOf(pixels));
            topMap.colorSpace = THREE.SRGBColorSpace;
        } else {
            topMap = topPhoto.texture.clone();
        }
        topMap.wrapS = topMap.wrapT = THREE.ClampToEdgeWrapping;
        topMap.needsUpdate = true;
    } else if (cleanTop) {
        topMap = cleanTop.clone();
        topMap.wrapS = topMap.wrapT = THREE.ClampToEdgeWrapping;
        topMap.needsUpdate = true;
    } else if (face && (face.seen < PLAIN_TOP.covered || face.share >= (toppings.length ? PLAIN_TOP.dressed : PLAIN_TOP.bare))) {
        // A plain top is painted in its own colors, seen from above: nothing stretched, no background at its edge.
        topUv = (x, z) => [0.5 + x / 2, 0.5 - z / 2];
        topMap = new THREE.CanvasTexture(canvasOf(paintTop(face.share < 0.5 ? [face.base] : face.rings)));
        topMap.colorSpace = THREE.SRGBColorSpace;
    } else if (toppings.length) {
        topMap = cleanTopTexture(photo, fit, isTopping);
    }
    topMap.anisotropy = anisotropy;
    // One surface for side, piping, rounded edge and top, in the photo's own colors and light (not relit), only
    // darkening a little as the side turns away.
    const { geometry, topY } = designBody({ radius, height, side: sidePixels, piping: findPiping(sidePixels), topUv, relief, raised });
    const body = new THREE.Mesh(geometry, photoMaterial(unrolled, DESIGN_SHADE, topMap, bareMap, raised?.view, toppingMap));
    body.castShadow = true;
    body.receiveShadow = true;
    group.add(body);
    if (topMap !== map) map.dispose(); // the photo's own copy ended up unused

    // Toppings the photos showed to be swirls, kisses or balls are modelled in 3D, in their color, where they are.
    toppings.filter(modelled).forEach((topping) => group.add(makeTopping(topping, radius, topY)));

    // The rest, cut out of the photo, as bodies standing on the top where the photo has them (toppingBody()): they go
    // round with the cake, their backs the mirror image of their fronts. Those of a ring face outwards.
    const fading = [];
    toppings.filter((topping) => !modelled(topping) && topping.texture).forEach(({ texture, count, ring, size, angle }) => {
        const { geometry, picture } = toppingGeometry(texture.image, count > 1);
        if (!geometry) return;
        const map = new THREE.CanvasTexture(picture);
        map.colorSpace = THREE.SRGBColorSpace;
        map.anisotropy = anisotropy;
        const material = new THREE.MeshBasicMaterial({ map, vertexColors: true, toneMapped: false, transparent: Boolean(topPhoto) });
        fading.push(material);
        const width = size * radius;
        // It stands upright, and the photo, looking down at it, shows it a little less tall than it is.
        const tall = width * Math.min(1.25, 1 / Math.sin(viewPhi));
        const sunk = TOPPING_SINK * tall * (texture.image.height / texture.image.width);
        // One standing by itself at the back (or front) edge, too deep to stand there, is moved in: its body would else
        // be cut off flat at the rim.
        const place = count === 1 ? stoodIn(geometry, width / radius, ring, THREE.MathUtils.degToRad(angle), Math.cos(viewPhi)) : null;
        for (let i = 0; i < count; i++) {
            const around = THREE.MathUtils.degToRad(angle) + (i / count) * Math.PI * 2;
            const body = new THREE.Mesh(count === 1 ? withinRim(geometry, width / radius, place.x, place.z) : geometry, material);
            const scale = count === 1 ? 1 : 0.96 + hash(i, count, 7) * 0.08; // each of a ring a little larger or smaller, as piped by hand
            body.scale.set(width * scale, tall * scale, width * scale);
            const [x, z] = place ? [place.x, place.z] : [Math.sin(around) * ring, Math.cos(around) * ring];
            body.position.set(x * radius, topY - sunk, z * radius);
            if (count > 1) body.rotation.y = around;
            group.add(body);
            if (count === 1) continue;
            const shade = new THREE.Mesh(
                shared('topping-shade', () => new THREE.PlaneGeometry(1, 1).rotateX(-Math.PI / 2)),
                new THREE.MeshBasicMaterial({ map: shadowTexture(), transparent: true, opacity: 0.45, depthWrite: false }),
            );
            shade.scale.set(width * 1.5, 1, width * 1.5);
            shade.position.set(body.position.x, topY + 0.004, body.position.z);
            group.add(shade);
        }
    });

    if (topPhoto && fading.length) group.userData.fadeToppings = { materials: fading, phi: viewPhi };

    // Its front: the cake as photographed.
    if (frontCut) {
        const materials = new Set();
        group.traverse((object) => object !== body && [object.material].flat().filter(Boolean).forEach((material) => materials.add(material)));
        const mesh = photoFront(frontCut, fit, tilt, radius, topY, anisotropy);
        group.add(mesh);
        group.userData.front = { mesh, cutOff: fit.x - fit.r < 0 || fit.x + fit.r > 1, behind: [...materials].map((material) => ({ material, opacity: material.opacity, transparent: material.transparent })) };
    }

    // The pedestal stand from the photos: a wide plate on a slim stem and a flared foot, in champagne gold.
    const foot = addStand(group, radius);

    return { group, height, foot, viewPhi, tilts: Boolean(topPhoto) };
}

/**
 * The cake cut out of its photo (CakeDesign::$front_image) as a surface in 3D: every point of the photo lies where the
 * cake is there (on its side, on its top, or standing at the top's back edge), so from the photo's own angle it is the
 * photo and it moves with the cake as that starts to turn. Drawn over the cake: fadeFront() fades between them.
 */
function photoFront(texture, fit, tilt, radius, topY, anisotropy) {
    const lens = lensOf(texture.image, { ...fit, top_curve: tilt });
    const [columns, rows] = FRONT.grid;
    const { width, height } = texture.image;
    const geometry = new THREE.PlaneGeometry(1, 1, columns, rows);
    const position = geometry.attributes.position;
    const uv = geometry.attributes.uv;
    for (let i = 0; i < position.count; i++) {
        const u = (uv.getX(i) - fit.x) / fit.r;
        const v = ((1 - uv.getY(i) - (fit.top - tilt)) * height) / (fit.r * width);
        const [x, y, z] = lens.onCake(u, v);
        position.setXYZ(i, x * radius, topY + y * radius, z * radius);
    }
    const map = texture.clone();
    map.anisotropy = anisotropy;
    map.needsUpdate = true;
    const mesh = new THREE.Mesh(geometry, new THREE.MeshBasicMaterial({ map, transparent: true, depthTest: false, depthWrite: false, toneMapped: false, side: THREE.DoubleSide }));
    mesh.renderOrder = 10;
    mesh.frustumCulled = false;

    return mesh;
}

/** photoTop(), kept for the picture and fit it was last read with: changing a topping or going back to a design is then instant. */
const raisedTops = new WeakMap();
function raisedTop(image, pixels, fit, cover) {
    const key = JSON.stringify(fit);
    const before = raisedTops.get(image);
    if (before?.key === key) return before.top;
    const top = photoTop(pixels, fit, cover?.width === pixels.width && cover.height === pixels.height ? cover : null);
    raisedTops.set(image, { key, top });

    return top;
}

/** toppingBody() of a loaded cut-out and the picture it wears, kept for the cut-out: changing a topping or going back to a design is then instant. */
const toppingBodies = new WeakMap();
function toppingGeometry(image, allRound) {
    if (!toppingBodies.has(image)) toppingBodies.set(image, {});
    const kept = toppingBodies.get(image);
    if (!kept[allRound]) {
        const pixels = pixelsOf(image, 512);
        const geometry = toppingBody(pixels, allRound);
        if (geometry) geometry.userData.shared = true;
        kept[allRound] = { geometry, picture: canvasOf(runOut(pixels)) };
    }

    return kept[allRound];
}

/**
 * Where a single topping stands on the top (shares of the radius), moved straight towards the middle's line as far as
 * its body needs to stay over the top. Across it stays where the photo has it; seen from the photo's height (down:
 * how much a step back shows as a step up) it may only sink a little, so the front still looks like the photo.
 */
function stoodIn(geometry, width, ring, around, down) {
    const [x, z] = [Math.sin(around) * ring, Math.cos(around) * ring];
    const { position } = geometry.attributes;
    let most = Infinity; // how far from the middle's line it can stand
    for (let k = 0; k < position.count; k++) {
        const room = 0.95 ** 2 - (x + position.getX(k) * width) ** 2;
        most = Math.min(most, Math.sqrt(Math.max(0, room)) - Math.abs(position.getZ(k)) * width);
    }
    const move = Math.min(Math.max(0, Math.abs(z) - Math.max(0, most)), STAND_IN / Math.max(0.01, down));

    return { x, z: z - Math.sign(z) * move };
}

/** A topping's body (width: shares of the radius; standing at x, z) drawn in to the rim where it would hang over it. */
function withinRim(geometry, width, x, z) {
    const { position } = geometry.attributes;
    let bent = null;
    for (let k = 0; k < position.count; k++) {
        const [px, pz] = [x + position.getX(k) * width, z + position.getZ(k) * width];
        const out = Math.hypot(px, pz);
        if (out <= 0.95) continue;
        bent ??= geometry.clone();
        bent.attributes.position.setX(k, ((px * 0.95) / out - x) / width);
        bent.attributes.position.setZ(k, ((pz * 0.95) / out - z) / width);
    }
    if (bent) bent.userData = {};

    return bent ?? geometry;
}

/** Whether a design's topping is drawn as a 3D shape (else its cut-out picture is given a body). */
function modelled(topping) {
    return ['swirl', 'kiss', 'ball'].includes(topping?.kind);
}

/**
 * One topping of a design (or a ring of them: count round the ring from angle) as 3D shapes in its color:
 * 'swirl' a piped rosette, 'kiss' a pointed, ridged chocolate drop, 'ball' a glossy sphere (a red one gets a stalk: a
 * cherry). size is the width as a share of the radius; each is turned and sized a little differently, piped by hand.
 */
function makeTopping({ kind, color, count, ring, size, angle }, radius, topY) {
    const half = Math.max(0.02, size) * radius / 2;
    const tone = new THREE.Color(color || '#f4ead8');
    const look = TOPPING_LOOK[kind];
    const geometry = shared(`${kind}:${half.toFixed(3)}`, () => TOPPING_SHAPES[kind](half));
    const material = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: look.roughness, emissive: tone, emissiveIntensity: look.glow, vertexColors: Boolean(geometry.attributes.color) });
    const total = Math.max(1, Math.round(count || 1));
    const mesh = new THREE.InstancedMesh(geometry, material, total);
    mesh.castShadow = true;
    mesh.receiveShadow = true;

    const matrix = new THREE.Matrix4();
    const quaternion = new THREE.Quaternion();
    const shade = new THREE.Color();
    const up = new THREE.Vector3(0, 1, 0);
    for (let i = 0; i < total; i++) {
        const around = THREE.MathUtils.degToRad(angle || 0) + (i / total) * Math.PI * 2;
        const out = (ring || 0) * radius;
        const scale = 0.94 + hash(i, kind.length, 3) * 0.12;
        // A ball keeps its stalk leaning outwards; piping is turned any way.
        quaternion.setFromAxisAngle(up, kind === 'ball' ? around : hash(i, 5, 2) * Math.PI * 2);
        matrix.compose(new THREE.Vector3(Math.sin(around) * out, topY - half * look.sink, Math.cos(around) * out), quaternion, new THREE.Vector3(scale, scale, scale));
        mesh.setMatrixAt(i, matrix);
        mesh.setColorAt(i, shade.copy(tone).multiplyScalar(0.96 + hash(i, 2, 8) * 0.06));
    }

    if (kind !== 'ball' || !(tone.r > tone.g * 1.8 && tone.r > tone.b * 1.5)) return mesh;

    // A cherry's stalk: a thin curved stem from its top.
    const group = new THREE.Group();
    group.add(mesh);
    const stem = new THREE.InstancedMesh(
        shared(`stalk:${half.toFixed(3)}`, () => stalkGeometry(half)),
        new THREE.MeshStandardMaterial({ color: 0x5b4a22, roughness: 0.7 }),
        total,
    );
    stem.castShadow = true;
    for (let i = 0; i < total; i++) {
        mesh.getMatrixAt(i, matrix);
        stem.setMatrixAt(i, matrix);
    }
    group.add(stem);

    return group;
}

/** How each modelled topping looks: how shiny (roughness), how much its own color glows, how far it sits in the top. */
const TOPPING_LOOK = {
    swirl: { roughness: 0.85, glow: 0.1, sink: 0.08 },
    kiss: { roughness: 0.38, glow: 0.12, sink: 0.05 },
    ball: { roughness: 0.22, glow: 0.14, sink: 0.25 },
};

const TOPPING_SHAPES = {
    swirl: (half) => swirlGeometry(half),
    kiss: (half) => kissGeometry(half),
    ball: (half) => {
        const geometry = new THREE.SphereGeometry(half, 40, 28);
        geometry.translate(0, half, 0);
        return geometry;
    },
};

/**
 * A rosette piped with a star tip, as on a design's top: a rounded dome a little lower than wide, its ridges
 * spiralling up to a soft peak in the middle.
 */
function swirlGeometry(half) {
    const radial = 120;
    const rings = 40;
    const ridges = 7;
    const positions = [];
    const indices = [];
    const shades = []; // darker down in the grooves, where less light reaches
    for (let j = 0; j <= rings; j++) {
        const v = j / rings;
        // A dome as piped with a star nozzle: wide and steep at the foot, drawn up to a small peak.
        const profile = half * Math.pow(1 - v, 0.48) * (1 - 0.32 * v);
        for (let i = 0; i <= radial; i++) {
            const a = (i / radial) * Math.PI * 2;
            // The ridges turn round as they rise (piped in a spiral), deepest halfway up.
            const groove = Math.cos(ridges * (a + v * 1.5));
            const r = profile * (1 + 0.17 * groove * Math.sin(Math.PI * Math.min(1, v * 0.8 + 0.2)));
            const y = half * 1.28 * (v + 0.04 * groove * v * (1 - v) * 4);
            const lit = 1 - 0.34 * (0.5 - 0.5 * groove) * (1 - v * v) - 0.12 * (1 - v) * (1 - v);
            shades.push(lit, lit, lit);
            positions.push(Math.cos(a) * r, y, Math.sin(a) * r);
        }
    }
    for (let j = 0; j < rings; j++) {
        for (let i = 0; i < radial; i++) {
            const a = j * (radial + 1) + i;
            const b = a + radial + 1;
            indices.push(a, b, a + 1, b, b + 1, a + 1);
        }
    }
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setAttribute('color', new THREE.Float32BufferAttribute(shades, 3));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();
    smoothSeam(geometry);

    return geometry;
}

/** A piped chocolate kiss: a round foot drawn up into a point, with twisted ridges from the star tip. */
function kissGeometry(half) {
    const radial = 96;
    const rings = 40;
    const ridges = 11;
    const positions = [];
    const indices = [];
    const shades = []; // darker down in the grooves, where less light reaches
    for (let j = 0; j <= rings; j++) {
        const v = j / rings;
        // A rounded shoulder near the foot, then nearly straight up to the tip.
        const profile = half * Math.pow(1 - v, 1.1) * (0.9 + 0.1 * Math.sin(Math.min(v / 0.15, 1) * (Math.PI / 2)));
        for (let i = 0; i <= radial; i++) {
            const a = (i / radial) * Math.PI * 2;
            const r = profile * (1 + 0.12 * Math.cos(ridges * a + v * 0.8) * (1 - v * v));
            const lit = 1 - 0.4 * (0.5 - 0.5 * Math.cos(ridges * a + v * 0.8)) * (1 - v);
            shades.push(lit, lit, lit);
            positions.push(Math.cos(a) * r, v * half * 1.7, Math.sin(a) * r);
        }
    }
    for (let j = 0; j < rings; j++) {
        for (let i = 0; i < radial; i++) {
            const a = j * (radial + 1) + i;
            const b = a + radial + 1;
            indices.push(a, b, a + 1, b, b + 1, a + 1);
        }
    }
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setAttribute('color', new THREE.Float32BufferAttribute(shades, 3));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();
    smoothSeam(geometry);

    return geometry;
}

/** A cherry's stalk on a ball of radius half (standing on y = 0): a thin tube curving up and outwards. */
function stalkGeometry(half) {
    const curve = new THREE.QuadraticBezierCurve3(
        new THREE.Vector3(0, half * 1.9, 0),
        new THREE.Vector3(0, half * 2.9, half * 0.1),
        new THREE.Vector3(0, half * 3.4, half * 0.9),
    );

    return new THREE.TubeGeometry(curve, 16, half * 0.07, 8, false);
}

/**
 * The photo's angle to read for an angle round the cake from the front (0 to PI/2). Up to DESIGN_TRUE it is the same
 * angle; past it the photo is read ever more slowly, reaching DESIGN_EDGE at the side. It keeps moving right up to the
 * side, so no column of the photo is smeared into streaks, and the photo's foreshortened, background-edged rim is never read.
 */
function designAngle(round, limit = Math.PI / 2) {
    // A photo that only has to reach a little way round (one of a turn) is read as it is.
    if (limit <= DESIGN_EDGE) return Math.min(round, limit);
    if (round <= DESIGN_TRUE) return round;
    // Past 2 * DESIGN_EDGE - DESIGN_TRUE the ease would turn back on itself; a turn of two photos stays under it.
    const end = Math.min(limit, 2 * DESIGN_EDGE - DESIGN_TRUE - 0.01);
    const span = end - DESIGN_TRUE;
    const past = Math.min(round, end) - DESIGN_TRUE;

    return DESIGN_TRUE + past - (end - DESIGN_EDGE) * (past / span) ** 2;
}

/**
 * The fit to read each photo of a turn with: the design's fit (as saved, hand corrections included) moved by how far
 * photo k's cake was measured from the cover's, so a cake that drifted or a camera that zoomed a little still lines
 * up. Photos not measured (or a cover not measured) use the design's fit as it is.
 */
function turnFits(fit, measured, n) {
    const cover = measured?.[0];
    const keys = Object.keys(DEFAULT_FIT);
    const usable = (m) => m && keys.every((key) => Number.isFinite(m[key]));

    return Array.from({ length: n }, (_, k) => {
        const own = measured?.[k];
        if (k === 0 || !usable(cover) || !usable(own)) return fit;
        const moved = Object.fromEntries(keys.map((key) => [key, fit[key] + own[key] - cover[key]]));
        // A measurement far off from the cover's is a misread, not a drift: keep the design's fit.
        if (Math.abs(moved.r - fit.r) > fit.r * 0.25 || Math.abs(moved.x - fit.x) > 0.15) return fit;
        moved.r = Math.max(0.02, moved.r);
        moved.top_curve = Math.max(0, moved.top_curve);
        moved.bottom_curve = Math.max(0, moved.bottom_curve);
        if (moved.bottom <= moved.top + 0.02) return fit;

        return moved;
    });
}

/**
 * The side of a design unrolled from a turn of photos, as a canvas: column u is the angle u * 2PI round from the front
 * (towards +x), row 0 is the top of the side. Photo k was taken from k / n of a turn round (DESIGN_TURN says which way),
 * so each angle is read from the photo that faces it most, the same way the cover is read (designAngle() and the
 * curves of fit), and neighbouring photos cross-fade over TURN_BLEND where they meet. Every photo is evened out to the
 * cover's brightness first, so a photo taken in slightly different light doesn't show as a band. fits holds the fit
 * to read each photo with (turnFits()); fits[0] is the cover's.
 */
function turnTexture(reads, fits) {
    const fit = fits[0];
    const cover = reads[0];
    const n = reads.length;
    const [width, height] = sideSize(cover, fit);

    // Each photo's brightness gain: the middle of its side, against the cover's.
    const brightness = ({ data, width: w, height: h }, fit) => {
        let sum = 0;
        let count = 0;
        for (let y = Math.floor(fit.top * h); y < fit.bottom * h; y += 2) {
            for (let x = Math.floor((fit.x - fit.r * 0.4) * w); x < (fit.x + fit.r * 0.4) * w; x += 2) {
                if (x < 0 || y < 0 || x >= w || y >= h) continue;
                const i = (y * w + x) * 4;
                sum += data[i] * 0.299 + data[i + 1] * 0.587 + data[i + 2] * 0.114;
                count++;
            }
        }
        return count ? sum / count : 128;
    };
    const base = brightness(cover, fit);
    const gains = reads.map((read, k) => (k === 0 ? 1 : Math.min(1.25, Math.max(0.8, base / Math.max(1, brightness(read, fits[k]))))));

    // Reads a photo between its pixels (x, y in shares), so the unrolled side is as smooth as the photo.
    const sample = ({ data, width: w, height: h }, sx, sy, out, weight) => {
        const x = Math.min(w - 1.001, Math.max(0, sx * w - 0.5));
        const y = Math.min(h - 1.001, Math.max(0, sy * h - 0.5));
        const x0 = Math.floor(x);
        const y0 = Math.floor(y);
        const fx = x - x0;
        const fy = y - y0;
        const i00 = (y0 * w + x0) * 4;
        const i10 = i00 + 4;
        const i01 = i00 + w * 4;
        const i11 = i01 + 4;
        for (let c = 0; c < 3; c++) {
            const top = data[i00 + c] + (data[i10 + c] - data[i00 + c]) * fx;
            const bottom = data[i01 + c] + (data[i11 + c] - data[i01 + c]) * fx;
            out[c] += (top + (bottom - top) * fy) * weight;
        }
    };

    const lenses = reads.map((read, k) => lensOf(read, fits[k]));
    const half = Math.PI / n; // each photo is nearest for half the spacing either side
    const blend = Math.min(TURN_BLEND, half * 0.5);
    const limit = half + blend;
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    const image = ctx.createImageData(width, height);
    const pixel = [0, 0, 0];

    for (let column = 0; column < width; column++) {
        const theta = ((column + 0.5) / width) * Math.PI * 2;
        // The photos that see this angle, how much each counts, and where in each photo it is.
        const seen = [];
        for (let k = 0; k < n; k++) {
            const phi = Math.atan2(Math.sin(theta - DESIGN_TURN * k * half * 2), Math.cos(theta - DESIGN_TURN * k * half * 2));
            const away = Math.abs(phi);
            const weight = 1 - smoothstep(half - blend, half + blend, away);
            if (weight <= 0) continue;
            const read = Math.sign(phi) * designAngle(away, limit);
            const f = fits[k];
            const across = lenses[k].across(read);
            const lift = 1 - Math.sqrt(1 - across * across);
            seen.push({ k, weight, x: f.x + f.r * across, top: f.top - f.top_curve * lift, bottom: f.bottom - f.bottom_curve * lift });
        }
        const total = seen.reduce((sum, s) => sum + s.weight, 0) || 1;

        for (let row = 0; row < height; row++) {
            const t = 1 - (row + 0.5) / height; // 1 at the top of the side
            pixel[0] = pixel[1] = pixel[2] = 0;
            seen.forEach((s) => sample(reads[s.k], s.x, s.bottom + (s.top - s.bottom) * t, pixel, (s.weight / total) * gains[s.k]));
            const i = (row * width + column) * 4;
            image.data[i] = pixel[0];
            image.data[i + 1] = pixel[1];
            image.data[i + 2] = pixel[2];
            image.data[i + 3] = 255;
        }
    }
    ctx.putImageData(image, 0, 0);

    return canvas;
}

/**
 * A photo as a canvas, a small one enlarged smoothly and its edges made crisp again: on the stage a design is shown
 * larger than many photos are. A photo large enough stays as it is.
 */
function sharpened(photo, fit) {
    const source = canvasOf(photo);
    const scale = Math.min(3, ENHANCE.size / (fit.r * photo.width), 2048 / Math.max(photo.width, photo.height));
    if (scale < 1.15) return source;
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(photo.width * scale);
    canvas.height = Math.round(photo.height * scale);
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
    // What differs from its own soft copy is an edge: that difference is added once more.
    const { width, height } = canvas;
    const image = ctx.getImageData(0, 0, width, height);
    const before = image.data.slice();
    const reach = Math.max(1, Math.round(scale));
    for (let y = reach; y < height - reach; y++) {
        for (let x = reach; x < width - reach; x++) {
            const i = (y * width + x) * 4;
            for (let c = i; c < i + 3; c++) {
                const around = (before[c - reach * 4] + before[c + reach * 4] + before[c - reach * width * 4] + before[c + reach * width * 4]) / 4;
                const edge = before[c] - around;
                // Faint differences are the photo's noise: left as they are.
                if (Math.abs(edge) > 2) image.data[c] = before[c] + Math.max(-28, Math.min(28, edge * ENHANCE.edges));
            }
        }
    }
    ctx.putImageData(image, 0, 0);

    return canvas;
}

/** How large to unroll a design's side, for the detail its photo has. */
function sideSize(cover, fit) {
    return [
        Math.min(2048, Math.max(1024, Math.round((2 * Math.PI * fit.r * cover.width) / 256) * 256)),
        Math.min(1024, Math.max(128, Math.round((fit.bottom - fit.top) * cover.height * 1.25))),
    ];
}

/** The side of a design with one photo, as a canvas laid out like turnTexture()'s (repeatSide()). */
function repeatTexture(cover, fit) {
    return canvasOf(repeatSide(cover, fit, ...sideSize(cover, fit)));
}

/** Pixels ({ data, width, height }) as a canvas. */
function canvasOf({ data, width, height }) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    canvas.getContext('2d').putImageData(new ImageData(data, width, height), 0, 0);

    return canvas;
}

/** A picture's pixels, drawn at most maxWidth wide (big photos are read smaller, which is plenty and much quicker). */
function pixelsOf(source, maxWidth) {
    const scale = Math.min(1, maxWidth / source.width);
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(source.width * scale));
    canvas.height = Math.max(1, Math.round(source.height * scale));
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.drawImage(source, 0, 0, canvas.width, canvas.height);

    return ctx.getImageData(0, 0, canvas.width, canvas.height);
}

/* ---------- Shapes ---------- */

/** A pedestal cake stand (the cake sits at y = 0): { geometry, foot } where foot is the height of its base. */
function standGeometry(R) {
    const foot = STAND_FOOT * R;
    // From the middle of the base, out round the flared foot, up the stem, out under the plate, round its lip, to the middle of the top.
    const outline = new THREE.SplineCurve([
        [0.001, foot], [0.4 * R, foot], [0.46 * R, foot + 0.02 * R], [0.42 * R, foot + 0.05 * R], [0.25 * R, foot + 0.1 * R],
        [0.1 * R, foot + 0.2 * R], [0.055 * R, -0.36 * R], [0.05 * R, -0.24 * R], [0.07 * R, -0.13 * R], [0.3 * R, -0.085 * R],
        [1.0 * R, -0.055 * R], [1.19 * R, -0.04 * R], [1.21 * R, -0.015 * R], [1.19 * R, 0.002 * R], [0.9 * R, 0], [0.001, 0],
    ].map(([x, y]) => new THREE.Vector2(x, y)));
    const geometry = new THREE.LatheGeometry(outline.getSpacedPoints(120), SEGMENTS);
    geometry.computeVertexNormals();

    return { geometry, foot };
}

/*
 * The sides are pushed in and out by one noise field that runs up the whole cake (baseY is where a piece starts),
 * so where one layer ends the next begins at exactly the same width: uneven, but without steps or gaps.
 */

/**
 * A sponge layer with a slightly uneven, open-crumbed side, darker at the top and bottom where cream presses on it,
 * with browner patches where the bake's crust shows.
 */
function spongeGeometry(r, h, baseY) {
    const geometry = new THREE.CylinderGeometry(r, r, h, SEGMENTS, 40, true);
    geometry.translate(0, h / 2, 0);
    crumble(geometry, r, h, baseY);
    wobble(geometry, r, WOBBLE.side, baseY);
    shadeEdges(geometry, h, 0.07, EDGE_SHADE);
    mottle(geometry, baseY, { scale: 4.5, tint: [0.86, 0.74, 0.6], share: CRUST, vary: 0.05 });

    return geometry;
}

/** Small pits and torn bits in the sponge's side (none at its top and bottom edge, so it meets the cream flush). */
function crumble(geometry, r, h, baseY) {
    const position = geometry.attributes.position;
    for (let i = 0; i < position.count; i++) {
        const x = position.getX(i);
        const y = position.getY(i);
        const z = position.getZ(i);
        const radius = Math.hypot(x, z);
        if (radius < 1e-6) continue;
        const angle = Math.atan2(z, x);
        const edge = smoothstep(0, 0.04, y) * smoothstep(0, 0.04, h - y);
        const pit = Math.max(0, fbm(Math.cos(angle) * 38, Math.sin(angle) * 38, (baseY + y) * 38 + 2) - 0.52);
        const scale = (radius - pit * 4 * CRUMB_PITS * r * edge) / radius;
        position.setXYZ(i, x * scale, y, z * scale);
    }
}

/**
 * Multiplies the vertex colors (set by shadeEdges) by patchy noise: patches tinted by `tint` (an [r, g, b]
 * multiplier) over `share` of their strength, and a light-and-dark variation of +/- `vary`.
 */
function mottle(geometry, baseY, { scale, tint, share, vary }) {
    const position = geometry.attributes.position;
    const color = geometry.attributes.color;
    for (let i = 0; i < position.count; i++) {
        const y = position.getY(i);
        const angle = Math.atan2(position.getZ(i), position.getX(i));
        const c = Math.cos(angle);
        const s = Math.sin(angle);
        const patch = smoothstep(0.45, 0.72, fbm(c * scale, s * scale, (baseY + y) * scale * 1.5)) * share;
        const light = 1 + (fbm(c * scale * 3, s * scale * 3, (baseY + y) * scale * 4 + 9) - 0.5) * 2 * vary;
        color.setXYZ(
            i,
            color.getX(i) * light * (1 - patch + patch * tint[0]),
            color.getY(i) * light * (1 - patch + patch * tint[1]),
            color.getZ(i) * light * (1 - patch + patch * tint[2]),
        );
    }
}

/**
 * The cream between layers: pressed out by the sponge on top, so it bulges in a soft round pillow, more in some
 * places than others, with fine knife ridges running round it. It meets the sponge at exactly the sponge's width
 * (no step), tucked into a shaded crease.
 */
function creamGeometry(r, h, baseY) {
    const points = [];
    for (let i = 0; i <= 36; i++) points.push(new THREE.Vector2(r, (i / 36) * h));
    const geometry = new THREE.LatheGeometry(points, SEGMENTS);
    squeezeCream(geometry, r, h, baseY);
    wobble(geometry, r, WOBBLE.side, baseY);
    shadeEdges(geometry, h, 0.035, EDGE_SHADE * 0.75);
    mottle(geometry, baseY, { scale: 3, tint: [1, 1, 1], share: 0, vary: 0.03 });

    return geometry;
}

/** Pushes the cream out: a pillow that is 0 at the sponge, uneven round the cake, with ridges along it. */
function squeezeCream(geometry, r, h, baseY) {
    const position = geometry.attributes.position;
    for (let i = 0; i < position.count; i++) {
        const x = position.getX(i);
        const y = position.getY(i);
        const z = position.getZ(i);
        const radius = Math.hypot(x, z);
        if (radius < 1e-6) continue;
        const angle = Math.atan2(z, x);
        const c = Math.cos(angle);
        const s = Math.sin(angle);
        const pillow = Math.pow(Math.sin(Math.PI * Math.min(1, Math.max(0, y / h))), 0.55);
        const squeezed = 0.45 + 1.1 * fbm(c * 1.7, s * 1.7, baseY * 3.1 + 5); // how much was pressed out here
        const ridge = fbm(c * 3, s * 3, (baseY + y) * 75) - 0.5; // long in the turn, short up the side
        const out = r * (CREAM_BULGE * squeezed + CREAM_RIDGE * ridge * 2) * pillow;
        const scale = (radius + out) / radius;
        position.setXYZ(i, x * scale, y, z * scale);
    }
}

/** The frosting edge: a quarter circle, so it curves down to the side. Uneven at the bottom like the cake, true at the top. */
function rimGeometry(r, topH, round, baseY) {
    const points = [];
    points.push(new THREE.Vector2(r, 0));
    for (let i = 10; i >= 0; i--) {
        const a = (i / 10) * (Math.PI / 2);
        points.push(new THREE.Vector2(r - round + Math.sin(a) * round, topH - round + Math.cos(a) * round));
    }
    const geometry = new THREE.LatheGeometry(points, SEGMENTS);
    wobble(geometry, r, WOBBLE.side, baseY, (y) => 1 - smoothstep(0, topH - round, y));
    shadeEdges(geometry, topH, 0.03, EDGE_SHADE * 0.4, { top: false });

    return geometry;
}

/** The top of the cake: a disc with gentle hills and the spiral marks of a spatula, flat where it meets the edge. */
function topGeometry(r, cakeRadius) {
    const geometry = new THREE.RingGeometry(0, r, SEGMENTS, 48);
    geometry.rotateX(-Math.PI / 2);
    const position = geometry.attributes.position;
    for (let i = 0; i < position.count; i++) position.setY(i, topHeight(position.getX(i), position.getZ(i), r, cakeRadius));
    geometry.computeVertexNormals();

    return geometry;
}

/** How high the top's surface is at (x, z): gentle hills and spatula strokes, flat where it meets the edge. */
function topHeight(x, z, r, cakeRadius) {
    const amount = cakeRadius * WOBBLE.top;
    const d = Math.hypot(x, z) / r;
    const angle = Math.atan2(z, x);
    const fade = 1 - smoothstep(0.82, 1, d); // meets the rim exactly
    const hills = (fbm(x * 0.9, z * 0.9, 12.5) - 0.5) * 2 * amount;
    // Faint palette-knife strokes: a loose spiral, broken up by noise so it never looks like rings.
    const strokes = Math.sin(d * 14 - angle * 1.5 + fbm(x * 2, z * 2, 3.1) * 6) * amount * 0.22 * smoothstep(0.1, 0.4, d);

    return (hills + strokes) * fade;
}

/**
 * The message piped on the top, inside the ring of rosettes: script lettering in the icing color on a thin sheet
 * that follows the top's hills, facing the camera's starting side. A blurred copy of the letters bumps them up,
 * and a soft shadow under them makes even white icing stand out on cream.
 */
function makeWriting(text, color, radius, topY, anisotropy) {
    const width = radius * WRITING.width;
    const height = radius * WRITING.height;
    const { picture, relief } = writingCanvases(text, color, width / height);

    const map = new THREE.CanvasTexture(picture);
    map.colorSpace = THREE.SRGBColorSpace;
    map.anisotropy = anisotropy;
    const bumpMap = new THREE.CanvasTexture(relief);

    // Read from where the camera starts (setFromSphericalCoords' theta of PI / 5): the letters' foot towards it.
    const geometry = new THREE.PlaneGeometry(width, height, 48, 34);
    geometry.rotateX(-Math.PI / 2);
    geometry.rotateY(Math.PI / 5);
    const position = geometry.attributes.position;
    const topR = radius - TOP_ROUND;
    for (let i = 0; i < position.count; i++) {
        position.setY(i, topHeight(position.getX(i), position.getZ(i), topR, radius) + radius * 0.006); // above a photo cake's print
    }
    geometry.computeVertexNormals();

    const mesh = new THREE.Mesh(geometry, new THREE.MeshStandardMaterial({
        map, bumpMap, bumpScale: WRITING.relief, roughness: 1, transparent: true, alphaTest: 0.02, depthWrite: false,
        polygonOffset: true, polygonOffsetFactor: -4, emissive: 0xffffff, emissiveMap: map, emissiveIntensity: GLOW.cream,
    }));
    mesh.position.y = topY;
    mesh.receiveShadow = true;
    mesh.renderOrder = 1;

    return mesh;
}

/** The writing's two canvases: the colored lettering with its shadow, and a white-on-black height map of it. */
function writingCanvases(text, color, aspect) {
    const W = 1024;
    const H = Math.round(W / aspect);
    const font = (size) => `700 ${size}px ${WRITING.font}`;
    const measure = document.createElement('canvas').getContext('2d');

    // The biggest letters at which the words wrap into lines that fit; a very long message is cut short with "...".
    const wrap = (size) => {
        measure.font = font(size);
        const lines = [];
        text.split(/\s+/).forEach((word) => {
            const last = lines[lines.length - 1];
            if (last !== undefined && measure.measureText(`${last} ${word}`).width <= W * 0.92) lines[lines.length - 1] = `${last} ${word}`;
            else lines.push(word);
        });
        return lines;
    };
    let size = WRITING.maxSize;
    let lines = wrap(size);
    while (size > 56 && (lines.length * size * 1.08 > H * 0.92 || lines.some((line) => measure.measureText(line).width > W * 0.92))) {
        size -= 6;
        lines = wrap(size);
    }
    const fits = Math.max(1, Math.floor((H * 0.92) / (size * 1.08)));
    if (lines.length > fits) {
        lines = lines.slice(0, fits);
        let last = lines[fits - 1];
        while (last.length > 1 && measure.measureText(`${last}...`).width > W * 0.92) last = last.slice(0, -1);
        lines[fits - 1] = `${last.trimEnd()}...`;
    }
    lines = lines.map((line) => {
        let cut = line;
        while (cut.length > 1 && measure.measureText(cut).width > W * 0.96) cut = cut.slice(0, -1);
        return cut;
    });

    // Stroking round the letters too makes the thin script strokes thicker, like a full line of piped icing.
    const draw = (ctx, stroke = 0) => {
        ctx.font = font(size);
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.lineJoin = 'round';
        ctx.lineCap = 'round';
        ctx.lineWidth = stroke;
        ctx.strokeStyle = ctx.fillStyle;
        const first = H / 2 - ((lines.length - 1) * size * 1.08) / 2;
        lines.forEach((line, i) => {
            if (stroke > 0) ctx.strokeText(line, W / 2, first + i * size * 1.08);
            ctx.fillText(line, W / 2, first + i * size * 1.08);
        });
    };
    const thick = size * WRITING.thick;
    const canvas = () => {
        const element = document.createElement('canvas');
        element.width = W;
        element.height = H;
        return element;
    };

    const picture = canvas();
    const ctx = picture.getContext('2d');
    // A small soft contact shadow, as a line of icing casts on the cream right under it.
    ctx.shadowColor = 'rgba(45, 28, 12, 0.3)';
    ctx.shadowBlur = size * 0.035;
    ctx.shadowOffsetY = size * 0.02;
    ctx.fillStyle = color;
    draw(ctx, thick);
    ctx.shadowColor = 'transparent';
    // No painted light or shade on the letters, so the icing keeps its true color; the height map gives the 3D look.

    // The height map: a well-blurred copy, so each stroke bulges round like piped icing rather than a flat cut-out.
    const relief = canvas();
    const rctx = relief.getContext('2d');
    rctx.fillStyle = '#000';
    rctx.fillRect(0, 0, W, H);
    rctx.filter = `blur(${Math.max(3, size * 0.045)}px)`;
    rctx.fillStyle = '#fff';
    draw(rctx, thick);

    return { picture, relief };
}

/**
 * A photo cake's picture, printed over the whole top like an edible sheet: a disc that follows the top's hills and
 * bends down over the rounded edge, the picture cropped to a circle from its middle, its top towards the back as the
 * camera first sees it (like the writing).
 */
function makePhotoTop(texture, radius, topY, anisotropy) {
    const topR = radius - TOP_ROUND;
    const R = radius * PHOTO_TOP;
    // Rings packed towards the edge, so the bend over the rounded rim is smooth; the picture is spread by position.
    const geometry = new THREE.RingGeometry(0, R, SEGMENTS, 64);
    const position = geometry.attributes.position;
    const uv = geometry.attributes.uv;
    for (let i = 0; i < position.count; i++) {
        const [x, y] = [position.getX(i), position.getY(i)];
        const d = Math.hypot(x, y);
        const k = d > 0 ? (R * (1 - (1 - d / R) ** 2)) / d : 0;
        position.setXY(i, x * k, y * k);
        uv.setXY(i, (x * k / R + 1) / 2, (y * k / R + 1) / 2);
    }
    geometry.rotateX(-Math.PI / 2);
    geometry.rotateY(Math.PI / 5);
    const lift = radius * 0.003;
    for (let i = 0; i < position.count; i++) {
        const [x, z] = [position.getX(i), position.getZ(i)];
        const d = Math.hypot(x, z);
        if (d <= topR) {
            position.setY(i, topHeight(x, z, topR, radius) + lift);
        } else {
            // Over the rim: its quarter circle (rimGeometry), a hair outside it.
            const out = Math.min(d - topR, TOP_ROUND);
            const a = Math.asin(out / TOP_ROUND);
            const grow = (TOP_ROUND + lift) / TOP_ROUND;
            const reach = topR + Math.sin(a) * TOP_ROUND * grow;
            position.setX(i, (x / d) * reach);
            position.setZ(i, (z / d) * reach);
            position.setY(i, -TOP_ROUND + Math.cos(a) * TOP_ROUND * grow);
        }
    }
    geometry.computeVertexNormals();

    // Like object-fit: cover, so a wide or tall picture isn't squashed into the circle.
    const aspect = (texture.image?.width || 1) / (texture.image?.height || 1);
    texture.repeat.set(Math.min(1, 1 / aspect), Math.min(1, aspect));
    texture.offset.set((1 - texture.repeat.x) / 2, (1 - texture.repeat.y) / 2);
    texture.anisotropy = anisotropy;

    const mesh = new THREE.Mesh(geometry, new THREE.MeshStandardMaterial({
        map: texture, roughness: 0.8, polygonOffset: true, polygonOffsetFactor: -2, // under the writing
        emissive: 0xffffff, emissiveMap: texture, emissiveIntensity: GLOW.cream,
    }));
    mesh.position.y = topY;
    mesh.receiveShadow = true;

    return mesh;
}

/** Frees the writing's sheet, material and both its pictures. */
function disposeWriting(mesh) {
    mesh.geometry.dispose();
    mesh.material.map?.dispose();
    mesh.material.bumpMap?.dispose();
    mesh.material.dispose();
}

/** Piped rosettes around the top edge: star-tip ridges that twist up to a soft peak, each a little different. */
function makeRosettes(radius, topY, color) {
    const size = 0.2 * (radius / 2);
    const geometry = shared(`rosette:${size}`, () => rosetteGeometry(size));
    const count = Math.round(5 * radius); // 10 on a 2 kg cake
    const material = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 1, emissive: color, emissiveIntensity: GLOW.cream });
    const mesh = new THREE.InstancedMesh(geometry, material, count);
    const tone = new THREE.Color(color);
    const shade = new THREE.Color();
    mesh.castShadow = true;
    mesh.receiveShadow = true;

    const matrix = new THREE.Matrix4();
    const quaternion = new THREE.Quaternion();
    for (let i = 0; i < count; i++) {
        const jitter = hash(i, 3, 9) - 0.5;
        const angle = ((i + jitter * 0.25) / count) * Math.PI * 2;
        const scale = 0.9 + hash(i, 7, 1) * 0.2;
        quaternion.setFromAxisAngle(new THREE.Vector3(0, 1, 0), hash(i, 5, 2) * Math.PI * 2);
        matrix.compose(
            new THREE.Vector3(Math.cos(angle) * radius * 0.78, topY - size * 0.1, Math.sin(angle) * radius * 0.78),
            quaternion,
            new THREE.Vector3(scale, scale * (0.92 + hash(i, 1, 4) * 0.16), scale),
        );
        mesh.setMatrixAt(i, matrix);
        mesh.setColorAt(i, shade.copy(tone).multiplyScalar(0.95 + hash(i, 2, 8) * 0.07)); // piped by hand: not all alike
    }

    return mesh;
}

/** Loose crumbs on the plate, just outside the cake's foot: small rough lumps, each turned and sized differently. */
function makeCrumbs(radius, color) {
    const count = Math.round(CRUMBS * radius * 7);
    const material = new THREE.MeshStandardMaterial({ color, roughness: 1, emissive: color, emissiveIntensity: GLOW.sponge, flatShading: true });
    const mesh = new THREE.InstancedMesh(shared('crumb', () => new THREE.DodecahedronGeometry(1, 0)), material, count);
    mesh.castShadow = true;
    mesh.receiveShadow = true;

    const matrix = new THREE.Matrix4();
    const quaternion = new THREE.Quaternion();
    const euler = new THREE.Euler();
    for (let i = 0; i < count; i++) {
        // Most land close to the cake, a few roll further out.
        const angle = hash(i, 11, 4) * Math.PI * 2;
        const out = radius * (1.03 + Math.pow(hash(i, 6, 13), 2) * 0.12);
        const size = radius * (0.006 + Math.pow(hash(i, 9, 2), 3) * 0.014);
        quaternion.setFromEuler(euler.set(hash(i, 1, 1) * 6.3, hash(i, 2, 2) * 6.3, hash(i, 3, 3) * 6.3));
        matrix.compose(
            new THREE.Vector3(Math.cos(angle) * out, size * 0.5, Math.sin(angle) * out),
            quaternion,
            new THREE.Vector3(size, size * (0.6 + hash(i, 4, 4) * 0.4), size * (0.7 + hash(i, 5, 5) * 0.5)),
        );
        mesh.setMatrixAt(i, matrix);
    }

    return mesh;
}

function rosetteGeometry(size) {
    const radial = 96;
    const rings = 36;
    const ridges = 8;
    const positions = [];
    const uvs = [];
    const indices = [];

    for (let j = 0; j <= rings; j++) {
        const v = j / rings;
        // Wide and rounded at the bottom, tapering to a peak that leans over a little.
        const profile = size * (1 - Math.pow(v, 1.7)) * (0.82 + 0.18 * Math.sin(Math.min(v / 0.3, 1) * (Math.PI / 2)));
        const lean = size * 0.22 * Math.pow(v, 3);
        for (let i = 0; i <= radial; i++) {
            const u = i / radial;
            const angle = u * Math.PI * 2;
            const ridge = 1 + 0.2 * Math.cos(ridges * angle + v * 3.2) * (1 - v * 0.5);
            const r = profile * ridge;
            positions.push(Math.cos(angle) * r + lean, v * size * 1.35, Math.sin(angle) * r);
            uvs.push(u, v);
        }
    }
    for (let j = 0; j < rings; j++) {
        for (let i = 0; i < radial; i++) {
            const a = j * (radial + 1) + i;
            const b = a + radial + 1;
            indices.push(a, b, a + 1, b, b + 1, a + 1);
        }
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();
    smoothSeam(geometry);

    return geometry;
}

/** Pushes every point in or out a little (smooth noise around and up the cake), then fixes the normals. */
function wobble(geometry, radius, share, baseY, weight = () => 1) {
    const position = geometry.attributes.position;
    for (let i = 0; i < position.count; i++) {
        const x = position.getX(i);
        const y = position.getY(i);
        const z = position.getZ(i);
        const r = Math.hypot(x, z);
        if (r < 1e-6) continue;
        const angle = Math.atan2(z, x);
        // Noise sampled on a circle, so it closes up where the shape wraps around.
        const big = fbm(Math.cos(angle) * 2.2, Math.sin(angle) * 2.2, (baseY + y) * 2.5) - 0.5;
        const fine = fbm(Math.cos(angle) * 14, Math.sin(angle) * 14, (baseY + y) * 18) - 0.5;
        const scale = (r + (big * 2 + fine * 0.6) * share * radius * weight(y)) / r;
        position.setXYZ(i, x * scale, y, z * scale);
    }
    geometry.computeVertexNormals();
    smoothSeam(geometry);
}

/** Vertex colors that darken the side near its top and bottom edges: the shade where one layer presses on the next. */
function shadeEdges(geometry, height, falloff, strength, { top = true, bottom = true } = {}) {
    const position = geometry.attributes.position;
    const colors = new Float32Array(position.count * 3);
    for (let i = 0; i < position.count; i++) {
        const y = position.getY(i);
        const distance = Math.min(bottom ? y : Infinity, top ? height - y : Infinity);
        const shade = 1 - strength * (1 - smoothstep(0, falloff, distance));
        colors.set([shade, shade, shade], i * 3);
    }
    geometry.setAttribute('color', new THREE.BufferAttribute(colors, 3));
}

/** Points that sit in the same place (where a shape wraps around) share one normal, so no line shows there. */
function smoothSeam(geometry) {
    const position = geometry.attributes.position;
    const normal = geometry.attributes.normal;
    const groups = new Map();
    for (let i = 0; i < position.count; i++) {
        const key = `${position.getX(i).toFixed(4)},${position.getY(i).toFixed(4)},${position.getZ(i).toFixed(4)}`;
        if (!groups.has(key)) groups.set(key, []);
        groups.get(key).push(i);
    }
    const sum = new THREE.Vector3();
    groups.forEach((indices) => {
        if (indices.length < 2) return;
        sum.set(0, 0, 0);
        indices.forEach((i) => sum.add(new THREE.Vector3().fromBufferAttribute(normal, i)));
        sum.normalize();
        indices.forEach((i) => normal.setXYZ(i, sum.x, sum.y, sum.z));
    });
}

/* ---------- Materials ---------- */

/**
 * The side of a layer. A strip is wrapped once around; a tileable picture repeats a whole number of times
 * around (so it never meets itself at a seam), as big as the grain size says. Sponge and cream are both matte
 * (no shine) and let a little light through (GLOW), so their shadows stay soft like real food.
 */
function sideMaterial(kind, surface, picture, height, circumference, anisotropy, offset = 0) {
    const base = picture ?? patternTexture(kind, surface?.color || FALLBACK_COLOR[kind]);
    const image = base.image;
    const strip = picture && image && image.width / image.height > STRIP_RATIO;
    const tile = TILE_WORLD * (Number(surface?.scale) || 1);
    const [repeatX, repeatY] = strip ? [1, 1] : [Math.max(1, Math.round(circumference / tile)), height / tile];
    const map = sharedMap(base, `${repeatX}:${repeatY}:${offset}:${anisotropy}`, (map) => {
        map.wrapS = map.wrapT = THREE.RepeatWrapping;
        map.anisotropy = anisotropy;
        map.repeat.set(repeatX, repeatY);
        map.offset.x = offset;
    });

    if (kind === 'sponge') {
        return new THREE.MeshStandardMaterial({
            map, bumpMap: map, bumpScale: BUMP.sponge, roughness: 1, vertexColors: true,
            emissive: 0xffffff, emissiveMap: map, emissiveIntensity: GLOW.sponge,
        });
    }

    return new THREE.MeshStandardMaterial({
        map, bumpMap: map, bumpScale: BUMP.cream, roughness: 1, vertexColors: true, side: THREE.DoubleSide,
        emissive: 0xffffff, emissiveMap: map, emissiveIntensity: GLOW.cream,
    });
}

/** The top of the cake: the cream's top picture once, else its side picture repeated across the disc. */
function topMaterial(cream, loaded, radius, anisotropy) {
    const top = loaded.get(cream?.top);
    const base = top ?? loaded.get(cream?.side) ?? patternTexture('cream', cream?.color || FALLBACK_COLOR.cream);
    const tile = TILE_WORLD * (Number(cream?.scale) || 1);
    const map = sharedMap(base, top ? `top:${anisotropy}` : `top:${(2 * radius) / tile}:${anisotropy}`, (map) => {
        map.anisotropy = anisotropy;
        if (top) {
            map.wrapS = map.wrapT = THREE.ClampToEdgeWrapping;
        } else {
            map.wrapS = map.wrapT = THREE.RepeatWrapping;
            map.repeat.set((2 * radius) / tile, (2 * radius) / tile);
        }
    });

    return new THREE.MeshStandardMaterial({
        map, bumpMap: map, bumpScale: BUMP.cream, roughness: 1, emissive: 0xffffff, emissiveMap: map, emissiveIntensity: GLOW.cream,
    });
}

/** Tells a topping's colors from the top's: more common in the cut-outs than on the top. Returns (r, g, b) => boolean. */
function toppingColors({ data, width, height }, fit, cutouts) {
    const bin = (r, g, b) => ((r >> 4) << 8) | ((g >> 4) << 4) | (b >> 4);

    // How common each color is in the cut-outs.
    const cutoutShare = new Float32Array(4096);
    let cutoutTotal = 0;
    cutouts.forEach((texture) => {
        const { data: pixels } = pixelsOf(texture.image, 2048);
        for (let i = 0; i < pixels.length; i += 4) {
            if (pixels[i + 3] < 128) continue;
            cutoutShare[bin(pixels[i], pixels[i + 1], pixels[i + 2])]++;
            cutoutTotal++;
        }
    });
    if (!cutoutTotal) return () => false;

    // How common each color is on the top.
    const cx = fit.x * width;
    const r = fit.r * width;
    const centerY = (fit.top - fit.top_curve) * height;
    const b = fit.top_curve * height;
    const topShare = new Float32Array(4096);
    let topTotal = 0;
    for (let y = Math.max(0, Math.floor(centerY - b)); y <= Math.min(height - 1, centerY + b); y++) {
        for (let x = Math.max(0, Math.floor(cx - r)); x <= Math.min(width - 1, cx + r); x++) {
            if (((x - cx) / r) ** 2 + ((y - centerY) / b) ** 2 > 1) continue;
            const i = (y * width + x) * 4;
            topShare[bin(data[i], data[i + 1], data[i + 2])]++;
            topTotal++;
        }
    }

    return (red, green, blue) => {
        const k = bin(red, green, blue);
        return cutoutShare[k] / cutoutTotal > 0.001 && topShare[k] / topTotal <= cutoutShare[k] / cutoutTotal;
    };
}

/**
 * A design photo with the toppings taken off its top: inside the top's ellipse, pixels of a color the topping
 * cut-outs are made of (and that is no more common on the top than in the cut-outs, so the top's own colors stay)
 * are filled from the nearest kept pixel along their row.
 */
function cleanTopTexture(photo, fit, isTopping) {
    const pixels = pixelsOf(photo.image, 4096);
    const { width, height, data } = pixels;
    const cx = fit.x * width;
    const r = fit.r * width;
    const centerY = (fit.top - fit.top_curve) * height;
    const b = fit.top_curve * height;
    const inside = (x, y) => ((x - cx) / r) ** 2 + ((y - centerY) / b) ** 2 <= 1;
    const topping = (i) => isTopping(data[i], data[i + 1], data[i + 2]);

    for (let y = Math.max(0, Math.floor(centerY - b)); y <= Math.min(height - 1, centerY + b); y++) {
        const row = [];
        for (let x = Math.max(0, Math.floor(cx - r)); x <= Math.min(width - 1, cx + r); x++) {
            if (inside(x, y)) row.push({ x, gone: topping((y * width + x) * 4) });
        }
        const kept = row.filter((p) => !p.gone);
        if (!kept.length) continue;
        row.filter((p) => p.gone).forEach((p) => {
            const nearest = kept.reduce((best, q) => (Math.abs(q.x - p.x) < Math.abs(best.x - p.x) ? q : best));
            const from = (y * width + nearest.x) * 4;
            const to = (y * width + p.x) * 4;
            data[to] = data[from];
            data[to + 1] = data[from + 1];
            data[to + 2] = data[from + 2];
        });
    }

    const texture = new THREE.CanvasTexture(canvasOf(pixels));
    texture.colorSpace = THREE.SRGBColorSpace;
    return texture;
}

/**
 * A design photo shown as it is (no tone mapping, no relighting), darkened by `shade` where the surface turns away.
 * bareMap: the top without its toppings, for a raised top (designBody()'s raised): shown where they hide it in the photo;
 * toppingMap: the toppings' own pictures (photoTop()'s atlas()).
 */
function photoMaterial(map, shade, topMap, bareMap = null, view = null, toppingMap = null) {
    return new THREE.ShaderMaterial({
        defines: bareMap ? { RAISED: '' } : {},
        uniforms: { map: { value: map }, shade: { value: shade }, topMap: { value: topMap }, bareMap: { value: bareMap }, toppingMap: { value: toppingMap },
            lens: { value: view ? new THREE.Vector4(FAR, view.lens.widest, view.lens.middle, view.lens.half) : null },
            lookDown: { value: view ? new THREE.Vector2(view.sin, view.cos) : null }, photoAt: { value: view ? new THREE.Vector4(view.x, view.y, view.u, view.v) : null } },
        vertexShader: `
            attribute vec2 uv1;
            attribute float onTop;
            varying vec2 vTopUv;
            varying float vOnTop;
            varying vec2 vUv;
            varying vec3 vNormal;
            varying vec3 vView;
            #ifdef RAISED
                attribute vec3 spot;
                attribute vec3 middle;
                attribute vec2 bare;
                attribute vec3 tile;
                flat varying vec3 vTile;
                varying vec3 vSpot;
                flat varying vec3 vMiddle;
                varying vec2 vBare;
            #endif
            void main() {
                vUv = uv;
                vTopUv = uv1;
                vOnTop = onTop;
                #ifdef RAISED
                    vSpot = spot;
                    vMiddle = middle;
                    vBare = bare;
                    vTile = tile;
                #endif
                vec4 position = modelViewMatrix * vec4(position, 1.0);
                vNormal = normalize(normalMatrix * normal);
                vView = normalize(-position.xyz);
                gl_Position = projectionMatrix * position;
            }`,
        fragmentShader: `
            uniform sampler2D map;
            uniform sampler2D topMap;
            uniform float shade;
            varying vec2 vTopUv;
            varying float vOnTop;
            varying vec2 vUv;
            varying vec3 vNormal;
            varying vec3 vView;
            #ifdef RAISED
                uniform sampler2D bareMap;
                uniform sampler2D toppingMap;
                flat varying vec3 vTile;
                uniform vec4 lens; // photoLens() in photo-camera.js
                uniform vec2 lookDown;
                uniform vec4 photoAt;
                varying vec3 vSpot;
                flat varying vec3 vMiddle;
                varying vec2 vBare;
            #endif
            void main() {
                float facing = pow(max(dot(normalize(vNormal), normalize(vView)), 0.0), 0.5);
                #ifdef RAISED
                    // Where the photo shows this point.
                    vec2 at = vSpot.xy * min(1.0, 0.985 / max(0.001, length(vSpot.xy)));
                    float near = 1.0 / (1.0 - (at.y * lookDown.y + vSpot.z * lookDown.x) / lens.x);
                    vec2 seen = vec2(at.x * near / lens.y, lookDown.x * (at.y * near - lens.z) / lens.w - vSpot.z * lookDown.y * near / lens.y);
                    vec3 top = texture2D(topMap, vec2(photoAt.x + seen.x * photoAt.z, 1.0 - photoAt.y - seen.y * photoAt.w)).rgb;
                    // Once the cake has turned, what the photo couldn't show is seen too.
                    float turned = smoothstep(0.02, 0.16, 1.0 - normalize(cameraPosition.xz).y);
                    if (vMiddle.z > 0.5) {
                        // A topping wears its own picture, fixed to it, on its front, back and both sides, each the
                        // mirror image of the next, so they join without a seam and it is whole from everywhere.
                        vec2 out2 = vSpot.xy - vMiddle.xy;
                        vec2 face = abs(out2.x) > abs(out2.y) ? vec2(out2.x > 0.0 ? out2.y : -out2.y, abs(out2.x)) : vec2(out2.y > 0.0 ? out2.x : -out2.x, abs(out2.y));
                        vec3 off = vec3(face, max(0.0, vSpot.z));
                        vec2 across = vec2(off.x, off.y * lookDown.x - off.z * lookDown.y);
                        float share = min(1.0, length(across) / max(0.001, length(off)));
                        float past = max(0.0, asin(share) - 0.785398); // readAt() in photo-top.js
                        float read = share <= 0.707107 ? share : 0.707107 + 0.707107 * past - 0.49 * past * past;
                        across *= read / max(0.001, share) * vTile.z;
                        top = mix(top, texture2D(toppingMap, vec2(vTile.x + across.x, 1.0 - vTile.y - across.y)).rgb, turned);
                    } else {
                        top = mix(top, texture2D(bareMap, vec2(0.5 + vSpot.x * 0.5, 0.5 - vSpot.y * 0.5)).rgb, mix(vBare.x, vBare.y, turned));
                    }
                #else
                    vec3 top = texture2D(topMap, vTopUv).rgb;
                #endif
                vec3 color = mix(texture2D(map, vUv).rgb, top, vOnTop);
                gl_FragColor = vec4(color * (1.0 - shade * (1.0 - vOnTop) * (1.0 - facing)), 1.0);
                #include <colorspace_fragment>
            }`,
        toneMapped: false,
    });
}

const pictures = new Map();
function loadTexture(url) {
    if (!pictures.has(url)) {
        pictures.set(url, new THREE.TextureLoader().loadAsync(url)
            .then((texture) => {
                texture.colorSpace = THREE.SRGBColorSpace;
                return texture;
            })
            .catch(() => null)); // a missing picture falls back to the color pattern
    }

    return pictures.get(url);
}

/** The average color of a picture (for the rosettes, so they match the cream), else the fallback color. */
const averages = new Map();
function averageColor(texture, fallback) {
    const image = texture?.image;
    if (!image) return fallback;
    // Worked out once per picture: shrinking a large picture and reading it back is slow.
    if (averages.has(texture.uuid)) return averages.get(texture.uuid);
    averages.set(texture.uuid, readAverage(image, fallback));

    return averages.get(texture.uuid);
}
function readAverage(image, fallback) {
    try {
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 1;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(image, 0, 0, 1, 1);
        const [r, g, b] = ctx.getImageData(0, 0, 1, 1).data;
        return `rgb(${r}, ${g}, ${b})`;
    } catch (e) {
        return fallback;
    }
}

/** A tileable crumb (sponge) or soft cream pattern in the flavor's color, drawn once per color. */
const patterns = new Map();
function patternTexture(kind, color) {
    const key = `${kind}:${color}`;
    if (patterns.has(key)) return patterns.get(key);

    const size = 512;
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = size;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = color;
    ctx.fillRect(0, 0, size, size);

    let seed = [...key].reduce((h, ch) => (h * 31 + ch.charCodeAt(0)) >>> 0, 7);
    const random = () => {
        seed = (seed + 0x6d2b79f5) >>> 0;
        let t = seed;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
    // Draws a shape at (x, y) and again across each edge it touches, so the pattern tiles.
    const wrapped = (x, y, reach, draw) => {
        for (const dx of [-size, 0, size]) {
            for (const dy of [-size, 0, size]) {
                if (x + dx > -reach && x + dx < size + reach && y + dy > -reach && y + dy < size + reach) draw(x + dx, y + dy);
            }
        }
    };

    if (kind === 'sponge') {
        // Many small, irregular air holes with darker insides and lighter crumbs between them.
        for (let i = 0; i < 6000; i++) {
            const x = random() * size;
            const y = random() * size;
            const r = 0.5 + Math.pow(random(), 3) * 4;
            const hole = random() < 0.6;
            ctx.fillStyle = hole ? `rgba(60, 35, 12, ${0.12 + random() * 0.25})` : `rgba(255, 248, 235, ${0.06 + random() * 0.14})`;
            wrapped(x, y, r, (px, py) => {
                ctx.beginPath();
                ctx.ellipse(px, py, r, r * (0.5 + random() * 0.5), random() * Math.PI, 0, Math.PI * 2);
                ctx.fill();
            });
        }
    } else {
        // Soft, wide streaks, like cream smoothed with a palette knife, then finer drag lines along them.
        for (let i = 0; i < 160; i++) {
            const x = random() * size;
            const y = random() * size;
            const w = 40 + random() * 120;
            const h = 1.5 + random() * 5;
            ctx.fillStyle = random() < 0.5 ? `rgba(255, 255, 255, ${0.04 + random() * 0.08})` : `rgba(120, 80, 40, ${0.02 + random() * 0.04})`;
            wrapped(x, y, w, (px, py) => {
                ctx.beginPath();
                ctx.ellipse(px, py, w, h, (random() - 0.5) * 0.2, 0, Math.PI * 2);
                ctx.fill();
            });
        }
        for (let i = 0; i < 260; i++) {
            const x = random() * size;
            const y = random() * size;
            const w = 20 + random() * 70;
            ctx.fillStyle = random() < 0.5 ? `rgba(255, 255, 255, ${0.05 + random() * 0.07})` : `rgba(110, 70, 35, ${0.03 + random() * 0.05})`;
            wrapped(x, y, w, (px, py) => {
                ctx.beginPath();
                ctx.ellipse(px, py, w, 0.5 + random() * 0.8, (random() - 0.5) * 0.08, 0, Math.PI * 2);
                ctx.fill();
            });
        }
        // Tiny air bubbles whipped into the cream: a shaded pit with a light lower edge.
        for (let i = 0; i < 420; i++) {
            const x = random() * size;
            const y = random() * size;
            const r = 0.6 + Math.pow(random(), 2.5) * 2.4;
            wrapped(x, y, r + 1, (px, py) => {
                ctx.fillStyle = `rgba(255, 255, 255, ${0.12 + random() * 0.12})`;
                ctx.beginPath();
                ctx.arc(px, py + r * 0.35, r, 0, Math.PI * 2);
                ctx.fill();
                ctx.fillStyle = `rgba(90, 60, 30, ${0.1 + random() * 0.14})`;
                ctx.beginPath();
                ctx.arc(px, py, r * 0.8, 0, Math.PI * 2);
                ctx.fill();
            });
        }
    }

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    patterns.set(key, texture);

    return texture;
}

let shadowMap = null;
function shadowTexture() {
    if (shadowMap) return shadowMap;
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 128;
    const ctx = canvas.getContext('2d');
    const gradient = ctx.createRadialGradient(64, 64, 30, 64, 64, 64);
    gradient.addColorStop(0, 'rgba(70, 50, 30, 0.4)');
    gradient.addColorStop(1, 'rgba(70, 50, 30, 0)');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 128, 128);
    shadowMap = new THREE.CanvasTexture(canvas);

    return shadowMap;
}

/** A dark band fading out just past the cake's foot (the cake covers the middle): 1 / 1.2 of the way out is its edge. */
let occlusionMap = null;
function occlusionTexture() {
    if (occlusionMap) return occlusionMap;
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 256;
    const ctx = canvas.getContext('2d');
    const gradient = ctx.createRadialGradient(128, 128, 0, 128, 128, 128);
    gradient.addColorStop(0, `rgba(55, 38, 20, ${CONTACT_SHADE})`);
    gradient.addColorStop(0.82, `rgba(55, 38, 20, ${CONTACT_SHADE})`);
    gradient.addColorStop(0.88, `rgba(55, 38, 20, ${CONTACT_SHADE * 0.35})`);
    gradient.addColorStop(1, 'rgba(55, 38, 20, 0)');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 256, 256);
    occlusionMap = new THREE.CanvasTexture(canvas);
    occlusionMap.colorSpace = THREE.SRGBColorSpace;

    return occlusionMap;
}

/*
 * Kept between picks: a layer's shape depends only on the cake's size and where the layer sits, not on its flavor,
 * and a picture set up for a layer (its repeat and offset) is the same whenever that flavor is in that place. So a
 * new pick only swaps materials: nothing is rebuilt with noise or sent to the graphics card again.
 */
const shapes = new Map();
function shared(key, make) {
    if (!shapes.has(key)) {
        const geometry = make();
        geometry.userData.shared = true;
        shapes.set(key, geometry);
    }

    return shapes.get(key);
}

const spongeShape = (radius, y) => shared(`sponge:${radius}:${y.toFixed(4)}`, () => spongeGeometry(radius, SPONGE_H, y));
const creamShape = (radius, y) => shared(`cream:${radius}:${y.toFixed(4)}`, () => creamGeometry(radius, CREAM_H, y));
const rimShape = (radius, y) => shared(`rim:${radius}:${y.toFixed(4)}`, () => rimGeometry(radius, TOP_H, TOP_ROUND, y));

/**
 * Builds, while the browser is idle and one shape at a time, every layer's shape a cake of this size can have (up
 * to WARM_LAYERS), so a layer count not seen yet shows at once too. Returns a function that stops it.
 */
const WARM_LAYERS = 8;
function warmShapes(radius) {
    const jobs = [];
    for (let i = 0; i < WARM_LAYERS; i++) {
        const y = i * (SPONGE_H + CREAM_H);
        jobs.push(() => spongeShape(radius, y), () => creamShape(radius, y + SPONGE_H), () => rimShape(radius, y + SPONGE_H + CREAM_H));
    }
    const idle = window.requestIdleCallback ?? ((fn) => setTimeout(() => fn({ timeRemaining: () => 8 }), 60));
    const cancel = window.cancelIdleCallback ?? clearTimeout;
    let handle = null;
    const next = (deadline) => {
        while (jobs.length && deadline.timeRemaining() > 4) jobs.shift()();
        handle = jobs.length ? idle(next) : null;
    };
    handle = idle(next);

    return () => { if (handle !== null) cancel(handle); };
}

const maps = new Map();
function sharedMap(base, key, setUp) {
    const id = `${base.uuid}:${key}`;
    if (!maps.has(id)) {
        const map = base.clone();
        setUp(map);
        map.needsUpdate = true;
        map.userData.shared = true;
        maps.set(id, map);
    }

    return maps.get(id);
}

/** Frees what one cake used; the shared shapes, pictures and patterns stay for the next pick. */
function disposeGroup(group) {
    const own = (texture) => texture && !texture.userData?.shared && texture !== shadowMap && texture !== occlusionMap;
    group.traverse((object) => {
        if (!object.geometry?.userData.shared) object.geometry?.dispose();
        const materials = Array.isArray(object.material) ? object.material : [object.material];
        materials.filter(Boolean).forEach((material) => {
            if (own(material.map)) material.map.dispose();
            ['map', 'topMap', 'bareMap', 'toppingMap'].map((name) => material.uniforms?.[name]?.value).filter(own).forEach((texture) => texture.dispose());
            material.dispose();
        });
    });
}

/* ---------- Noise ---------- */

function hash(x, y, z) {
    let h = (Math.imul(x, 374761393) + Math.imul(y, 668265263) + Math.imul(z, 1440662683)) | 0;
    h = Math.imul(h ^ (h >>> 13), 1274126177);
    return ((h ^ (h >>> 16)) >>> 0) / 4294967295;
}

function smoothstep(a, b, x) {
    const t = Math.min(1, Math.max(0, (x - a) / (b - a)));
    return t * t * (3 - 2 * t);
}

/** Smooth value noise in 3D, from 0 to 1. */
function noise(x, y, z) {
    const xi = Math.floor(x);
    const yi = Math.floor(y);
    const zi = Math.floor(z);
    const [fx, fy, fz] = [x - xi, y - yi, z - zi].map((f) => f * f * (3 - 2 * f));
    const lerp = (a, b, t) => a + (b - a) * t;
    const corner = (dx, dy, dz) => hash(xi + dx, yi + dy, zi + dz);

    return lerp(
        lerp(lerp(corner(0, 0, 0), corner(1, 0, 0), fx), lerp(corner(0, 1, 0), corner(1, 1, 0), fx), fy),
        lerp(lerp(corner(0, 0, 1), corner(1, 0, 1), fx), lerp(corner(0, 1, 1), corner(1, 1, 1), fx), fy),
        fz,
    );
}

/** Three octaves of noise: big gentle shapes with finer detail on top, from 0 to 1. */
function fbm(x, y, z) {
    return (noise(x, y, z) * 0.57 + noise(x * 2.03, y * 2.03, z * 2.03) * 0.29 + noise(x * 4.1, y * 4.1, z * 4.1) * 0.14);
}
