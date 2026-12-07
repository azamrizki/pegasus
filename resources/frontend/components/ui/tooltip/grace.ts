/**
 * define types
 */
export interface Point {
    x: number;
    y: number;
}

type Side = 'top' | 'right' | 'bottom' | 'left';

/**
 * the edge of `rect` closest to the point where the pointer left it
 */
function getExitSide(point: Point, rect: DOMRect): Side {
    const top = Math.abs(rect.top - point.y);
    const bottom = Math.abs(rect.bottom - point.y);
    const right = Math.abs(rect.right - point.x);
    const left = Math.abs(rect.left - point.x);
    const min = Math.min(top, bottom, right, left);
    if (min === left) return 'left';
    if (min === right) return 'right';
    if (min === top) return 'top';
    return 'bottom';
}

/**
 * two points 5px around the exit point, pulled back inside the element it left
 */
function getPaddedExitPoints(exit: Point, side: Side, padding = 5): Point[] {
    if (side === 'top')
        return [
            { x: exit.x - padding, y: exit.y + padding },
            { x: exit.x + padding, y: exit.y + padding },
        ];
    if (side === 'bottom')
        return [
            { x: exit.x - padding, y: exit.y - padding },
            { x: exit.x + padding, y: exit.y - padding },
        ];
    if (side === 'left')
        return [
            { x: exit.x + padding, y: exit.y - padding },
            { x: exit.x + padding, y: exit.y + padding },
        ];
    return [
        { x: exit.x - padding, y: exit.y - padding },
        { x: exit.x - padding, y: exit.y + padding },
    ];
}

/**
 * the four corners of a box
 */
function getPointsFromRect({ top, right, bottom, left }: DOMRect): Point[] {
    return [
        { x: left, y: top },
        { x: right, y: top },
        { x: right, y: bottom },
        { x: left, y: bottom },
    ];
}

/**
 * convex hull of points already sorted by x then y (Andrew's monotone chain, as in Radix)
 */
function getHullPresorted(points: Point[]): Point[] {
    if (points.length <= 1) return points.slice();
    const half = (ordered: Point[]) => {
        const hull: Point[] = [];
        for (const p of ordered) {
            while (hull.length >= 2) {
                const q = hull[hull.length - 1];
                const r = hull[hull.length - 2];
                if ((q.x - r.x) * (p.y - r.y) >= (q.y - r.y) * (p.x - r.x)) hull.pop();
                else break;
            }
            hull.push(p);
        }
        hull.pop();
        return hull;
    };
    const upper = half(points);
    const lower = half(points.slice().reverse());
    if (upper.length === 1 && lower.length === 1 && upper[0].x === lower[0].x && upper[0].y === lower[0].y)
        return upper;
    return upper.concat(lower);
}

/**
 * Radix's grace polygon: the hull of the padded exit point and the box the pointer is heading to.
 */
export function getGraceArea(exit: Point, exitElement: HTMLElement, hoverTarget: HTMLElement): Point[] {
    const side = getExitSide(exit, exitElement.getBoundingClientRect());
    const points = [...getPaddedExitPoints(exit, side), ...getPointsFromRect(hoverTarget.getBoundingClientRect())];
    points.sort((a, b) => a.x - b.x || a.y - b.y);
    return getHullPresorted(points);
}

/**
 * ray-casting point-in-polygon test
 */
export function isPointInPolygon(point: Point, polygon: Point[]): boolean {
    const { x, y } = point;
    let inside = false;
    for (let i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
        const { x: xi, y: yi } = polygon[i];
        const { x: xj, y: yj } = polygon[j];
        const intersect = yi > y !== yj > y && x < ((xj - xi) * (y - yi)) / (yj - yi) + xi;
        if (intersect) inside = !inside;
    }
    return inside;
}
