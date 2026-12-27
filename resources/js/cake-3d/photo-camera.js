/**
 * The camera a design's photo was taken with, worked out from the photo itself: one model for reading the photo and
 * for showing the cake, so the front of the 3D cake falls exactly on the photo. A round cake gives its camera away:
 * its top is a circle, and how flat its ellipse looks is how far from above it was taken. Numbers only, no three.js.
 *
 * Lengths are shares of the cake's radius, z towards the camera, h above the top. In the photo u is to the right and v
 * down, from the middle of the top's ellipse, in shares of its half width.
 */

/** The camera's distance from the cake, in radii: how far the 3D stage's camera stands (a phone at arm's length from a cake is much the same). */
export const FAR = 8.5;

/** How the photo sees the top, sin being of the angle it looks down at. */
export function photoLens(sin) {
    const cos = Math.sqrt(Math.max(0.01, 1 - sin * sin));
    const far = FAR / cos; // nearness changes only with the part of z along the view
    const widest = 1 / Math.sqrt(1 - 1 / far ** 2); // where the outline of a circle lies: a little before its side
    const [front, back] = [1 / (1 - 1 / far), 1 / (1 + 1 / far)];
    const half = (front + back) / 2;
    const middle = (front - back) / 2; // the circle's own middle shows above its ellipse's

    return {
        sin, cos, widest, half, middle,
        /** Where a point on the cake's side shows across the photo, by its angle round from the front. */
        across: (angle) => Math.max(-1, Math.min(1, Math.sin(angle) / (1 - Math.cos(angle) / far) / widest)),
        /** Where a point on or above the top shows: [u, v]. */
        see: (x, z, h = 0) => {
            const near = 1 / (1 - (z * cos + h * sin) / FAR);
            return [(x * near) / widest, (sin * (z * near - middle)) / half - (h * cos * near) / widest];
        },
        /** The point on the top that shows at (u, v): [x, z]. */
        place: (u, v) => {
            const t = (v / sin) * half + middle;
            const z = t / (1 + t / far);
            return [u * widest * (1 - z / far), z];
        },
        /** The point [x, h, z] of a plain round cake that shows at (u, v): on its top, its side, or upright above the top's back edge. */
        onCake(u, v) {
            const [topX, topZ] = this.place(u, v);
            if (topX * topX + topZ * topZ <= 1) return [topX, 0, topZ];
            const seen = v + (sin * middle) / half;
            let [x, h, z] = [u * widest, 0, 0];
            for (let turn = 0; turn < 6; turn++) {
                z = Math.sign(topZ) * Math.sqrt(Math.max(0, 1 - x * x));
                h = ((sin * z) / half - seen * (1 - (z * cos) / FAR)) / (cos / widest - (seen * sin) / FAR);
                x = u * widest * (1 - (z * cos + h * sin) / FAR);
            }

            return [x, h, z];
        },
    };
}

/** photoLens() of a photo (its width and height) with a fit (CakeDesign::DEFAULT_FIT). */
export function lensOf({ width, height }, fit) {
    return photoLens(Math.max(0.02, Math.min(0.9, (fit.top_curve * height) / (fit.r * width))));
}

/**
 * The height of the cake (in radii) and the stage camera's angle from straight above (phi) with which it looks as in
 * the photo. flat: the top's ellipse, half height per half width; side: the side's height in front per half width.
 * frame(height) => { distance, targetY }: where the stage's camera stands for a cake that high, in radii. Seen from
 * above a side looks shorter than it is, and a camera aimed at the cake's middle sees its top flatter than from the
 * angle it stands at: both are solved here, not guessed.
 */
export function solveCamera(flat, side, frame) {
    let up = Math.asin(Math.min(0.9, flat));
    const wanted = up;
    let height = side / Math.cos(up);
    for (let turn = 0; turn < 24; turn++) {
        const { distance, targetY } = frame(height);
        const [sin, cos] = [Math.sin(up), Math.cos(up)];
        // How far away and how high in the picture a point on the front (z = 1) or back (z = -1) is.
        const seen = (y, z) => ((y - targetY) * cos - z * sin) / (distance - (y - targetY) * sin - z * cos);
        const halfWidth = 1 / Math.sqrt((distance - (height - targetY) * sin) ** 2 - cos * cos);
        const flatNow = (seen(height, -1) - seen(height, 1)) / 2 / halfWidth;
        const sideNow = (seen(height, 1) - seen(0, 1)) / halfWidth;
        up = Math.max(0, Math.min(1.25, up + (wanted - Math.asin(Math.max(-0.95, Math.min(0.95, flatNow))))));
        height *= Math.max(0.5, Math.min(2, side / Math.max(0.01, sideNow)));
    }

    return { height, phi: Math.PI / 2 - up };
}
