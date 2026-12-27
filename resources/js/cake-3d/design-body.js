/**
 * The shape of a design cake: its side with raised piping round the foot (and round the top edge), a rounded top edge
 * and a top whose toppings stand up. The piping is found in the unrolled side (findPiping()) and keeps wearing the
 * photo; only the surface under it is raised.
 */
import * as THREE from 'three';

export const EDGE_ROUND = 0.055; // how far the top edge of a design is rounded, as a share of the radius
export const PIPING = { depth: 0.55, most: 0.085, detail: 0.22 }; // how far piping stands out (share of its height, and at most, as a share of the radius) and how much its light and dark parts rise and sink
export const TOP_RELIEF = { height: 0.13, width: 0.13, detail: 0.16 }; // toppings cut out in a top photo: how high they stand, how far in from their outline they reach it (shares of the radius), and their ridges
const AROUND = 512; // points round the cake: enough for a dozen per piped shell
const BANDS = 20; // the side is searched for piping in this many bands
const PIPED = { foot: 0.7, footEdge: 0.5, top: 0.48, topEdge: 0.43 }; // how regular a band must be to be piping (its best), and to still belong to it

const clamp = (value, low, high) => Math.min(high, Math.max(low, value));
const ease = (a, b, x) => {
    const t = clamp((x - a) / (b - a), 0, 1);
    return t * t * (3 - 2 * t);
};

/** The brightness of a picture, boxed down to width x height. */
function lightness({ data, width: w, height: h }, width, height) {
    const out = new Float32Array(width * height);
    for (let y = 0; y < height; y++) {
        const y0 = Math.floor((y * h) / height);
        const y1 = Math.max(y0 + 1, Math.floor(((y + 1) * h) / height));
        for (let x = 0; x < width; x++) {
            const x0 = Math.floor((x * w) / width);
            const x1 = Math.max(x0 + 1, Math.floor(((x + 1) * w) / width));
            let sum = 0;
            for (let sy = y0; sy < y1; sy++) {
                for (let sx = x0; sx < x1; sx++) {
                    const i = (sy * w + sx) * 4;
                    sum += data[i] * 0.299 + data[i + 1] * 0.587 + data[i + 2] * 0.114;
                }
            }
            out[y * width + x] = sum / ((y1 - y0) * (x1 - x0));
        }
    }
    return out;
}

/** Each row less its own slow change (reach: columns either side), going round. */
function ridges(light, width, height, reach) {
    const out = new Float32Array(light.length);
    for (let y = 0; y < height; y++) {
        const row = y * width;
        let sum = 0;
        for (let k = -reach; k <= reach; k++) sum += light[row + ((k + width) % width)];
        for (let x = 0; x < width; x++) {
            out[row + x] = light[row + x] - sum / (reach * 2 + 1);
            sum += light[row + ((x + reach + 1) % width)] - light[row + ((x - reach + width) % width)];
        }
    }
    return out;
}

/**
 * Where a design's side is piped, from its unrolled picture: { foot, top }, each null or [from, to] as shares of the
 * side's height from its top. Piping is a band that repeats itself every few degrees: round the foot, down to the
 * plate; round the top edge, a short band that ends abruptly (drips repeat too, but run on down the side).
 */
export function findPiping(side) {
    const width = 1280;
    const rows = 8;
    const high = ridges(lightness(side, width, BANDS * rows), width, BANDS * rows, 40);
    const regular = [];
    const contrast = [];
    for (let band = 0; band < BANDS; band++) {
        const start = band * rows * width;
        let power = 0;
        for (let i = start; i < start + rows * width; i++) power += high[i] * high[i];
        // How well the band matches itself moved round by 0.04 to 0.35 radians, over how badly in between.
        let lowest = 1;
        let best = 0;
        for (let lag = 8; lag <= 72 && power; lag++) {
            let match = 0;
            for (let y = 0; y < rows; y++) {
                for (let x = 0; x < width; x += 2) match += high[start + y * width + x] * high[start + y * width + ((x + lag) % width)];
            }
            match = (match * 2) / power;
            lowest = Math.min(lowest, match);
            best = Math.max(best, match - lowest);
        }
        regular.push(best);
        contrast.push(Math.sqrt(power / (rows * width)));
    }

    // A band's true edges, row by row: where its pattern is at least about as strong as is usual in it (share).
    const strength = Array.from({ length: BANDS * rows }, (_, y) => {
        let power = 0;
        for (let i = y * width; i < (y + 1) * width; i++) power += high[i] * high[i];
        return Math.sqrt(power / width);
    });
    const trimmed = (from, to, share) => {
        const inside = strength.slice(from * rows, to * rows);
        const enough = [...inside].sort((a, b) => a - b)[inside.length >> 1] * share;
        const first = inside.findIndex((value) => value >= enough);
        const last = inside.findLastIndex((value) => value >= enough);
        return [(from * rows + first) / (BANDS * rows), (from * rows + last + 1) / (BANDS * rows)];
    };

    let foot = null;
    const low = Math.round(BANDS * 0.6);
    let peak = low;
    for (let k = low; k < BANDS; k++) if (regular[k] > regular[peak]) peak = k;
    if (regular[peak] >= PIPED.foot && contrast[peak] > 3) {
        let from = peak;
        while (from > low - 1 && regular[from - 1] >= PIPED.footEdge && contrast[from - 1] > contrast[peak] * 0.2) from--;
        foot = [trimmed(from, BANDS, 0.75)[0], 1];
    }

    let top = null;
    const upper = Math.round(BANDS * 0.3);
    peak = 0;
    for (let k = 0; k < upper; k++) if (regular[k] > regular[peak]) peak = k;
    if (regular[peak] >= PIPED.top && contrast[peak] > 3) {
        let from = peak;
        let to = peak;
        while (from > 0 && regular[from - 1] >= PIPED.topEdge) from--;
        while (to < BANDS - 1 && regular[to + 1] >= PIPED.topEdge) to++;
        const strongest = Math.max(...contrast.slice(from, to + 1));
        const below = contrast.slice(to + 1, to + 4);
        if (to - from < BANDS * 0.25 && Math.min(...below) < strongest * 0.5 && below[0] < strongest * 0.75) {
            if (below[0] >= strongest * 0.5) to++; // its lower half band still belongs to it
            top = trimmed(from, to + 1, 0.8);
        }
    }

    return { foot, top };
}

/** The light and dark of a picture as -1 to 1, read at (u, v) shares (v down): what stands out and what lies in shade. */
function reliefOf(picture, width, height, reach) {
    const high = ridges(lightness(picture, width, height), width, height, reach);
    let power = 0;
    for (const value of high) power += value * value;
    const scale = 1 / Math.max(4, Math.sqrt(power / high.length) * 1.6);

    return (u, v) => {
        const x = (((u % 1) + 1) % 1) * width;
        const x0 = Math.floor(x) % width;
        const x1 = (x0 + 1) % width;
        const y = clamp(v * height - 0.5, 0, height - 1.001);
        const y0 = Math.floor(y);
        const [fx, fy] = [x - Math.floor(x), y - y0];
        const at = (px, py) => high[py * width + px];
        const value = (at(x0, y0) * (1 - fx) + at(x1, y0) * fx) * (1 - fy) + (at(x0, y0 + 1) * (1 - fx) + at(x1, y0 + 1) * fx) * fy;
        return clamp(value * scale, -1, 1);
    };
}

/**
 * How far the toppings in a cut-out top photo stand up: (x, z) shares of the radius => share of the radius. The clear
 * parts lie flat; the rest rises from its outline to a dome. Null when the top has no clear parts to tell them by. pixels: the photo; uvAt(x, z): its texture coordinates.
 */
export function topRelief(pixels, uvAt) {
    const size = 256;
    const step = 2 / size;
    const at = (x, z) => {
        const [u, v] = uvAt(x, z);
        const px = clamp(Math.floor(u * pixels.width), 0, pixels.width - 1);
        const py = clamp(Math.floor((1 - v) * pixels.height), 0, pixels.height - 1);
        return (py * pixels.width + px) * 4;
    };
    // How far in from the nearest clear spot each point is, in two sweeps.
    const far = new Float32Array(size * size);
    const light = new Float32Array(size * size);
    for (let j = 0; j < size; j++) {
        for (let i = 0; i < size; i++) {
            const [x, z] = [(i + 0.5) * step - 1, (j + 0.5) * step - 1];
            const k = at(x, z);
            far[j * size + i] = Math.hypot(x, z) < 0.985 && pixels.data[k + 3] > 128 ? 9 : 0;
            light[j * size + i] = pixels.data[k] * 0.299 + pixels.data[k + 1] * 0.587 + pixels.data[k + 2] * 0.114;
        }
    }
    let inside = 0;
    let clear = 0;
    far.forEach((value, k) => {
        if (Math.hypot(((k % size) + 0.5) * step - 1, (Math.floor(k / size) + 0.5) * step - 1) > 0.85) return;
        inside++;
        if (!value) clear++;
    });
    if (clear < inside * 0.08) return null;

    const sweep = (order, sides) => order.forEach((j) => order.forEach((i) => {
        const k = j * size + i;
        sides.forEach(([dx, dy, d]) => {
            const [a, b] = [i + dx, j + dy];
            const near = a < 0 || b < 0 || a >= size || b >= size ? 0 : far[b * size + a];
            far[k] = Math.min(far[k], near + d * step);
        });
    }));
    const forward = Array.from({ length: size }, (_, k) => k);
    sweep(forward, [[-1, 0, 1], [0, -1, 1], [-1, -1, 1.414], [1, -1, 1.414]]);
    sweep([...forward].reverse(), [[1, 0, 1], [0, 1, 1], [1, 1, 1.414], [-1, 1, 1.414]]);

    const blur = (from, reach) => {
        let out = from;
        for (const [dx, dy] of [[1, 0], [0, 1]]) {
            const before = out;
            out = new Float32Array(size * size);
            for (let j = 0; j < size; j++) {
                for (let i = 0; i < size; i++) {
                    let sum = 0;
                    for (let d = -reach; d <= reach; d++) sum += before[clamp(j + d * dy, 0, size - 1) * size + clamp(i + d * dx, 0, size - 1)];
                    out[j * size + i] = sum / (reach * 2 + 1);
                }
            }
        }
        return out;
    };
    const slow = blur(light, 7);
    const heights = blur(far.map((distance, k) => {
        const t = Math.min(1, distance / TOP_RELIEF.width);
        const dome = Math.sqrt(1 - (1 - t) ** 2);
        return TOP_RELIEF.height * dome * (1 + TOP_RELIEF.detail * clamp((light[k] - slow[k]) / 30, -1, 1));
    }), 1);

    return (x, z) => {
        const i = clamp((x + 1) / step - 0.5, 0, size - 1.001);
        const j = clamp((z + 1) / step - 0.5, 0, size - 1.001);
        const [i0, j0] = [Math.floor(i), Math.floor(j)];
        const [fi, fj] = [i - i0, j - j0];
        const k = j0 * size + i0;
        return (heights[k] * (1 - fi) + heights[k + 1] * fi) * (1 - fj) + (heights[k + size] * (1 - fi) + heights[k + size + 1] * fi) * fj;
    };
}

/**
 * The whole cake as one surface. side: the unrolled side's pixels; piping: findPiping(); topUv(x, z): the top
 * picture's coordinates for a point on the top (shares of the radius); relief: topRelief() or null.
 * raised: photoTop() (photo-top.js) instead of topUv and relief: the top as the photo shows it, toppings standing up.
 * Each point has uv (the side's picture), uv1 (the top's; with raised instead spot: where it is, in shares of the radius
 * from the top's middle, middle: its topping's, and whether it is on one, bare: look()'s bare and turned, and tile: its topping's own picture) and onTop (0 wears the side, 1 the top, between: blended).
 * Returns { geometry, topY } (topY: where the flat top is; a piped top edge stands above it).
 */
export function designBody({ radius, height, side, piping, topUv, relief = null, raised = null }) {
    const detail = reliefOf(side, 1024, 128, 32);
    const { foot, top } = piping;
    const outBy = (band) => Math.min(PIPING.most * radius, (band[1] - band[0]) * height * PIPING.depth);

    // The outline from the plate up and in to the middle: [out from the middle, height, v on the side (down), onTop, how much the piping's detail shows].
    const outline = [];
    const wall = top ? top[1] : (raised ? EDGE_ROUND * 0.6 : EDGE_ROUND) * radius / height; // where the straight side ends (share from the top)
    const footOut = foot ? outBy(foot) : 0;
    const footRows = foot ? 26 : 0;
    for (let k = 0; k < footRows; k++) {
        const v = 1 - (k / footRows) * (1 - foot[0]);
        const s = (1 - v) / (1 - foot[0]); // 0 on the plate, 1 at the band's upper edge
        // Rounded: a little tucked in at the plate, widest a third up, back to the side at its upper edge.
        const bulge = s < 0.35 ? 0.72 + 0.28 * Math.sin((s / 0.35) * (Math.PI / 2)) : Math.sqrt(Math.max(0, 1 - ((s - 0.35) / 0.65) ** 2));
        outline.push([radius + footOut * bulge, (1 - v) * height, v, 0, footOut * bulge]);
    }
    const lower = foot ? foot[0] : 1;
    for (let k = 0; k <= 10; k++) {
        const v = lower + (wall - lower) * (k / 10);
        outline.push([radius, (1 - v) * height, v, 0, 0]);
    }

    let topY = height;
    let inner; // where the flat top begins
    if (top) {
        // A bead of piping on the edge: the photo's band over its outer half, the same band again over its inner half.
        const [from, to] = top;
        const bead = ((to - from) * height) / 2;
        const out = outBy(top);
        const inward = Math.max(bead, out) * 1.5;
        const middle = (1 - (from + to) / 2) * height;
        topY = middle;
        inner = radius - inward;
        for (let k = 1; k <= 28; k++) {
            const a = (k / 28) * Math.PI * 1.5 - Math.PI / 2; // from under the bead, out, over its top, to its inner foot
            const across = Math.cos(a);
            const x = a < Math.PI / 2 ? radius + out * across : radius + inward * across;
            const v = a < Math.PI / 2 ? (from + to) / 2 - (Math.sin(a) * (to - from)) / 2 : from + (1 - Math.sin(a)) * (to - from) * 0.5;
            outline.push([x, middle + bead * Math.sin(a), v, 0, out * 0.8 * (a < Math.PI / 2 ? Math.max(across, Math.sin(a), 0) : Math.sin(a))]);
        }
    } else {
        const round = (raised ? EDGE_ROUND * 0.6 : EDGE_ROUND) * radius;
        inner = radius - round;
        for (let k = 1; k <= 12; k++) {
            const a = (k / 12) * (Math.PI / 2);
            const y = height - round + round * Math.sin(a);
            outline.push([inner + round * Math.cos(a), y, 1 - y / height, ease(0.45, 1, k / 12), 0]);
        }
    }

    const wallRows = outline.length;
    const topRows = raised ? 140 : relief ? 96 : 6;
    const liftAt = raised ? raised.heightAt : relief;
    for (let k = top ? 0 : 1; k <= topRows; k++) outline.push([inner * (1 - k / topRows), topY, 0, 1, 0]);

    const positions = [];
    const uvs = [];
    const topUvs = [];
    const onTop = [];
    const spots = [];
    const middles = [];
    const bare = [];
    const pictures = [];
    outline.forEach(([out, y, v, blend, piped], row) => {
        for (let i = 0; i <= AROUND; i++) {
            const u = i / AROUND;
            const theta = u * Math.PI * 2;
            const [sin, cos] = [Math.sin(theta), Math.cos(theta)];
            const more = piped ? piped * PIPING.detail * detail(u, v) : 0;
            const r = out + (row < wallRows ? more : 0);
            // Read just inside the picture's edge, which is mixed with the background.
            const share = Math.min(0.975, r / radius);
            const lift = liftAt && blend ? liftAt((sin * r) / radius, (cos * r) / radius) * radius * blend : 0;
            positions.push(sin * r, y + lift + (top && y > topY ? more : 0), cos * r);
            uvs.push(u, 1 - v);
            if (raised) {
                const [x, z] = [(sin * r) / radius, (cos * r) / radius];
                const seen = blend ? raised.look(sin * share, cos * share) : { middle: [0, 0], loose: 0, bare: 0, turned: 0, tile: [0, 0, 0] };
                spots.push(x, z, (y + lift - topY) / radius);
                middles.push(...seen.middle, seen.loose);
                bare.push(seen.bare, seen.turned);
                pictures.push(...seen.tile);
                topUvs.push(0, 0);
            } else {
                topUvs.push(...topUv(sin * share, cos * share));
            }
            onTop.push(blend);
        }
    });
    const indices = [];
    const across = AROUND + 1;
    for (let row = 0; row < outline.length - 1; row++) {
        for (let i = 0; i < AROUND; i++) {
            const a = row * across + i;
            indices.push(a, a + 1, a + across, a + 1, a + across + 1, a + across);
        }
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geometry.setAttribute('uv1', new THREE.Float32BufferAttribute(topUvs, 2));
    geometry.setAttribute('onTop', new THREE.Float32BufferAttribute(onTop, 1));
    if (raised) {
        geometry.setAttribute('spot', new THREE.Float32BufferAttribute(spots, 3));
        geometry.setAttribute('middle', new THREE.Float32BufferAttribute(middles, 3));
        geometry.setAttribute('bare', new THREE.Float32BufferAttribute(bare, 2));
        geometry.setAttribute('tile', new THREE.Float32BufferAttribute(pictures, 3));
    }
    geometry.setIndex(indices);
    geometry.computeVertexNormals();
    // The first and last columns are the same place: one normal for both, or the seam shows.
    const normal = geometry.attributes.normal;
    for (let row = 0; row < outline.length; row++) {
        const [a, b] = [row * across, row * across + AROUND];
        const [x, y, z] = [normal.getX(a) + normal.getX(b), normal.getY(a) + normal.getY(b), normal.getZ(a) + normal.getZ(b)];
        const length = Math.hypot(x, y, z) || 1;
        normal.setXYZ(a, x / length, y / length, z / length);
        normal.setXYZ(b, x / length, y / length, z / length);
    }

    return { geometry, topY };
}
