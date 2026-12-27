/**
 * Gives a topping cut out of a photo a body: the picture is its front half, as deep as it is wide at every spot (a
 * drop is round, a stalk a thin tube), and its back half is the front's mirror image, so it is whole from every side.
 */
import * as THREE from 'three';
import { depth, readAt } from './photo-top.js';

const CELLS = 120; // the picture's longer side is read this finely
const DEEPEST = 0.42; // how far a topping stands out to the front and to the back at most, as a share of its width
const FOOT = 0.3; // one of a ring is piped onto the cake: what ends this low in the picture (share of its height) keeps its full depth down there
const FACE = 1.7; // one of a ring wears its front (and back) this far round: its picture passes to its sides where it is this many times as far out as deep
const UNDER_SHADE = 0.16; // how much darker a topping is where it faces down or away

/** The body of a cut-out picture ({ data, width, height }, RGBA): 1 wide, its height in widths, its foot on y = 0, its front to z. Null for an empty picture. allRound: for one of a ring, seen from all sides: it wears the whole picture on its front, back and both sides, each the mirror image of the next. */
export function toppingBody({ data, width: w, height: h }, allRound = false) {
    const step = Math.max(w, h) / CELLS; // photo pixels to a cell
    // Two cells of nothing round the picture, and room below for what stands on the cake to go on.
    const below = Math.ceil(CELLS / 2);
    const [across, rows] = [Math.ceil(w / step), Math.ceil(h / step)];
    const width = across + 4;
    const height = rows + 4 + below;
    const inside = new Uint8Array(width * height);
    for (let j = 0; j < rows; j++) {
        for (let i = 0; i < across; i++) {
            const x = Math.min(w - 1, Math.floor((i + 0.5) * step));
            const y = Math.min(h - 1, Math.floor((j + 0.5) * step));
            inside[(j + 2) * width + i + 2] = data[(y * w + x) * 4 + 3] > 128 ? 1 : 0;
        }
    }
    const solid = inside.slice();
    for (let i = 0; allRound && i < width; i++) {
        let low = rows + 2;
        while (low > 0 && !inside[low * width + i]) low--;
        if (low > 2 + rows * (1 - FOOT)) for (let j = low; j < height; j++) solid[j * width + i] = 1;
    }

    // Balls along the middle of every part, each as large as the part is wide there: how far the front stands out, and which ball it is.
    const far = depth(solid, width, height);
    const out = new Float32Array(width * height);
    const ball = new Int32Array(width * height).fill(-1);
    for (let k = width; k < far.length - width; k++) {
        const reach = far[k];
        if (!reach || [k - 1, k + 1, k - width, k + width].some((q) => far[q] > reach + 0.7)) continue;
        const [ci, cj] = [k % width, Math.floor(k / width)];
        const cells = Math.ceil(reach);
        for (let j = Math.max(0, cj - cells); j <= Math.min(height - 1, cj + cells); j++) {
            for (let i = Math.max(0, ci - cells); i <= Math.min(width - 1, ci + cells); i++) {
                const left = reach * reach - (i - ci) ** 2 - (j - cj) ** 2;
                const at = j * width + i;
                if (left > 0 && inside[at] && Math.sqrt(left) > out[at]) {
                    out[at] = Math.sqrt(left);
                    ball[at] = k;
                }
            }
        }
    }
    const most = out.reduce((a, b) => Math.max(a, b), 0);
    if (!most) return null;
    const flat = Math.min(1, (DEEPEST * across) / most);

    // The middle of the part each cell is in, in its row.
    const center = new Float32Array(width * height);
    for (let k = 0; k < inside.length; k++) {
        if (!inside[k] || inside[k - 1]) continue;
        let end = k;
        while (inside[end + 1]) end++;
        center.fill(((k + end) / 2) % width, k, end + 1);
    }

    const around = [-1, 1, -width, width, -width - 1, -width + 1, width - 1, width + 1];
    const index = new Int32Array(width * height).fill(-1);
    // Evened out, or where one ball ends and the next begins shows as a step.
    const even = (values, times) => {
        let now = values;
        for (let time = 0; time < times; time++) {
            now = now.map((value, k) => {
                if (!inside[k]) return value;
                const beside = around.filter((d) => inside[k + d]);
                return beside.reduce((sum, d) => sum + now[k + d], value * 2) / (beside.length + 2);
            });
        }
        return now;
    };
    const stands = even(out, 3);
    const steady = even(center, 3);
    // Read a little further in than it is towards the outline, so turned sideways it shows no stretched edge.
    const pulls = [0, 1].map((axis) => even(Float32Array.from(out, (_, k) => {
        if (ball[k] < 0) return 0;
        const [dx, dy] = [(k % width) - (ball[k] % width), Math.floor(k / width) - Math.floor(ball[k] / width)];
        const share = Math.min(1, Math.hypot(dx, dy) / far[ball[k]]);
        return share > 0 ? (axis ? dy : dx) * (readAt(share) / share - 1) : 0;
    }), 4));
    const [front, frontUvs, backUvs] = [[], [], []];
    for (let k = width + 1; k < inside.length - width - 1; k++) {
        const [i, j] = [k % width, Math.floor(k / width)];
        const beside = around.filter((d) => inside[k + d]);
        if (!inside[k] && !beside.length) continue;
        let [x, y, z] = [i, j, 0];
        let from = k;
        if (inside[k]) {
            z = stands[k] * flat;
        } else {
            // Just outside: drawn in onto the outline, where front and back meet.
            x += beside.reduce((sum, d) => sum + ((k + d) % width) - i, 0) / beside.length / 2;
            y += beside.reduce((sum, d) => sum + Math.floor((k + d) / width) - j, 0) / beside.length / 2;
            from = k + beside.reduce((best, d) => (far[k + d] > far[k + best] ? d : best), beside[0]);
        }
        const uv = (px, py) => [(px - 1.5) * step / w, 1 - (py - 1.5) * step / h];
        const side = x - steady[from];
        if (allRound && Math.abs(side) > z * FACE) {
            // On a side, whose own front is where z is 0: the front's half towards the viewer, the back's behind.
            const read = (side > 0 ? z : -z) * FACE;
            frontUvs.push(...uv(steady[from] + read, y + pulls[1][from]));
            backUvs.push(...uv(steady[from] - read, y + pulls[1][from]));
        } else {
            const read = uv(x + (allRound ? 0 : pulls[0][from]), y + pulls[1][from]);
            frontUvs.push(...read);
            backUvs.push(...(allRound ? uv(steady[from] - side, y + pulls[1][from]) : read));
        }
        index[k] = front.length / 3;
        front.push((x - 1.5) / across - 0.5, (rows + 2 - y - 0.5) / across, z / across);
    }

    const count = front.length / 3;
    const positions = [...front, ...front.map((value, i) => (i % 3 === 2 ? -value : value))];
    const indices = [];
    const face = (a, b, c) => {
        if (!inside[a] && !inside[b] && !inside[c]) return;
        const [p, q, r] = [index[a], index[b], index[c]];
        indices.push(p, q, r, p + count, r + count, q + count);
    };
    for (let k = 0; k < inside.length - width - 1; k++) {
        if (k % width === width - 1) continue;
        const [a, b, c, d] = [k, k + 1, k + width, k + width + 1];
        if (index[b] < 0 || index[c] < 0) {
            if (index[a] < 0 || index[d] < 0) continue;
            if (index[c] >= 0) face(a, c, d);
            if (index[b] >= 0) face(a, d, b);
            continue;
        }
        if (index[a] >= 0) face(a, c, b);
        if (index[d] >= 0) face(b, c, d);
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setAttribute('uv', new THREE.Float32BufferAttribute([...frontUvs, ...backUvs], 2));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();
    // The photo has its own light: only a little shade is added, so the shape can be seen as it turns.
    const { normal } = geometry.attributes;
    const shades = [];
    for (let k = 0; k < normal.count; k++) {
        const shade = 1 - UNDER_SHADE * Math.min(1, Math.max(0, 0.6 - 0.6 * Math.abs(normal.getZ(k)) - normal.getY(k) * 0.5));
        shades.push(shade, shade, shade);
    }
    geometry.setAttribute('color', new THREE.Float32BufferAttribute(shades, 3));

    return geometry;
}

/** The cut-out with its own colors run out over its soft edge and the clear part beside it (in place), so no pale outline shows on its body. */
export function runOut(pixels) {
    const { data, width, height } = pixels;
    const sure = new Uint8Array(width * height);
    for (let k = 0; k < sure.length; k++) sure[k] = data[k * 4 + 3] > 230 ? 1 : 0;
    // The outermost pixels are mixed with what was behind: they take the color further in, but for parts too thin to have one.
    const far = depth(sure, width, height);
    const core = depth(Uint8Array.from(far, (value) => (value > 4 ? 0 : 1)), width, height);
    const before = data.slice();
    for (let k = 0; k < sure.length; k++) {
        if (!sure[k] || far[k] > 2.5) continue;
        if (core[k] <= 5) {
            sure[k] = 0;
            continue;
        }
        // A thin part (a stalk) takes the color of its middle.
        let best = k;
        for (let y = -3; y <= 3; y++) {
            for (let x = -3; x <= 3; x++) {
                const q = k + y * width + x;
                if (q >= 0 && q < sure.length && far[q] > far[best]) best = q;
            }
        }
        for (let c = 0; c < 3; c++) data[k * 4 + c] = before[best * 4 + c];
    }
    for (let turn = 0; turn < 8; turn++) {
        const found = [];
        for (let k = width + 1; k < sure.length - width - 1; k++) {
            if (sure[k]) continue;
            const beside = [k - 1, k + 1, k - width, k + width].filter((q) => sure[q]);
            if (!beside.length) continue;
            for (let c = 0; c < 3; c++) data[k * 4 + c] = beside.reduce((sum, q) => sum + data[q * 4 + c], 0) / beside.length;
            found.push(k);
        }
        found.forEach((k) => { sure[k] = 1; });
    }
    for (let k = 3; k < data.length; k += 4) data[k] = 255;

    return pixels;
}
