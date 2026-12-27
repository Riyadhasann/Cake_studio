/**
 * Raises a design's top from its photo: what lies on the top (roses, shells of piping, curls) is told from the plain
 * top and parted into single toppings, each part gets the height its width in the photo suggests, and the photo is
 * projected back onto it from where it was taken. From the front the top is exactly the photo; as the cake turns, the
 * toppings stand up and go round with it. The photo shows only their front halves: each topping's back half is its
 * front's mirror image, shape and picture both, so it is whole from every side (atlas(); see RAISED in viewer.js). Works on pixels only ({ data, width, height }, RGBA), so nothing
 * here needs three.js or a canvas.
 *
 * Lengths are shares of the cake's radius: (x, z) a point on the top (z towards the camera), h its height, and in the
 * photo u to the right and v down from the top's middle. Where the photo sees (x, z, h) is
 * photoLens() in photo-camera.js; sin and cos are of the angle it looks down at.
 */

import { photoLens } from './photo-camera.js';

export const TOP_SHAPE = { rise: 0.95, most: 0.24, detail: 0.03 }; // a topping's height per half width, the highest, and how much its light and dark parts rise and sink
const STEP = 1 / 128; // the photo and the top are read this finely
const ABOVE = 0.45; // how far above the top's back edge something is still looked for
const SMOOTH = 7; // light may differ this much (0 to 255) from pixel to pixel on a plain top
const PLAIN = { even: 0.015, share: 0.15, small: 0.0015, near: 55, petal: 0.02 }; // the top's own colors: at least this share of it is even, each this share of that; a patch of them at least this large is plain, its color within near; one smaller than petal inside a topping is the topping's
const LEAST_PLAIN = 0.04; // with less of the top plain it is a pattern (feathered icing, crumbs), which lies flat
const ROUND = { sizes: [0.06, 0.075, 0.09, 0.105, 0.125, 0.145, 0.17, 0.2], sides: 16, sure: 0.4, apart: 0.8 }; // toppings are looked for in these sizes (radius), with an edge at least this sure (0 to 1), standing no closer than this share of their sizes
const LEAST_TOPPING = 0.05; // toppings are parted no finer than this
const CREASE = 9; // between two toppings the photo is this much darker (0 to 255) than round there
const COVERED = 0.09; // with this much (share of the top) rising above its back edge, a top is covered in toppings, not patterned
const SPECK = 0.0004; // toppings smaller than this share of the top are left flat
const CLOSE = 0.16; // scraps within this of a topping already cut out belong to it
const LEVEL = 0.1; // photographed this level (the sine of the angle it looks down at), too little of the top shows to raise what is left between the toppings cut out of it
const SCRAP = 0.12; // a piece larger than this share of the top is no scrap: it stays, whatever was cut out beside it
const TILE = 192; // each topping's own picture is at most this many pixels wide
const ALIKE = { color: 70, size: 1.6 }; // a topping partly hidden in the photo is completed from one whose color is this near (red + green + blue) and whose size is at most this many times another
const BEHIND = 45; // a color within this (red + green + blue) of what is beside the cake is background

const clamp = (value, low, high) => Math.min(high, Math.max(low, value));
const ease = (a, b, x) => {
    const t = clamp((x - a) / (b - a), 0, 1);
    return t * t * (3 - 2 * t);
};

/**
 * How far from its middle a topping's picture is read, for a point seen this far out (shares of its half width). The
 * photo squeezes the outer part together, and seen from the side that would be stretched: it is read ever more slowly.
 */
export function readAt(share) {
    const start = Math.SQRT1_2;
    if (share <= start) return share;
    const past = Math.asin(Math.min(1, share)) - Math.PI / 4;
    return start + start * past - 0.49 * past * past;
}

/** Connected pieces of the cells where is[k], as lists of cells. */
function pieces(is, width) {
    const seen = new Uint8Array(is.length);
    const found = [];
    for (let start = 0; start < is.length; start++) {
        if (!is[start] || seen[start]) continue;
        seen[start] = 1;
        const piece = [start];
        for (let i = 0; i < piece.length; i++) {
            const k = piece[i];
            const x = k % width;
            for (const q of [x ? k - 1 : -1, x < width - 1 ? k + 1 : -1, k - width, k + width]) {
                if (q < 0 || q >= is.length || seen[q] || !is[q]) continue;
                seen[q] = 1;
                piece.push(q);
            }
        }
        found.push(piece);
    }
    return found;
}

/** How far each cell is from the nearest one that is not is[k], in cells, in two sweeps (squash: how much lower than wide a round thing is seen; up and down then counts for more). */
export function depth(is, width, height, squash = 1) {
    const up = 1 / squash;
    const slant = Math.hypot(1, up);
    // One cell of nothing all round, so no cell needs its place checked.
    const wide = width + 2;
    const far = new Float32Array(wide * (height + 2));
    for (let y = 0; y < height; y++) for (let x = 0; x < width; x++) if (is[y * width + x]) far[(y + 1) * wide + x + 1] = 1e6;
    for (let k = wide + 1; k < far.length - wide - 1; k++) {
        if (far[k]) far[k] = Math.min(far[k], far[k - 1] + 1, far[k - wide] + up, far[k - wide - 1] + slant, far[k - wide + 1] + slant);
    }
    for (let k = far.length - wide - 2; k > wide; k--) {
        if (far[k]) far[k] = Math.min(far[k], far[k + 1] + 1, far[k + wide] + up, far[k + wide + 1] + slant, far[k + wide - 1] + slant);
    }
    const out = new Float32Array(width * height);
    for (let y = 0; y < height; y++) out.set(far.subarray((y + 1) * wide + 1, (y + 1) * wide + 1 + width), y * width);
    return out;
}

/** Averaged over reach cells either way. */
function blur(from, width, height, reach) {
    let out = from;
    for (const [dx, dy, length, lines] of [[1, 0, width, height], [0, 1, height, width]]) {
        const before = out;
        out = new Float32Array(from.length);
        const by = dx + dy * width;
        const next = dy + dx * width;
        for (let line = 0; line < lines; line++) {
            const first = line * next;
            const at = (i) => before[first + clamp(i, 0, length - 1) * by];
            let sum = 0;
            for (let i = -reach; i <= reach; i++) sum += at(i);
            for (let i = 0; i < length; i++) {
                out[first + i * by] = sum / (reach * 2 + 1);
                sum += at(i + reach + 1) - at(i - reach);
            }
        }
    }
    return out;
}

/**
 * The top of the cake in photo (fit: CakeDesign::DEFAULT_FIT), raised, or null when nothing stands on it (a plain or a
 * patterned top). cover: the photo as it was, when photo has toppings already cut out of it painted over: those stand on
 * the top by themselves, so nothing is raised where they were. Returns { heightAt(x, z), look(x, z), clean, view, bleed, atlas }. look(): { middle: [x, z] of the topping
 * there, loose: 1 on a topping (0 on the top itself), bare: how much of clean to show, turned: the same once the cake
 * has turned, tile: [x, y, scale] of the topping's own picture in the atlas (shares, y down; scale: atlas shares to a
 * radius) }; atlas(picture): every topping's own picture side by side, what the photo hides of it filled in; clean: the top without its toppings seen from above ({ data, width, height }, front down); view: { sin,
 * cos, x, y, u, v }: the photo shows (u, v) at x + u * view.u, y + v * view.v (shares, y down); bleed(picture): the
 * photo with the cake's colors run on over the background above it, so no outline shows the room behind.
 */
export function photoTop(photo, fit, cover = null) {
    const wide = fit.r * photo.width;
    const sin = clamp((fit.top_curve * photo.height) / wide, 0.05, 0.9);
    if (cover && sin < LEVEL) return null;
    const lens = photoLens(sin);
    const { cos } = lens;
    const middle = { x: fit.x * photo.width, y: (fit.top - fit.top_curve) * photo.height };

    // The photo's view of the top, and of what rises above its back edge.
    const width = Math.ceil(2 / STEP);
    const vTop = -sin - ABOVE;
    const height = Math.ceil((sin - vTop) / STEP);
    const [us, vs] = [(k) => ((k % width) + 0.5) * STEP - 1, (k) => (Math.floor(k / width) + 0.5) * STEP + vTop];
    const size = width * height;
    const rgb = [new Float32Array(size), new Float32Array(size), new Float32Array(size)];
    const shown = new Uint8Array(size); // on the top, or the cake's above it
    const within = new Uint8Array(size); // inside the top's own outline
    const solid = new Uint8Array(size); // not a see-through part of a cut-out photo
    const boxed = Math.max(1, Math.round(STEP * wide)); // photo pixels to a cell
    for (let k = 0; k < size; k++) {
        const [u, v] = [us(k), vs(k)];
        const px = Math.floor(middle.x + u * wide - boxed / 2 + 0.5);
        const py = Math.floor(middle.y + v * wide - boxed / 2 + 0.5);
        let [r, g, b, a, n] = [0, 0, 0, 0, 0];
        for (let y = py; y < py + boxed; y++) {
            for (let x = px; x < px + boxed; x++) {
                if (x < 0 || y < 0 || x >= photo.width || y >= photo.height) continue;
                const i = (y * photo.width + x) * 4;
                r += photo.data[i];
                g += photo.data[i + 1];
                b += photo.data[i + 2];
                a += photo.data[i + 3];
                n++;
            }
        }
        if (!n) continue;
        [rgb[0][k], rgb[1][k], rgb[2][k]] = [r / n, g / n, b / n];
        const out = u * u + (v / sin) ** 2;
        within[k] = out <= 1 ? 1 : 0;
        solid[k] = a / n > 250 ? 1 : 0;
        shown[k] = a / n > 128 && (within[k] || v < 0) ? 1 : 0;
    }
    const behind = colorsBehind(photo, fit, middle.y);
    // The top's outline may lie a little outside the cake's: background just inside its back edge isn't the cake.
    for (let k = 0; k < size; k++) if (within[k] && vs(k) < 0 && us(k) ** 2 + (vs(k) / sin) ** 2 > 0.72 && behind(us(k), k, rgb) < 20) shown[k] = 0;
    const rim = rimColors(rgb, shown, within, width, us, vs, sin);
    for (let k = 0; k < size; k++) if (shown[k] && !within[k] && behind(us(k), k, rgb) < Math.max(12, Math.min(BEHIND, rim(us(k), k, rgb)))) shown[k] = 0;
    keepJoined(shown, within, width, height);

    const raised = toppingCells(rgb, shown, within, width, height);
    if (!raised) return null;
    if (cover && !leaveCutOut(raised, photo, cover, middle, wide, width, height, us, vs, sin)) return null;

    const light = Float32Array.from(rgb[0], (r, k) => r * 0.299 + rgb[1][k] * 0.587 + rgb[2][k] * 0.114);
    const parts = blur(light, width, height, 1);
    const slow = blur(light, width, height, 9);

    // A ball on the top is seen less tall than wide: how much less, so depths are measured alike both ways.
    const squash = (sin + 1) / 2;
    const far = depth(raised, width, height, squash);
    const cellAt = (u, v) => clamp(Math.floor((v - vTop) / STEP), 0, height - 1) * width + clamp(Math.floor((u + 1) / STEP), 0, width - 1);
    // The other toppings' middles: the deepest spots, with the dark creases between toppings left out.
    const parted = depth(Uint8Array.from(raised, (value, k) => (value && parts[k] - slow[k] > -CREASE ? 1 : 0)), width, height, squash);
    const deep = blur(parted, width, height, 2);
    const spots = [];
    for (let k = width * 2; k < size - width * 2; k++) {
        if (deep[k] < 1.6) continue;
        let top = true;
        for (let y = -2; y <= 2 && top; y++) for (let x = -2; x <= 2; x++) if (deep[k + y * width + x] > deep[k]) { top = false; break; }
        if (top) spots.push(k);
    }
    spots.sort((one, other) => deep[other] - deep[one]);
    const toppings = roundToppings(raised, rgb, parts, width, us, vs, squash);
    // What is left between them (leaves, small flowers) by its deepest spots.
    for (const k of spots) {
        const reach = Math.max(LEAST_TOPPING, parted[k] * STEP * 1.35);
        const [u, v] = [us(k), vs(k) / squash];
        if (toppings.some((t) => Math.hypot(t.u - u, t.v - v) < t.reach + reach * 0.4)) continue;
        toppings.push({ u, v, reach });
    }
    // Every cell goes to the topping it is nearest to, for its size.
    const ownerOf = (u, v) => {
        let best = 0;
        let least = Infinity;
        toppings.forEach((t, i) => {
            const away = Math.hypot(t.u - u, t.v - v) / t.reach;
            if (away < least) [least, best] = [away, i];
        });
        return best;
    };
    const owners = new Int16Array(size).fill(-1);
    if (!toppings.length) return null;
    for (let k = 0; k < size; k++) if (raised[k]) owners[k] = ownerOf(us(k), vs(k) / squash);
    // How deep each cell is inside its own topping, so two that touch part between them.
    const own = new Float32Array(size);
    for (let k = 0; k < size; k++) if (raised[k]) own[k] = 1;
    for (let k = width; k < size - width; k++) if (owners[k] >= 0 && (owners[k + 1] !== owners[k] || owners[k + width] !== owners[k])) own[k] = 0;
    const inOwn = depth(own, width, height, squash);

    // Each topping as balls pressed onto the top: one for every spot along its middle, as wide as it is there and
    // standing where its lower edge touches the top.
    const across = width; // the top, seen from above, in cells of the same size
    const heights = new Float32Array(across * across);
    const owner = new Int16Array(across * across).fill(-1);
    const middles = toppings.map(() => [0, 0, 0]);
    for (let k = 0; k < size; k++) {
        if (inOwn[k] < 1.2) continue;
        let ridge = true; // not beside a much deeper cell: that one's ball covers this
        for (const q of [k - 1, k + 1, k - width, k + width]) if (inOwn[q] > inOwn[k] + 0.7) ridge = false;
        if (!ridge) continue;
        const reach = Math.min(far[k], inOwn[k] * 1.12) * STEP;
        const [x, low] = lens.place(us(k), vs(k) + reach * squash);
        const z = low - reach;
        const edge = Math.hypot(x, z) + reach * 0.9;
        const pull = edge > 1 ? Math.max(0, 1 - (edge - 1) / Math.hypot(x, z)) : 1;
        const tall = Math.min(TOP_SHAPE.most, reach * TOP_SHAPE.rise);
        const sum = middles[owners[k]];
        sum[0] += x * pull * reach;
        sum[1] += z * pull * reach;
        sum[2] += reach;
        const [ci, cj] = [(x * pull + 1) / STEP, (z * pull + 1) / STEP];
        const cells = reach / STEP;
        for (let j = Math.max(0, Math.floor(cj - cells)); j <= Math.min(across - 1, cj + cells); j++) {
            for (let i = Math.max(0, Math.floor(ci - cells)); i <= Math.min(across - 1, ci + cells); i++) {
                const d = ((i + 0.5 - ci) ** 2 + (j + 0.5 - cj) ** 2) / (cells * cells);
                if (d >= 1) continue;
                const h = tall * Math.sqrt(1 - d);
                const at = j * across + i;
                if (h > heights[at]) {
                    heights[at] = h;
                    owner[at] = owners[k];
                }
            }
        }
    }

    // The photo shows the toppings' front halves: each back half is its front's mirror image.
    const middleOf = middles.map(([x, z, weight]) => (weight ? [x / weight, z / weight] : null));
    const [seenHeights, seenOwner] = [heights.slice(), owner.slice()];
    for (let at = 0; at < seenHeights.length; at++) {
        if (seenOwner[at] < 0) continue;
        const [i, j] = [at % across, Math.floor(at / across)];
        const mid = (middleOf[seenOwner[at]][1] + 1) / STEP - 0.5;
        const back = Math.round(2 * mid - j);
        if (j <= mid || back < 0 || Math.hypot((i + 0.5) * STEP - 1, (back + 0.5) * STEP - 1) > 0.985) continue;
        const to = back * across + i;
        if (seenHeights[at] > heights[to]) [heights[to], owner[to]] = [seenHeights[at], seenOwner[at]];
    }

    // Petals and ridges: what is lighter than round it stands out a little, what is darker lies deeper.
    let surface = blur(heights, across, across, 1);
    surface = blur(surface.map((h, at) => {
        if (h < 0.01) return h;
        const x = ((at % across) + 0.5) * STEP - 1;
        let z = (Math.floor(at / across) + 0.5) * STEP - 1;
        if (owner[at] >= 0) z = middleOf[owner[at]][1] + Math.abs(z - middleOf[owner[at]][1]);
        const k = cellAt(...lens.see(x, z, h));
        return Math.max(0, h + TOP_SHAPE.detail * clamp((parts[k] - slow[k]) / 30, -1, 1) * Math.min(1, h / 0.06));
    }), across, across, 1);

    const heightAt = (x, z) => {
        const i = clamp((x + 1) / STEP - 0.5, 0, across - 1.001);
        const j = clamp((z + 1) / STEP - 0.5, 0, across - 1.001);
        const i0 = Math.floor(i);
        const j0 = Math.floor(j);
        const fi = i - i0;
        const fj = j - j0;
        const at = j0 * across + i0;
        return (surface[at] * (1 - fi) + surface[at + 1] * fi) * (1 - fj) + (surface[at + across] * (1 - fi) + surface[at + across + 1] * fi) * fj;
    };

    // Each topping's own picture: a square round its middle, as large as the topping reaches.
    const reaches = middleOf.map(() => 0.02);
    for (let at = 0; at < surface.length; at++) {
        if (owner[at] < 0) continue;
        const [x, z] = middleOf[owner[at]];
        reaches[owner[at]] = Math.max(reaches[owner[at]], 1.08 * Math.hypot(((at % across) + 0.5) * STEP - 1 - x, (Math.floor(at / across) + 0.5) * STEP - 1 - z, surface[at]));
    }
    const tiles = Math.ceil(Math.sqrt(toppings.length));
    const tileOf = (i) => [((i % tiles) + 0.5) / tiles, (Math.floor(i / tiles) + 0.5) / tiles, 0.5 / tiles / reaches[i]];

    const highest = surface.reduce((most, h) => Math.max(most, h), 0);

    // Whether something stands between a point and where the photo was taken from.
    const hidden = (x, z, h) => {
        for (let t = 0.02; h + t * sin < highest && z + t * cos < 1; t += 0.016) {
            if (heightAt(x, z + t * cos) > h + t * sin + 0.006) return true;
        }
        return false;
    };
    const look = (x, z) => {
        const h = heightAt(x, z);
        const at = clamp(Math.floor((z + 1) / STEP), 0, across - 1) * across + clamp(Math.floor((x + 1) / STEP), 0, across - 1);
        const topping = h > 0.012 && owner[at] >= 0 ? middleOf[owner[at]] : null;
        if (topping) return { middle: topping, loose: 1, bare: 0, turned: 0, tile: tileOf(owner[at]) };
        // On the top itself: behind a topping the photo doesn't show it, and where a topping leans over it in the photo
        // it is only the photo's as long as it is seen from there.
        const behind = hidden(x, z, h) ? 1 : 0;
        return { middle: [x, z], loose: 0, bare: behind, turned: behind || raised[cellAt(...lens.see(x, z, h))] ? 1 : 0, tile: [0, 0, 0] };
    };

    const view = { lens, sin, cos, x: fit.x, y: middle.y / photo.height, u: fit.r, v: wide / photo.height };
    const bleed = (picture) => {
        // For every cell of the background the nearest one well inside the cake, found in two sweeps.
        const inside = depth(shown, width, height);
        const from = Int32Array.from(inside, (far, k) => ((far > 2 || vs(k) > 0) && solid[k] && Math.abs(us(k)) < 0.97 ? k : -1));
        const near = Float32Array.from(from, (k) => (k < 0 ? 1e6 : 0));
        const take = (k, q, d) => {
            if (near[q] + d < near[k]) [near[k], from[k]] = [near[q] + d, from[q]];
        };
        for (let k = width; k < size; k++) {
            if (k % width) take(k, k - 1, 1);
            take(k, k - width, 1);
        }
        for (let k = size - width - 1; k >= 0; k--) {
            if (k % width < width - 1) take(k, k + 1, 1);
            take(k, k + width, 1);
        }
        const [cellsX, cellsY] = [1 / (view.u * picture.width * STEP), 1 / (view.v * picture.height * STEP)];
        const [x0, y0] = [(view.x - view.u) * picture.width, (view.y + vTop * view.v) * picture.height];
        for (let py = Math.max(0, Math.ceil(y0)); py < Math.min(picture.height, (view.y + sin * view.v) * picture.height); py++) {
            for (let px = Math.max(0, Math.ceil(x0)); px < picture.width; px++) {
                const [i, j] = [Math.floor((px - x0) * cellsX), Math.floor((py - y0) * cellsY)];
                if (i >= width) break;
                const k = Math.min(height - 1, j) * width + i;
                if (from[k] < 0 || from[k] === k) continue;
                const sx = clamp(Math.round(px + ((from[k] % width) - i) / cellsX), 0, picture.width - 1);
                const sy = clamp(Math.round(py + (Math.floor(from[k] / width) - j) / cellsY), 0, picture.height - 1);
                const [source, to] = [(sy * picture.width + sx) * 4, (py * picture.width + px) * 4];
                for (let c = 0; c < 3; c++) picture.data[to + c] = picture.data[source + c];
                picture.data[to + 3] = 255;
            }
        }
        return picture;
    };

    const atlas = (picture) => toppingPictures(picture, { owners, rgb, middleOf, reaches, tiles, cellAt, view });

    return { heightAt, look, atlas, clean: cleanTop(rgb, raised, shown, cellAt, lens), view, bleed };
}

/**
 * Every topping's own picture, tiles across and down. What the photo hides of one (behind another, or cut short) comes
 * from its other side, mirrored, else from a like topping that shows it, else its nearest color runs on.
 */
function toppingPictures(picture, { owners, rgb, middleOf, reaches, tiles, cellAt, view }) {
    const looks = middleOf.map(() => ({ cells: 0, color: [0, 0, 0] }));
    owners.forEach((i, k) => {
        if (i < 0) return;
        looks[i].cells++;
        for (let c = 0; c < 3; c++) looks[i].color[c] += rgb[c][k];
    });
    looks.forEach((look, i) => {
        look.color = look.color.map((sum) => sum / Math.max(1, look.cells));
        look.whole = (look.cells * STEP * STEP) / reaches[i] ** 2;
    });
    // The like topping the photo shows most of.
    const twins = looks.map((look, i) => {
        let best = -1;
        looks.forEach((other, j) => {
            const size = reaches[j] / reaches[i];
            if (j === i || !middleOf[j] || other.whole < look.whole * 1.1 || size > ALIKE.size || size < 1 / ALIKE.size) return;
            if (other.color.reduce((sum, value, c) => sum + Math.abs(value - look.color[c]), 0) > ALIKE.color) return;
            if (best < 0 || other.whole > looks[best].whole) best = j;
        });
        return best;
    });

    const side = Math.min(TILE, Math.max(32, Math.ceil(2 * Math.max(...reaches) * view.u * picture.width)));
    const size = side * tiles;
    const data = new Uint8ClampedArray(size * size * 4).fill(255);
    const has = (i, u, v) => Math.abs(u) < 1 && owners[cellAt(u, v)] === i;
    // One photo point's color, times gain, to a place in data.
    const copy = (u, v, gain, to) => {
        const x = clamp((view.x + u * view.u) * picture.width - 0.5, 0, picture.width - 1.001);
        const y = clamp((view.y + v * view.v) * picture.height - 0.5, 0, picture.height - 1.001);
        const [x0, y0] = [Math.floor(x), Math.floor(y)];
        const [fx, fy] = [x - x0, y - y0];
        for (let c = 0; c < 3; c++) {
            const at = (y0 * picture.width + x0) * 4 + c;
            const under = at + picture.width * 4;
            data[to + c] = ((picture.data[at] * (1 - fx) + picture.data[at + 4] * fx) * (1 - fy) + (picture.data[under] * (1 - fx) + picture.data[under + 4] * fx) * fy) * gain[c];
        }
    };
    middleOf.forEach((middle, i) => {
        if (!middle || !looks[i].cells) return;
        const [left, top] = [(i % tiles) * side, Math.floor(i / tiles) * side];
        const alike = twins[i] < 0 ? null : looks[i].color.map((value, c) => clamp(value / Math.max(1, looks[twins[i]].color[c]), 0.7, 1.4));
        const from = new Int32Array(side * side).fill(-1);
        const near = new Float32Array(side * side).fill(1e6);
        for (let k = 0; k < side * side; k++) {
            const du = (((k % side) + 0.5) / side * 2 - 1);
            const dv = ((Math.floor(k / side) + 0.5) / side * 2 - 1);
            const to = ((top + Math.floor(k / side)) * size + left + (k % side)) * 4;
            let found = false;
            for (let turn = 0; turn < 2 && !found; turn++) {
                const j = turn ? twins[i] : i;
                if (j < 0) break;
                const [x, down] = view.lens.see(...middleOf[j]);
                const v = down + dv * reaches[j];
                const off = du * reaches[j];
                const u = has(j, x + off, v) ? x + off : x - off;
                if (u === x - off && !has(j, u, v)) continue;
                copy(u, v, turn ? alike : [1, 1, 1], to);
                found = true;
            }
            if (!found) continue;
            [from[k], near[k]] = [k, 0];
        }
        const take = (k, q, d) => {
            if (near[q] + d < near[k]) [near[k], from[k]] = [near[q] + d, from[q]];
        };
        for (let k = 0; k < side * side; k++) {
            if (k % side) take(k, k - 1, 1);
            if (k >= side) take(k, k - side, 1);
        }
        for (let k = side * side - 1; k >= 0; k--) {
            if (k % side < side - 1) take(k, k + 1, 1);
            if (k < side * (side - 1)) take(k, k + side, 1);
        }
        from.forEach((q, k) => {
            if (q < 0 || q === k) return;
            const [to, source] = [k, q].map((one) => ((top + Math.floor(one / side)) * size + left + (one % side)) * 4);
            for (let c = 0; c < 3; c++) data[to + c] = data[source + c];
        });
    });

    return { data, width: size, height: size };
}

/**
 * The single toppings among the raised cells: round things (squash: how much lower than wide they are seen) with a dark
 * crease, another color or the bare top most of the way round them, the clearest first. Returns [{ u, v, reach }], v as
 * if seen as tall as wide.
 */
function roundToppings(raised, rgb, light, width, us, vs, squash) {
    const height = raised.length / width;
    const soft = rgb.map((channel) => blur(channel, width, height, 1));
    // The cells to look at round a middle, for each size: how many to the side and down.
    const shares = [0.45, 0.72, 0.9, 1, 1.1, 1.28];
    const rounds = ROUND.sizes.map((reach) => Int32Array.from({ length: ROUND.sides * shares.length * 2 }, (_, i) => {
        const angle = (Math.floor(i / shares.length / 2) / ROUND.sides) * Math.PI * 2;
        const share = shares[(i >> 1) % shares.length];
        return Math.round(((i % 2 ? Math.sin(angle) * squash : Math.cos(angle)) * reach * share) / STEP);
    }));
    const cell = (x, y, round, i) => {
        const cx = x + round[i];
        const cy = y + round[i + 1];
        return cx < 0 || cx >= width || cy < 0 || cy >= height ? -1 : cy * width + cx;
    };
    const found = [];
    for (let y = 0; y < height; y += 2) {
        for (let x = 0; x < width; x += 2) {
            const k = y * width + x;
            if (!raised[k]) continue;
            for (let size = 0; size < rounds.length; size++) {
                const round = rounds[size];
                let edge = 0;
                let missing = 0;
                for (let side = 0; side < round.length; side += 12) {
                    const half = cell(x, y, round, side);
                    const inner = cell(x, y, round, side + 2);
                    if (half < 0 || inner < 0 || !raised[half] || !raised[inner]) {
                        if (++missing > ROUND.sides * 0.15) break;
                        continue;
                    }
                    const outer = cell(x, y, round, side + 10);
                    if (outer < 0 || !raised[outer]) {
                        edge++;
                        continue;
                    }
                    let dark = 255;
                    for (let i = 4; i < 10; i += 2) {
                        const at = cell(x, y, round, side + i);
                        if (at >= 0 && light[at] < dark) dark = light[at];
                    }
                    const color = Math.abs(soft[0][inner] - soft[0][outer]) + Math.abs(soft[1][inner] - soft[1][outer]) + Math.abs(soft[2][inner] - soft[2][outer]);
                    edge += Math.min(1, Math.max(0, Math.min(light[inner], light[outer]) - dark) / 30 + color / 150);
                }
                if (missing > ROUND.sides * 0.15) break; // a larger one won't fit either
                const reach = ROUND.sizes[size];
                // Of two as clear the larger: a ridge or a petal is round too.
                if (edge / ROUND.sides > ROUND.sure) found.push({ u: us(k), v: vs(k) / squash, reach, score: (edge / ROUND.sides) * (reach / 0.1) ** 0.35 });
            }
        }
    }
    found.sort((one, other) => other.score - one.score);
    const kept = [];
    for (const one of found) if (!kept.some((t) => Math.hypot(t.u - one.u, t.v - one.v) < (t.reach + one.reach) * ROUND.apart)) kept.push(one);

    return kept;
}

/** How far cell k is from the background's colors, (u, k, rgb) => red + green + blue, read off the photo's sides about the top's height and its upper edge. */
function colorsBehind({ data, width, height }, fit, row) {
    const near = [[], []];
    const add = (side, x, y) => {
        const i = (clamp(Math.round(y), 0, height - 1) * width + clamp(Math.round(x), 0, width - 1)) * 4;
        if (data[i + 3] > 128) near[side].push([data[i], data[i + 1], data[i + 2]]);
    };
    const reach = (fit.top_curve + 0.3 * fit.r) * height;
    for (let k = 0; k <= 24; k++) {
        const y = row - reach + (reach * 1.1 * k) / 24;
        for (const share of [0.01, 0.03]) {
            add(0, share * width, y);
            add(1, (1 - share) * width, y);
        }
        add(k < 12 ? 0 : 1, (k / 24) * width, 0.01 * height);
    }
    return (u, k, rgb) => nearest(near[u < 0 ? 0 : 1], k, rgb);
}

/** How far (red + green + blue) cell k is from the nearest of some colors. */
function nearest(colors, k, [reds, greens, blues]) {
    let least = 765;
    for (let i = 0; i < colors.length; i++) {
        const color = colors[i];
        const away = Math.abs(reds[k] - color[0]) + Math.abs(greens[k] - color[1]) + Math.abs(blues[k] - color[2]);
        if (away < least) least = away;
    }
    return least;
}

/** How far cell k is from the colors the cake shows along its back rim near u: what stands there goes on above it. */
function rimColors(rgb, shown, within, width, us, vs, sin) {
    const near = Array.from({ length: 16 }, () => []);
    for (let k = 0; k < shown.length; k += 1) {
        const [u, v] = [us(k), vs(k)];
        if (!within[k] || !shown[k] || v > 0 || u * u + (v / sin) ** 2 < 0.65 || (k + Math.floor(k / width)) % 11) continue;
        near[Math.min(15, Math.floor((u + 1) * 8))].push([rgb[0][k], rgb[1][k], rgb[2][k]]);
    }
    return (u, k) => nearest(near[clamp(Math.floor((u + 1) * 8), 0, 15)], k, rgb);
}

/**
 * Takes the toppings already cut out of the photo (where it differs from cover) off the raised cells, with the scraps
 * left close round them (in place). Returns whether enough is left to raise.
 */
function leaveCutOut(raised, photo, cover, middle, wide, width, height, us, vs, sin) {
    const same = Uint8Array.from(raised, (_, k) => {
        const i = (Math.round(middle.y + vs(k) * wide) * photo.width + Math.round(middle.x + us(k) * wide)) * 4;
        return Math.abs(photo.data[i] - cover.data[i]) + Math.abs(photo.data[i + 1] - cover.data[i + 1]) + Math.abs(photo.data[i + 2] - cover.data[i + 2]) > 60 ? 0 : 1;
    });
    // Differences of a cell or two are only the two pictures' compression.
    const changed = depth(Uint8Array.from(same, (value) => 1 - value), width, height);
    const away = depth(Uint8Array.from(changed, (far) => (far > 1.5 ? 0 : 1)), width, height);
    raised.forEach((value, k) => { if (value && away[k] < 3) raised[k] = 0; });
    const area = (Math.PI * sin) / (STEP * STEP);
    let left = 0;
    pieces(raised, width).forEach((piece) => {
        const close = piece.reduce((count, k) => count + (away[k] < CLOSE / STEP ? 1 : 0), 0);
        if (close > piece.length * 0.5 && piece.length < area * SCRAP) piece.forEach((k) => { raised[k] = 0; });
        else left += piece.length;
    });
    return left > width;
}

/** Of what shows above the top's back edge, only what is joined to the top is the cake's (in place). */
function keepJoined(shown, within, width, height) {
    // Worn down by a cell first, so a thin bridge to something behind the cake doesn't count.
    const thick = depth(shown, width, height);
    pieces(Uint8Array.from(thick, (far) => (far > 1.5 ? 1 : 0)), width).forEach((piece) => {
        if (!piece.some((k) => within[k])) piece.forEach((k) => { shown[k] = 0; });
    });
}

/** Which cells show a topping: neither background nor the plain top. Null when there is no plain top to tell them by, or none. */
function toppingCells(rgb, shown, within, width, height) {
    const size = width * height;
    // How uneven the photo is round each cell.
    const rough = new Float32Array(size);
    for (let y = 2; y < height - 2; y++) {
        for (let x = 2; x < width - 2; x++) {
            const k = y * width + x;
            if (!shown[k]) continue;
            let most = 0;
            for (const q of [k + 1, k + width, k + 2, k + 2 * width]) {
                const p = 2 * k - q;
                if (!shown[p] || !shown[q]) continue;
                most = Math.max(most, (Math.abs(rgb[0][p] - rgb[0][q]) + Math.abs(rgb[1][p] - rgb[1][q]) + Math.abs(rgb[2][p] - rgb[2][q])) / 3);
            }
            rough[k] = most;
        }
    }
    const spread = blur(rough, width, height, 1);
    let area = 0;
    for (let k = 0; k < size; k++) area += within[k];

    // The top's own colors: the commonest ones where it is even (a two-colored cake has two). Pearls and crumbs may
    // break it into small patches, so the colors are counted, not the patches.
    const even = [];
    for (let k = 0; k < size; k++) if (within[k] && spread[k] < SMOOTH) even.push(k);
    // A top almost hidden by its toppings shows as little of itself as a patterned one, but its toppings rise above its back edge.
    let above = 0;
    for (let k = 0; k < size; k++) if (shown[k] && !within[k]) above++;
    const covered = above > area * COVERED;
    if (even.length < area * PLAIN.even && !covered) return null;
    const colors = [];
    const apart = (k, color) => Math.abs(rgb[0][k] - color[0]) + Math.abs(rgb[1][k] - color[1]) + Math.abs(rgb[2][k] - color[2]);
    let left = even;
    while (colors.length < 3) {
        const bins = new Map();
        left.forEach((k) => {
            const key = ((rgb[0][k] >> 4) << 8) | ((rgb[1][k] >> 4) << 4) | (rgb[2][k] >> 4);
            if (!bins.has(key)) bins.set(key, []);
            bins.get(key).push(k);
        });
        const most = [...bins.values()].reduce((best, cells) => (cells.length > best.length ? cells : best), []);
        if (!most.length) break;
        const color = rgb.map((channel) => most.reduce((sum, k) => sum + channel[k], 0) / most.length);
        const like = left.filter((k) => apart(k, color) < PLAIN.near);
        if (colors.length && like.length < even.length * PLAIN.share) break;
        colors.push(color);
        left = left.filter((k) => apart(k, color) >= PLAIN.near);
    }
    const plain = new Uint8Array(size);
    let total = 0;
    pieces(Uint8Array.from(rough, (value, k) => (within[k] && value < SMOOTH * 2.2 && colors.some((color) => apart(k, color) < PLAIN.near) ? 1 : 0)), width).forEach((piece) => {
        if (piece.length < area * PLAIN.small) return;
        piece.forEach((k) => { plain[k] = 1; });
        total += piece.length;
    });
    if (total < area * LEAST_PLAIN && !covered) return null;

    // Even patches read a cell or two short of their edges.
    const toPlain = depth(Uint8Array.from(plain, (value) => (value ? 0 : 1)), width, height);
    const raised = Uint8Array.from(shown, (value, k) => (value && toPlain[k] > 2.2 ? 1 : 0));
    // Thin lines (the rim, a shine, a crease) are no toppings: worn down and built back up.
    const inside = depth(raised, width, height);
    const toCore = depth(Uint8Array.from(inside, (far) => (far > 2.6 ? 0 : 1)), width, height);
    const solid = Uint8Array.from(raised, (value, k) => (value && toCore[k] < 3.2 ? 1 : 0));
    // A small even patch with a topping all round it is a part of it (a petal).
    pieces(Uint8Array.from(solid, (value) => (value ? 0 : 1)), width).forEach((piece) => {
        if (piece.length < area * PLAIN.petal) piece.forEach((k) => { solid[k] = 1; });
    });
    let kept = 0;
    pieces(solid, width).forEach((piece) => {
        if (piece.length < area * SPECK) piece.forEach((k) => { solid[k] = 0; });
        else kept += piece.length;
    });

    return kept > area * 0.004 ? solid : null;
}

/** The top seen from above without its toppings: where one stood, the colors round it run together (with nothing of the top near, its own colors). */
function cleanTop(rgb, raised, shown, cellAt, lens) {
    let level = { size: 256, sum: new Float32Array(256 * 256 * 4) };
    for (let j = 0; j < 256; j++) {
        for (let i = 0; i < 256; i++) {
            const [x, z] = [(i + 0.5) / 128 - 1, (j + 0.5) / 128 - 1];
            if (Math.hypot(x, z) > 0.96) continue;
            const k = cellAt(...lens.see(x, z));
            if (!shown[k]) continue;
            const weight = raised[k] ? 0.03 : 1;
            level.sum.set([rgb[0][k] * weight, rgb[1][k] * weight, rgb[2][k] * weight, weight], (j * 256 + i) * 4);
        }
    }
    // Halved again and again until every gap has a color near it, then filled back from the coarser levels.
    const levels = [level];
    while (level.size > 1) {
        const half = level.size / 2;
        const sum = new Float32Array(half * half * 4);
        for (let k = 0; k < level.size * level.size; k++) {
            const to = (Math.floor(k / level.size / 2) * half + Math.floor((k % level.size) / 2)) * 4;
            for (let c = 0; c < 4; c++) sum[to + c] += level.sum[k * 4 + c];
        }
        for (let k = 0; k < half * half; k++) {
            const weight = sum[k * 4 + 3];
            if (weight > 1) for (let c = 0; c < 4; c++) sum[k * 4 + c] /= weight;
        }
        level = { size: half, sum };
        levels.push(level);
    }
    let filled = levels.pop();
    while (levels.length) {
        const finer = levels.pop();
        const sum = new Float32Array(finer.sum.length);
        for (let k = 0; k < finer.size * finer.size; k++) {
            const x = clamp(((k % finer.size) + 0.5) / 2 - 0.5, 0, filled.size - 1);
            const y = clamp((Math.floor(k / finer.size) + 0.5) / 2 - 0.5, 0, filled.size - 1);
            const [x0, y0] = [Math.floor(x), Math.floor(y)];
            const [x1, y1] = [Math.min(filled.size - 1, x0 + 1), Math.min(filled.size - 1, y0 + 1)];
            const known = Math.min(1, finer.sum[k * 4 + 3]);
            for (let c = 0; c < 3; c++) {
                const own = known ? finer.sum[k * 4 + c] / finer.sum[k * 4 + 3] : 0;
                if (known === 1) {
                    sum[k * 4 + c] = own;
                    continue;
                }
                const at = (a, b) => filled.sum[(b * filled.size + a) * 4 + c];
                const coarse = (at(x0, y0) * (1 - x + x0) + at(x1, y0) * (x - x0)) * (1 - y + y0) + (at(x0, y1) * (1 - x + x0) + at(x1, y1) * (x - x0)) * (y - y0);
                sum[k * 4 + c] = coarse * (1 - known) + own * known;
            }
            sum[k * 4 + 3] = 1;
        }
        filled = { size: finer.size, sum };
    }

    return { data: Uint8ClampedArray.from(filled.sum, (value, i) => (i % 4 === 3 ? 255 : value)), width: 256, height: 256 };
}
