/**
 * Wraps one photo of a design round the whole cake: the side is the photo's sharp middle, repeated where it matches
 * itself best, and a plain top is painted in the top's own colors. Works on pixels only ({ data, width, height },
 * RGBA), so nothing here needs three.js or a canvas.
 */

import { lensOf } from './photo-camera.js';

const REACH = 1.12; // how far round from the front (radians) the photo is read for the repeat: past it it is too foreshortened
const OVERLAP = 0.26; // how wide (radians) the copies overlap; the join is cut through where they differ least
const REPEAT = { min: 1.65, max: 1.98 }; // the width of the repeated piece (radians): 3 to 5 fit round the cake
const ONCE = { differ: 25, worse: 1.12 }; // a side whose best repeat still differs this much (0 to 255) shows a picture of its own (a banner): the widest piece round the front is taken, if it is at most this many times worse
const MAX_STRETCH = 0.12; // how much a copy may be widened or narrowed so a whole number of them fits
const FEATHER = 2; // softness of the join, in columns either side
const FOLD = 0.95; // a two-colored side is read this far round from the front, then back again
const TRUE_FRONT = 0.4; // up to this angle from the front the photo's own light is kept; past it it is evened out
const PLAIN_SPREAD = 34; // how far (RGB distance) a pixel may be from its ring's color and still count as plain top

const clamp = (value, low, high) => Math.min(high, Math.max(low, value));
const ease = (a, b, x) => {
    const t = clamp((x - a) / (b - a), 0, 1);
    return t * t * (3 - 2 * t);
};
const median = (values) => values.sort((a, b) => a - b)[values.length >> 1];

/** Reads a picture between its pixels (x, y in pixels) into out[at..at + 2]. */
function sample({ data, width, height }, sx, sy, out, at) {
    const x = clamp(sx, 0, width - 1.001);
    const y = clamp(sy, 0, height - 1.001);
    const x0 = Math.floor(x);
    const y0 = Math.floor(y);
    const fx = x - x0;
    const fy = y - y0;
    const i = (y0 * width + x0) * 4;
    const j = i + width * 4;
    for (let c = 0; c < 3; c++) {
        const top = data[i + c] + (data[i + 4 + c] - data[i + c]) * fx;
        const bottom = data[j + c] + (data[j + 4 + c] - data[j + c]) * fx;
        out[at + c] = top + (bottom - top) * fy;
    }
}

/**
 * Whether two pictures are the same photo (the same file sent twice, or saved again): compared small, so a different
 * compression doesn't count. Photos of a cake that looks the same from both sides may pass too, which does no harm:
 * repeating one of them gives the same cake.
 */
export function samePhoto(a, b) {
    if (Math.abs(a.width / a.height - b.width / b.height) > 0.01) return false;
    const size = 48;
    const one = [0, 0, 0];
    const two = [0, 0, 0];
    let off = 0;
    for (let y = 0; y < size; y++) {
        for (let x = 0; x < size; x++) {
            const [u, v] = [(x + 0.5) / size, (y + 0.5) / size];
            sample(a, u * a.width, v * a.height, one, 0);
            sample(b, u * b.width, v * b.height, two, 0);
            off += Math.abs(one[0] - two[0]) + Math.abs(one[1] - two[1]) + Math.abs(one[2] - two[2]);
        }
    }
    return off / (size * size * 3) < 4;
}

/**
 * The cake's side from one photo, as { data, width, height }: column u is the angle u * 2PI round from the front,
 * row 0 the top of the side. The front is the photo; round the rest go copies of the same piece.
 */
export function repeatSide(photo, fit, width, height) {
    const perRadian = width / (Math.PI * 2);
    const columns = Math.round(REACH * 2 * perRadian);
    const angleOf = (column) => (column + 0.5) / perRadian - REACH;

    // A cake in two colors, one on each side of the front: a repeat would put them where the top has them the other way.
    if (twoSided(photo, fit)) return foldSide(photo, fit, width, height);

    // The photo's front unrolled flat.
    const strip = new Float32Array(columns * height * 3);
    const lens = lensOf(photo, fit);
    for (let x = 0; x < columns; x++) {
        const across = lens.across(angleOf(x));
        const lift = 1 - Math.sqrt(1 - across * across);
        const top = fit.top - fit.top_curve * lift;
        const bottom = fit.bottom - fit.bottom_curve * lift;
        const px = (fit.x + fit.r * across) * photo.width - 0.5;
        for (let y = 0; y < height; y++) {
            sample(photo, px, (top + (bottom - top) * ((y + 0.5) / height)) * photo.height - 0.5, strip, (y * columns + x) * 3);
        }
    }

    const even = evenLight(strip, columns, height, perRadian);
    const piece = findRepeat(even, columns, height, perRadian);
    const copies = Math.max(1, Math.round((width - piece.width) / piece.width));
    const rest = width - piece.width; // columns the copies share between them
    const lap = Math.round((OVERLAP * perRadian) / 2);

    // Every join is the same: the piece's end over its own beginning, cut where the two differ least.
    levelEnds(even, columns, height, piece, lap);
    const cut = findCut(even, columns, height, piece, lap);

    const data = new Uint8ClampedArray(width * height * 4);
    // How far from the front the photo's own light fades into the evened one: done before the nearer join.
    const nearer = Math.min(-angleOf(piece.start + lap), angleOf(piece.start + piece.width - lap));
    const fade = Math.min(TRUE_FRONT + 0.35, Math.max(0.2, nearer));
    const front = piece.start - Math.round(REACH * perRadian); // the front piece's first column, from the front
    for (let column = 0; column < width; column++) {
        // Columns from the start of the front piece, going round.
        const at = (((column - front) % width) + width) % width;
        const inFront = at < piece.width;
        const along = inFront ? at : ((at - piece.width) / rest) * copies;
        const u = inFront ? at : (along - Math.floor(along)) * piece.width; // columns into this copy
        // In the front piece the photo's own light is kept, giving way to the evened light towards its joins.
        const own = inFront ? 1 - ease(Math.min(TRUE_FRONT, fade * 0.4), fade, Math.abs(angleOf(piece.start + u))) : 0;

        for (let y = 0; y < height; y++) {
            const i = (y * width + column) * 4;
            // Near a join: before its cut it is the end of one copy, after it the beginning of the next.
            let other = null;
            let share = 0;
            if (u < lap) {
                share = 1 - ease(-FEATHER, FEATHER, u - cut[y]);
                other = u + piece.width;
            } else if (u > piece.width - lap) {
                share = ease(-FEATHER, FEATHER, u - piece.width - cut[y]);
                other = u - piece.width;
            }
            for (let c = 0; c < 3; c++) {
                const read = (source, x) => {
                    const sx = clamp(piece.start + x, 0, columns - 1.001);
                    const x0 = Math.floor(sx);
                    const k = (y * columns + x0) * 3 + c;
                    return source[k] + (source[k + 3] - source[k]) * (sx - x0);
                };
                let value = read(even, u);
                if (own > 0) value += (read(strip, u) - value) * own;
                if (share > 0) value += (read(even, other) - value) * share;
                data[i + c] = value;
            }
            data[i + 3] = 255;
        }
    }

    return { data, width, height };
}

/** Whether the cake's side is one color left of the front and clearly another right of it (light alone changes no tint). */
function twoSided(photo, fit) {
    const tint = (from, to) => {
        const [reds, blues] = [[], []];
        const pixel = [0, 0, 0];
        for (let i = 0; i < 24; i++) {
            const u = from + ((to - from) * i) / 23;
            const lift = 1 - Math.sqrt(1 - u * u);
            for (let j = 0; j < 24; j++) {
                const t = 0.15 + (0.7 * j) / 23;
                const y = (fit.top - fit.top_curve * lift) * (1 - t) + (fit.bottom - fit.bottom_curve * lift) * t;
                sample(photo, (fit.x + fit.r * u) * photo.width, y * photo.height, pixel, 0);
                reds.push(pixel[0] - pixel[1]);
                blues.push(pixel[1] - pixel[2]);
            }
        }
        return [median(reds), median(blues)];
    };
    const [left, right] = [tint(-0.75, -0.1), tint(0.1, 0.75)];
    // The lit side of a cake in one color shows the same tint, only stronger.
    const gain = clamp((left[0] * right[0] + left[1] * right[1]) / Math.max(1, left[0] ** 2 + left[1] ** 2), 0.5, 2);
    return Math.abs(left[0] * gain - right[0]) + Math.abs(left[1] * gain - right[1]) > 40
        && Math.abs(left[0] - right[0]) + Math.abs(left[1] - right[1]) > 40;
}

/** The side of a two-colored cake: each half as photographed, and mirrored round the back, so it stays under its own half of the top. */
function foldSide(photo, fit, width, height) {
    const data = new Uint8ClampedArray(width * height * 4);
    const pixel = [0, 0, 0];
    const lens = lensOf(photo, fit);
    for (let x = 0; x < width; x++) {
        const angle = ((x + 0.5) / width) * Math.PI * 2;
        const round = Math.asin(Math.min(1, Math.abs(Math.sin(angle)))); // from the front, or from the back
        // Past FOLD the photo is too foreshortened to stretch over the rest: it is read back towards the front again.
        const phi = round <= FOLD ? round : 2 * FOLD - round;
        const across = lens.across(phi);
        const lift = 1 - Math.sqrt(1 - across * across);
        const top = fit.top - fit.top_curve * lift;
        const bottom = fit.bottom - fit.bottom_curve * lift;
        const px = (fit.x + Math.sign(Math.sin(angle)) * fit.r * across) * photo.width - 0.5;
        for (let y = 0; y < height; y++) {
            sample(photo, px, (top + (bottom - top) * ((y + 0.5) / height)) * photo.height - 0.5, pixel, 0);
            data.set([pixel[0], pixel[1], pixel[2], 255], (y * width + x) * 4);
        }
    }

    return { data, width, height };
}

/** The strip with the slow change of light across it taken out, so its two ends meet in the same tone. */
function evenLight(strip, columns, height, perRadian) {
    const reach = Math.round(0.3 * perRadian);
    const out = new Float32Array(strip.length);
    for (let c = 0; c < 3; c++) {
        const means = new Float64Array(columns);
        for (let x = 0; x < columns; x++) {
            for (let y = 0; y < height; y++) means[x] += strip[(y * columns + x) * 3 + c];
            means[x] /= height;
        }
        // Smoothed twice: wide enough that a drip or a rosette doesn't count as light.
        let slow = means;
        for (let pass = 0; pass < 2; pass++) {
            const before = slow;
            slow = before.map((_, x) => {
                let sum = 0;
                let count = 0;
                for (let k = Math.max(0, x - reach); k <= Math.min(columns - 1, x + reach); k++) {
                    sum += before[k];
                    count++;
                }
                return sum / count;
            });
        }
        // Evened to the tone at the front, which is shown as photographed.
        const base = slow[columns >> 1];
        for (let x = 0; x < columns; x++) {
            const gain = clamp(base / Math.max(1, slow[x]), 0.65, 1.5);
            for (let y = 0; y < height; y++) out[(y * columns + x) * 3 + c] = strip[(y * columns + x) * 3 + c] * gain;
        }
    }
    return out;
}

/** The piece of the strip ({ start, width } in columns, the front inside it) whose two ends look most alike. */
function findRepeat(strip, columns, height, perRadian) {
    const step = Math.max(1, Math.round(perRadian / 90));
    const rowStep = Math.max(1, Math.round(height / 48));
    const lap = Math.round((OVERLAP * perRadian) / 2);
    const middle = columns / 2;
    let best = null;
    let whole = null; // the widest piece with the front in its middle
    for (let width = Math.round(REPEAT.min * perRadian); width <= REPEAT.max * perRadian; width += step) {
        const rest = Math.PI * 2 * perRadian - width;
        const stretch = Math.abs(rest / (Math.max(1, Math.round(rest / width)) * width) - 1);
        if (stretch > MAX_STRETCH) continue;
        for (let start = lap; start + width + lap < columns; start += step) {
            if (start > middle - 0.45 * perRadian || start + width < middle + 0.45 * perRadian) continue;
            let off = 0;
            let count = 0;
            for (let x = -lap; x <= lap; x += step) {
                for (let y = 0; y < height; y += rowStep) {
                    const a = (y * columns + start + x) * 3;
                    const b = a + width * 3;
                    off += Math.abs(strip[a] - strip[b]) + Math.abs(strip[a + 1] - strip[b + 1]) + Math.abs(strip[a + 2] - strip[b + 2]);
                    count += 3;
                }
            }
            // Between matches about as good: the wider piece (the repeat shows less), and the less stretched one.
            const score = (off / count + 2) * (1 + stretch) * (1 + 0.25 * (REPEAT.max - width / perRadian));
            const piece = { start, width, score, off: off / count };
            if (!best || score < best.score) best = piece;
            if (Math.abs(start + width / 2 - middle) <= step && (!whole || width > whole.width)) whole = piece;
        }
    }
    return whole && best.off > ONCE.differ && whole.off < best.off * ONCE.worse ? whole : best;
}

/**
 * Brings the two ends of the piece to the same tone, row by row (in place): half of what they differ by is taken off
 * the one and given to the other, fading out towards the piece's middle, so a join shows no patch of other light.
 */
function levelEnds(strip, columns, height, piece, lap) {
    const reach = piece.width / 2;
    const spread = Math.max(2, Math.round(height * 0.06));
    for (let c = 0; c < 3; c++) {
        // The middle of the differences: a drip in only one of the ends doesn't count.
        const rows = Array.from({ length: height }, (_, y) => {
            const off = [];
            for (let x = -lap; x <= lap; x++) {
                const a = (y * columns + piece.start + x) * 3 + c;
                off.push(strip[a + piece.width * 3] - strip[a]);
            }
            return clamp(median(off), -60, 60);
        });
        for (let y = 0; y < height; y++) {
            const around = rows.slice(Math.max(0, y - spread), y + spread + 1);
            const half = around.reduce((sum, value) => sum + value, 0) / around.length / 2;
            for (let x = 0; x < columns; x++) {
                const u = x - piece.start;
                const share = (1 - ease(lap, reach, u)) - (1 - ease(lap, reach, piece.width - u));
                strip[(y * columns + x) * 3 + c] += half * share;
            }
        }
    }
}

/** For every row, how far from the join (in columns, within the overlap) to change over: the path that shows least. */
function findCut(strip, columns, height, piece, lap) {
    const span = lap * 2 - FEATHER * 2; // kept off the overlap's ends, so the soft edge fits inside it
    const first = -lap + FEATHER;
    const cost = new Float32Array(span * height);
    const difference = (x, y) => {
        const a = (y * columns + piece.start + first + x) * 3;
        const b = a + piece.width * 3;
        return Math.abs(strip[a] - strip[b]) + Math.abs(strip[a + 1] - strip[b + 1]) + Math.abs(strip[a + 2] - strip[b + 2]);
    };
    for (let y = 0; y < height; y++) {
        for (let x = 0; x < span; x++) {
            let before = 0;
            if (y > 0) {
                before = cost[(y - 1) * span + x];
                if (x > 0) before = Math.min(before, cost[(y - 1) * span + x - 1]);
                if (x < span - 1) before = Math.min(before, cost[(y - 1) * span + x + 1]);
            }
            cost[y * span + x] = difference(x, y) + before;
        }
    }
    const cut = new Float32Array(height);
    let x = 0;
    for (let k = 1; k < span; k++) if (cost[(height - 1) * span + k] < cost[(height - 1) * span + x]) x = k;
    for (let y = height - 1; y >= 0; y--) {
        if (y < height - 1) {
            const row = y * span;
            let next = x;
            if (x > 0 && cost[row + x - 1] < cost[row + next]) next = x - 1;
            if (x < span - 1 && cost[row + x + 1] < cost[row + next]) next = x + 1;
            x = next;
        }
        cut[y] = first + x;
    }
    return cut;
}

/**
 * The colors of a design's top, read ring by ring from the middle out of its (squashed) view in the photo.
 * isTopping(r, g, b): colors that belong to the toppings, left out; toppings: [{ count, ring, size, angle, tall }] (tall:
 * height per width), so what they stand in front of is left out too. Returns { rings: [[r, g, b], ...] (middle first),
 * middle: [r, g, b], share } (share: how much of the top is the plain color of its ring; low is a pattern; seen: how much of it shows between the
 * toppings; base: its commonest color in front, where the least stands before it).
 */
export function readTop(photo, fit, isTopping = () => false, toppings = []) {
    const count = 24;
    const rings = Array.from({ length: count }, () => [[], [], []]);
    const points = [];
    const cx = fit.x * photo.width;
    const cy = (fit.top - fit.top_curve) * photo.height;
    const rx = fit.r * photo.width;
    const ry = Math.max(1, fit.top_curve * photo.height);
    // The box each topping covers in the photo, in radiuses from the top's middle.
    const boxes = toppings.flatMap(({ count: total, ring, size, angle, tall }) => Array.from({ length: Math.max(1, total) }, (_, k) => {
        const around = (angle * Math.PI) / 180 + (k / Math.max(1, total)) * Math.PI * 2;
        const x = Math.sin(around) * ring;
        const y = (Math.cos(around) * ring * ry) / rx;
        return [x - size * 0.55, x + size * 0.55, y - size * tall, y + (size * 0.55 * ry) / rx];
    }));
    const hidden = (x, y) => boxes.some(([left, right, top, bottom]) => x > left && x < right && y > top && y < bottom);
    for (let y = Math.max(0, Math.ceil(cy - ry)); y <= Math.min(photo.height - 1, cy + ry); y++) {
        for (let x = Math.max(0, Math.ceil(cx - rx)); x <= Math.min(photo.width - 1, cx + rx); x++) {
            const out = Math.hypot((x - cx) / rx, (y - cy) / ry);
            if (out >= 0.97) continue; // the very edge is mixed with the background behind it
            const i = (y * photo.width + x) * 4;
            const [r, g, b] = [photo.data[i], photo.data[i + 1], photo.data[i + 2]];
            if (isTopping(r, g, b) || hidden((x - cx) / rx, (y - cy) / rx)) continue;
            const ring = Math.floor((out / 0.97) * count);
            rings[ring][0].push(r);
            rings[ring][1].push(g);
            rings[ring][2].push(b);
            points.push([ring, r, g, b, y > cy]);
        }
    }
    if (points.length < 50) return null;

    // A ring is read when enough of it shows (a stray pixel between toppings is no color to go by).
    const enough = (k) => Math.max(6, (Math.PI * rx * ry * 0.03 * (2 * k + 1)) / (count * count));
    const colors = rings.map((channels, k) => (channels[0].length >= enough(k) ? channels.map((values) => median([...values])) : null));
    // A ring hidden by toppings takes the color of the nearest one that shows.
    const filled = colors.map((color, k) => {
        for (let d = 0; !color && d < count; d++) color = colors[k - d] ?? colors[k + d] ?? null;
        return color;
    });
    const smooth = filled.map((_, k) => [0, 1, 2].map((c) => {
        const [a, b, d] = [filled[Math.max(0, k - 1)][c], filled[k][c], filled[Math.min(count - 1, k + 1)][c]];
        return (a + b * 2 + d) / 4;
    }));
    const near = points.filter(([ring, r, g, b]) => Math.hypot(r - filled[ring][0], g - filled[ring][1], b - filled[ring][2]) < PLAIN_SPREAD).length;
    const inner = points.filter(([ring]) => ring < count / 2);
    const source = inner.length >= 20 ? inner : points;

    return {
        rings: smooth,
        middle: [1, 2, 3].map((c) => median(source.map((point) => point[c]))),
        share: near / points.length,
        seen: points.length / (Math.PI * rx * ry),
        base: commonest(points.filter((point) => point[4])) ?? commonest(points),
    };
}

/** The commonest color of points ([ring, r, g, b]), or null without any. */
function commonest(points) {
    const bins = new Map();
    points.forEach(([, r, g, b]) => {
        const key = ((r >> 5) << 6) | ((g >> 5) << 3) | (b >> 5);
        if (!bins.has(key)) bins.set(key, []);
        bins.get(key).push([r, g, b]);
    });
    let most = null;
    bins.forEach((list) => { if (!most || list.length > most.length) most = list; });

    return most && [0, 1, 2].map((c) => median(most.map((color) => color[c])));
}

/** A plain top seen from straight above, size x size, filling the circle to the picture's edges. */
export function paintTop(rings, size = 512) {
    const data = new Uint8ClampedArray(size * size * 4);
    for (let y = 0; y < size; y++) {
        for (let x = 0; x < size; x++) {
            const out = Math.hypot(x - size / 2, y - size / 2) / (size / 2);
            const at = clamp(out * rings.length - 0.5, 0, rings.length - 1);
            const a = rings[Math.floor(at)];
            const b = rings[Math.min(rings.length - 1, Math.floor(at) + 1)];
            const t = at - Math.floor(at);
            // A trace of grain, so it doesn't look like plastic.
            const grain = (Math.abs(Math.sin(x * 12.9898 + y * 78.233) * 43758.5453) % 1 - 0.5) * 5;
            const i = (y * size + x) * 4;
            for (let c = 0; c < 3; c++) data[i + c] = a[c] + (b[c] - a[c]) * t + grain;
            data[i + 3] = 255;
        }
    }
    return { data, width: size, height: size };
}

/** Fills a picture's see-through parts with one color (in place). Returns whether there were any. */
export function fillClear({ data }, [r, g, b]) {
    let any = false;
    for (let i = 0; i < data.length; i += 4) {
        const alpha = data[i + 3] / 255;
        if (alpha === 1) continue;
        any = true;
        data[i] = data[i] * alpha + r * (1 - alpha);
        data[i + 1] = data[i + 1] * alpha + g * (1 - alpha);
        data[i + 2] = data[i + 2] * alpha + b * (1 - alpha);
        data[i + 3] = 255;
    }
    return any;
}
