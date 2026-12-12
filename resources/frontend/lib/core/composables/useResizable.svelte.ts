/**
 * define types
 *
 * A hand-written port of react-resizable-panels v4 (4.5.x, the version ui.shadcn.com runs): sizes are percentages
 * of the group, panels grow with `flex-grow: <size>`, and every pointer interaction is handled at the document
 * level through "hit regions" (separators, or the edge between two panels) widened to a minimum target size,
 * so nested groups resize together where their separators cross.
 */
export type ResizableOrientation = 'horizontal' | 'vertical';

/** Panel id → size in percent */
export type ResizableLayout = Record<string, number>;

/** A number is pixels; a string may end in %, px, rem, em, vh or vw (no unit means %) */
export type ResizableSize = number | string;

export interface ResizablePanelSize {
    asPercentage: number;
    inPixels: number;
}

export interface ResizablePanelConstraintProps {
    collapsedSize?: ResizableSize;
    collapsible?: boolean;
    defaultSize?: ResizableSize;
    maxSize?: ResizableSize;
    minSize?: ResizableSize;
}

export interface ResizableGroupOptions {
    id: string;
    orientation: () => ResizableOrientation;
    disabled: () => boolean;
    disableCursor: () => boolean;
    defaultLayout: () => ResizableLayout | undefined;
    resizeTargetMinimumSize: () => { coarse: number; fine: number };
    onLayoutChange: (layout: ResizableLayout) => void;
    onLayoutChanged: (layout: ResizableLayout) => void;
}

interface PanelConstraints {
    panelId: string;
    collapsedSize: number;
    collapsible: boolean;
    defaultSize: number | undefined;
    minSize: number;
    maxSize: number;
}

interface RegisteredPanel {
    id: string;
    element: HTMLElement;
    constraints: ResizablePanelConstraintProps;
    onResize?: (size: ResizablePanelSize, id: string, prevSize: ResizablePanelSize | undefined) => void;
    prevSize?: ResizablePanelSize;
}

interface RegisteredSeparator {
    id: string;
    element: HTMLElement;
}

interface HitRegion {
    group: ResizableGroup;
    groupSize: number;
    panels: [RegisteredPanel, RegisteredPanel];
    rect: DOMRect;
    separator?: RegisteredSeparator;
}

type InteractionState =
    | { state: 'inactive' }
    | { state: 'hover'; hitRegions: HitRegion[] }
    | {
          state: 'active';
          hitRegions: HitRegion[];
          initialLayouts: Map<ResizableGroup, ResizableLayout>;
          pointerDownAt: { x: number; y: number };
      };

/**
 * define variable
 *
 * The pointer interaction is shared by every group on the page, like the library's module state. It is only
 * written by document listeners, which exist in the browser alone.
 */
const CURSOR_HORIZONTAL_MIN = 0b0001;
const CURSOR_HORIZONTAL_MAX = 0b0010;
const CURSOR_VERTICAL_MIN = 0b0100;
const CURSOR_VERTICAL_MAX = 0b1000;
const CURSOR_HORIZONTAL = 0b0011;
const CURSOR_VERTICAL = 0b1100;

const mountedGroups = new Set<ResizableGroup>();
let interaction = $state.raw<InteractionState>({ state: 'inactive' });
let cursorFlags = 0;
let cursorSheet: CSSStyleSheet | null = null;
let cursorRule: string | undefined;
let coarsePointer: boolean | undefined;

/**
 * round a layout number to 3 decimals, the precision every comparison uses
 */
function formatLayoutNumber(value: number) {
    return parseFloat(value.toFixed(3));
}

/**
 * equal within the rounding precision (or a tolerance)
 */
function layoutNumbersEqual(actual: number, expected: number, minimumDelta = 0) {
    return Math.abs(formatLayoutNumber(actual) - formatLayoutNumber(expected)) <= minimumDelta;
}

/**
 * -1, 0 or 1 after rounding
 */
function compareLayoutNumbers(actual: number, expected: number) {
    if (layoutNumbersEqual(actual, expected)) return 0;
    return actual > expected ? 1 : -1;
}

/**
 * same keys with the same rounded sizes
 */
function layoutsEqual(a: ResizableLayout, b: ResizableLayout) {
    const keys = Object.keys(a);
    if (keys.length !== Object.keys(b).length) return false;
    return keys.every((key) => b[key] !== undefined && layoutNumbersEqual(a[key], b[key]));
}

/**
 * shallow comparison of two constraint lists
 */
function constraintsEqual(a: PanelConstraints[], b: PanelConstraints[]) {
    if (a.length !== b.length) return false;
    return a.every((item, index) => {
        const other = b[index];
        return (Object.keys(item) as (keyof PanelConstraints)[]).every((key) => item[key] === other[key]);
    });
}

/**
 * convert a size prop to pixels, relative to the group (percent) or the panel's fonts (em/rem)
 */
function sizeToPixels(size: ResizableSize, groupSize: number, element: HTMLElement) {
    if (typeof size === 'number') return size;
    const numeric = parseFloat(size);
    if (size.endsWith('%')) return (numeric / 100) * groupSize;
    if (size.endsWith('px')) return numeric;
    if (size.endsWith('rem'))
        return numeric * parseFloat(getComputedStyle(element.ownerDocument.documentElement).fontSize);
    if (size.endsWith('em')) return numeric * parseFloat(getComputedStyle(element).fontSize);
    if (size.endsWith('vh')) return (numeric / 100) * window.innerHeight;
    if (size.endsWith('vw')) return (numeric / 100) * window.innerWidth;
    return (numeric / 100) * groupSize;
}

/**
 * clamp one panel size to its constraints; collapsible panels snap shut below the halfway point to minSize
 */
function validatePanelSize(constraints: PanelConstraints | undefined, size: number) {
    const { collapsedSize = 0, collapsible = false, maxSize = 100, minSize = 0 } = constraints ?? {};
    if (compareLayoutNumbers(size, minSize) < 0) {
        if (collapsible) size = compareLayoutNumbers(size, (collapsedSize + minSize) / 2) < 0 ? collapsedSize : minSize;
        else size = minSize;
    }
    return formatLayoutNumber(Math.min(maxSize, size));
}

/**
 * rebuild a layout object from sizes in panel order
 */
function toLayout(keys: string[], sizes: number[]): ResizableLayout {
    return sizes.reduce<ResizableLayout>((layout, size, index) => {
        layout[keys[index]] = size;
        return layout;
    }, {});
}

/**
 * scale a layout to 100% and fit every panel into its constraints, handing the excess to whoever can take it
 */
function validateLayout(layout: ResizableLayout, constraints: PanelConstraints[]): ResizableLayout {
    const next = Object.values(layout);
    if (next.length !== constraints.length) return layout;
    const total = next.reduce((sum, size) => sum + size, 0);
    if (!layoutNumbersEqual(total, 100) && next.length > 0) {
        for (let index = 0; index < next.length; index++) next[index] = (100 / total) * next[index];
    }

    let remaining = 0;
    for (let index = 0; index < constraints.length; index++) {
        const safe = validatePanelSize(constraints[index], next[index]);
        if (next[index] !== safe) {
            remaining += next[index] - safe;
            next[index] = safe;
        }
    }

    if (!layoutNumbersEqual(remaining, 0)) {
        for (let index = 0; index < constraints.length; index++) {
            const safe = validatePanelSize(constraints[index], next[index] + remaining);
            if (next[index] !== safe) {
                remaining -= safe - next[index];
                next[index] = safe;
                if (layoutNumbersEqual(remaining, 0)) break;
            }
        }
    }

    return toLayout(Object.keys(layout), next);
}

/**
 * explicit default sizes first, the rest split evenly
 */
function calculateDefaultLayout(constraints: PanelConstraints[]): ResizableLayout {
    let explicit = 0;
    let total = 0;
    const layout: ResizableLayout = {};
    for (const current of constraints) {
        if (current.defaultSize !== undefined) {
            explicit++;
            const size = formatLayoutNumber(current.defaultSize);
            total += size;
            layout[current.panelId] = size;
        } else {
            layout[current.panelId] = NaN;
        }
    }
    const rest = constraints.length - explicit;
    if (rest !== 0) {
        const size = formatLayoutNumber((100 - total) / rest);
        for (const current of constraints) if (current.defaultSize === undefined) layout[current.panelId] = size;
    }
    return layout;
}

/**
 * move the boundary between two pivot panels by `delta` percent, shrinking panels further away when the
 * neighbour hits its limit (the library's adjustLayoutByDelta)
 */
function adjustLayoutByDelta({
    delta,
    initialLayout: initialLayoutProp,
    constraints,
    pivotIndices,
    prevLayout: prevLayoutProp,
    trigger,
}: {
    delta: number;
    initialLayout: ResizableLayout;
    constraints: PanelConstraints[];
    pivotIndices: [number, number];
    prevLayout: ResizableLayout;
    trigger?: 'imperative-api' | 'keyboard' | 'mouse-or-touch';
}): ResizableLayout {
    if (layoutNumbersEqual(delta, 0)) return initialLayoutProp;

    const initialLayout = Object.values(initialLayoutProp);
    const prevLayout = Object.values(prevLayoutProp);
    const nextLayout = [...initialLayout];
    const [firstPivot, secondPivot] = pivotIndices;
    let deltaApplied = 0;

    if (trigger === 'keyboard') {
        /** expand a collapsed panel straight to its minimum size */
        {
            const index = delta < 0 ? secondPivot : firstPivot;
            const { collapsedSize, collapsible, minSize } = constraints[index];
            if (collapsible && layoutNumbersEqual(initialLayout[index], collapsedSize)) {
                const localDelta = minSize - initialLayout[index];
                if (compareLayoutNumbers(localDelta, Math.abs(delta)) > 0)
                    delta = delta < 0 ? 0 - localDelta : localDelta;
            }
        }
        /** collapse a panel that sits at its minimum size */
        {
            const index = delta < 0 ? firstPivot : secondPivot;
            const { collapsedSize, collapsible, minSize } = constraints[index];
            if (collapsible && layoutNumbersEqual(initialLayout[index], minSize)) {
                const localDelta = initialLayout[index] - collapsedSize;
                if (compareLayoutNumbers(localDelta, Math.abs(delta)) > 0)
                    delta = delta < 0 ? 0 - localDelta : localDelta;
            }
        }
    }

    {
        /** cap the delta by how much the growing side can take */
        const increment = delta < 0 ? 1 : -1;
        let index = delta < 0 ? secondPivot : firstPivot;
        let maxAvailableDelta = 0;
        while (true) {
            maxAvailableDelta += validatePanelSize(constraints[index], 100) - initialLayout[index];
            index += increment;
            if (index < 0 || index >= constraints.length) break;
        }
        const minAbsDelta = Math.min(Math.abs(delta), Math.abs(maxAvailableDelta));
        delta = delta < 0 ? 0 - minAbsDelta : minAbsDelta;
    }

    {
        /** take the delta from the shrinking side, panel by panel */
        let index = delta < 0 ? firstPivot : secondPivot;
        while (index >= 0 && index < constraints.length) {
            const deltaRemaining = Math.abs(delta) - Math.abs(deltaApplied);
            const prevSize = initialLayout[index];
            const safeSize = validatePanelSize(constraints[index], prevSize - deltaRemaining);
            if (!layoutNumbersEqual(prevSize, safeSize)) {
                deltaApplied += prevSize - safeSize;
                nextLayout[index] = safeSize;
                if (
                    deltaApplied.toFixed(3).localeCompare(Math.abs(delta).toFixed(3), undefined, { numeric: true }) >= 0
                )
                    break;
            }
            index += delta < 0 ? -1 : 1;
        }
    }

    if (prevLayout.length === nextLayout.length && prevLayout.every((size, index) => size === nextLayout[index]))
        return prevLayoutProp;

    {
        /** give what was taken to the growing pivot, passing on what it cannot hold */
        const pivot = delta < 0 ? secondPivot : firstPivot;
        const unsafeSize = initialLayout[pivot] + deltaApplied;
        const safeSize = validatePanelSize(constraints[pivot], unsafeSize);
        nextLayout[pivot] = safeSize;

        if (!layoutNumbersEqual(safeSize, unsafeSize)) {
            let deltaRemaining = unsafeSize - safeSize;
            let index = pivot;
            while (index >= 0 && index < constraints.length) {
                const prevSize = nextLayout[index];
                const nextSize = validatePanelSize(constraints[index], prevSize + deltaRemaining);
                if (!layoutNumbersEqual(prevSize, nextSize)) {
                    deltaRemaining -= nextSize - prevSize;
                    nextLayout[index] = nextSize;
                }
                if (layoutNumbersEqual(deltaRemaining, 0)) break;
                index += delta > 0 ? -1 : 1;
            }
        }
    }

    const totalSize = nextLayout.reduce((total, size) => size + total, 0);
    if (!layoutNumbersEqual(totalSize, 100, 0.1)) return prevLayoutProp;

    return toLayout(Object.keys(prevLayoutProp), nextLayout);
}

/**
 * sort registered elements along the axis (offset, then size)
 */
function sortByOffset<T extends { element: HTMLElement }>(orientation: ResizableOrientation, items: T[]): T[] {
    return [...items].sort((a, b) =>
        orientation === 'horizontal'
            ? a.element.offsetLeft - b.element.offsetLeft || a.element.offsetWidth - b.element.offsetWidth
            : a.element.offsetTop - b.element.offsetTop || a.element.offsetHeight - b.element.offsetHeight,
    );
}

/**
 * matchMedia("(pointer:coarse)"), cached
 */
function isCoarsePointer() {
    if (coarsePointer === undefined)
        coarsePointer = typeof matchMedia === 'function' && matchMedia('(pointer:coarse)').matches;
    return coarsePointer;
}

/**
 * horizontal/vertical distance from a point to a rect (0 inside)
 */
function distanceToRect(x: number, y: number, rect: DOMRect) {
    return {
        x: x >= rect.left && x <= rect.right ? 0 : Math.min(Math.abs(x - rect.left), Math.abs(x - rect.right)),
        y: y >= rect.top && y <= rect.bottom ? 0 : Math.min(Math.abs(y - rect.top), Math.abs(y - rect.bottom)),
    };
}

/**
 * true when two rects overlap
 */
function rectsIntersect(a: DOMRect, b: DOMRect) {
    return a.x < b.x + b.width && a.x + a.width > b.x && a.y < b.y + b.height && a.y + a.height > b.y;
}

/**
 * every place a group can be resized from: its separators, or the edge between two panels without one,
 * widened to the minimum target size
 */
function calculateHitRegions(group: ResizableGroup): HitRegion[] {
    const element = group.element;
    if (!element) return [];
    const orientation = group.orientation;
    const children = sortByOffset(
        orientation,
        Array.from(element.children)
            .filter((child): child is HTMLElement => child instanceof HTMLElement)
            .map((child) => ({ element: child })),
    ).map(({ element: child }) => child);

    const hitRegions: HitRegion[] = [];
    const groupSize = group.size();
    const minimum = isCoarsePointer() ? group.resizeTargetMinimumSize.coarse : group.resizeTargetMinimumSize.fine;
    let hasInterleavedStaticContent = false;
    let prevPanel: RegisteredPanel | undefined;
    let pendingSeparators: RegisteredSeparator[] = [];

    for (const child of children) {
        if (child.hasAttribute('data-panel')) {
            const panel = group.panels.find((current) => current.element === child);
            if (!panel) continue;
            if (prevPanel) {
                const prevRect = prevPanel.element.getBoundingClientRect();
                const rect = child.getBoundingClientRect();
                let targets: (DOMRect | RegisteredSeparator)[];

                if (hasInterleavedStaticContent) {
                    const firstEdge =
                        orientation === 'horizontal'
                            ? new DOMRect(prevRect.right, prevRect.top, 0, prevRect.height)
                            : new DOMRect(prevRect.left, prevRect.bottom, prevRect.width, 0);
                    const secondEdge =
                        orientation === 'horizontal'
                            ? new DOMRect(rect.left, rect.top, 0, rect.height)
                            : new DOMRect(rect.left, rect.top, rect.width, 0);
                    if (pendingSeparators.length === 0) targets = [firstEdge, secondEdge];
                    else if (pendingSeparators.length === 1) {
                        const separatorRect = pendingSeparators[0].element.getBoundingClientRect();
                        const center = (box: DOMRect) =>
                            orientation === 'horizontal' ? box.x + box.width / 2 : box.y + box.height / 2;
                        const closerToPrev =
                            Math.abs(center(prevRect) - center(separatorRect)) <=
                            Math.abs(center(rect) - center(separatorRect));
                        targets = [pendingSeparators[0], closerToPrev ? secondEdge : firstEdge];
                    } else targets = pendingSeparators;
                } else if (pendingSeparators.length) {
                    targets = pendingSeparators;
                } else {
                    targets = [
                        orientation === 'horizontal'
                            ? new DOMRect(prevRect.right, rect.top, rect.left - prevRect.right, rect.height)
                            : new DOMRect(rect.left, prevRect.bottom, rect.width, rect.top - prevRect.bottom),
                    ];
                }

                for (const target of targets) {
                    let box = target instanceof DOMRect ? target : target.element.getBoundingClientRect();
                    if (box.width < minimum)
                        box = new DOMRect(box.x - (minimum - box.width) / 2, box.y, minimum, box.height);
                    if (box.height < minimum)
                        box = new DOMRect(box.x, box.y - (minimum - box.height) / 2, box.width, minimum);
                    hitRegions.push({
                        group,
                        groupSize,
                        panels: [prevPanel, panel],
                        separator: target instanceof DOMRect ? undefined : target,
                        rect: box,
                    });
                }
            }
            hasInterleavedStaticContent = false;
            prevPanel = panel;
            pendingSeparators = [];
        } else if (child.hasAttribute('data-separator')) {
            const separator = group.separators.find((current) => current.element === child);
            if (separator) pendingSeparators.push(separator);
            else {
                prevPanel = undefined;
                pendingSeparators = [];
            }
        } else {
            hasInterleavedStaticContent = true;
        }
    }

    return hitRegions;
}

/**
 * false when something else (a dialog, a popover) covers the hit region at the pointer
 */
function isViableHitTarget(groupElement: HTMLElement, region: DOMRect, target: EventTarget | null) {
    if (!(target instanceof Element) || target.contains(groupElement) || groupElement.contains(target)) return true;
    let current: Element | null = target;
    while (current) {
        if (current.contains(groupElement)) return true;
        if (rectsIntersect(current.getBoundingClientRect(), region)) return false;
        current = current.parentElement;
    }
    return true;
}

/**
 * the hit region under the pointer in each mounted group (several when nested groups cross)
 */
function findMatchingHitRegions(event: { clientX: number; clientY: number; target: EventTarget | null }) {
    const matches: HitRegion[] = [];
    mountedGroups.forEach((group) => {
        if (group.disabled || !group.element) return;
        let closest: HitRegion | undefined;
        let min = { x: Infinity, y: Infinity };
        for (const region of calculateHitRegions(group)) {
            const distance = distanceToRect(event.clientX, event.clientY, region.rect);
            if (group.orientation === 'horizontal' ? distance.x <= min.x : distance.y <= min.y) {
                closest = region;
                min = distance;
            }
        }
        if (closest && min.x <= 0 && min.y <= 0 && isViableHitTarget(group.element, closest.rect, event.target))
            matches.push(closest);
    });
    return matches;
}

/**
 * the resize cursor for the current interaction, or null
 */
function getCursorStyle(): string | null {
    if (interaction.state === 'inactive') return null;
    let horizontal = 0;
    let vertical = 0;
    for (const { group } of interaction.hitRegions) {
        if (group.disableCursor) continue;
        if (group.orientation === 'horizontal') horizontal++;
        else vertical++;
    }
    if (horizontal === 0 && vertical === 0) return null;

    const advanced = navigator.userAgent.includes('Chrome') || navigator.userAgent.includes('Firefox');
    if (interaction.state === 'active' && cursorFlags && advanced) {
        const hMin = (cursorFlags & CURSOR_HORIZONTAL_MIN) !== 0;
        const hMax = (cursorFlags & CURSOR_HORIZONTAL_MAX) !== 0;
        const vMin = (cursorFlags & CURSOR_VERTICAL_MIN) !== 0;
        const vMax = (cursorFlags & CURSOR_VERTICAL_MAX) !== 0;
        if (hMin) return vMin ? 'se-resize' : vMax ? 'ne-resize' : 'e-resize';
        if (hMax) return vMin ? 'sw-resize' : vMax ? 'nw-resize' : 'w-resize';
        if (vMin) return 's-resize';
        if (vMax) return 'n-resize';
    }
    if (advanced) return horizontal > 0 && vertical > 0 ? 'move' : horizontal > 0 ? 'ew-resize' : 'ns-resize';
    return horizontal > 0 && vertical > 0 ? 'grab' : horizontal > 0 ? 'col-resize' : 'row-resize';
}

/**
 * force the resize cursor on the whole document through an adopted style sheet
 */
function updateCursorStyle() {
    if (!cursorSheet) {
        cursorSheet = new CSSStyleSheet();
        document.adoptedStyleSheets = [...document.adoptedStyleSheets, cursorSheet];
    }
    const cursor = getCursorStyle();
    if (interaction.state === 'inactive' || !cursor) {
        cursorRule = undefined;
        if (cursorSheet.cssRules.length) cursorSheet.deleteRule(0);
        return;
    }
    const rule = `*, *:hover {cursor: ${cursor} !important; ${interaction.state === 'active' ? 'touch-action: none;' : ''} }`;
    if (rule === cursorRule) return;
    cursorRule = rule;
    cursorSheet.replaceSync(rule);
}

/**
 * apply the pointer's travel since pointerdown to every group being dragged
 */
function updateActiveHitRegions(event: PointerEvent, pointerDownAt?: { x: number; y: number }) {
    if (interaction.state !== 'active') return;
    const { hitRegions, initialLayouts } = interaction;
    let nextFlags = 0;

    for (const region of hitRegions) {
        const { group, groupSize } = region;
        const horizontal = group.orientation === 'horizontal';
        let delta: number;
        if (pointerDownAt)
            delta =
                ((horizontal ? event.clientX - pointerDownAt.x : event.clientY - pointerDownAt.y) / groupSize) * 100;
        else delta = (horizontal ? event.clientX : event.clientY) < 0 ? -100 : 100;

        const initialLayout = initialLayouts.get(group);
        if (!initialLayout) continue;
        const next = adjustLayoutByDelta({
            delta,
            initialLayout,
            constraints: group.constraints,
            pivotIndices: [group.panels.indexOf(region.panels[0]), group.panels.indexOf(region.panels[1])],
            prevLayout: group.layout,
            trigger: 'mouse-or-touch',
        });

        if (layoutsEqual(next, group.layout)) {
            if (delta !== 0 && !group.disableCursor) {
                if (horizontal) nextFlags |= delta < 0 ? CURSOR_HORIZONTAL_MIN : CURSOR_HORIZONTAL_MAX;
                else nextFlags |= delta < 0 ? CURSOR_VERTICAL_MIN : CURSOR_VERTICAL_MAX;
            }
        } else {
            group.setLayout(next, false);
            group.inMemoryLayouts[group.panelKey()] = next;
        }
    }

    /** keep the old flags on an axis without movement (Firefox rounds clientX/clientY) */
    let flags = 0;
    flags |= event.movementX === 0 ? cursorFlags & CURSOR_HORIZONTAL : nextFlags & CURSOR_HORIZONTAL;
    flags |= event.movementY === 0 ? cursorFlags & CURSOR_VERTICAL : nextFlags & CURSOR_VERTICAL;
    cursorFlags = flags;
    updateCursorStyle();
}

/**
 * end a drag: reset the interaction and report the final layouts
 */
function finishInteraction() {
    cursorFlags = 0;
    interaction = { state: 'inactive' };
    mountedGroups.forEach((group) => group.notify(true));
}

/**
 * start a drag on the hit regions under the pointer, focusing the first separator
 */
function onPointerDown(event: PointerEvent) {
    if (event.defaultPrevented || (event.pointerType === 'mouse' && event.button > 0)) return;
    const hitRegions = findMatchingHitRegions(event);
    const initialLayouts = new Map<ResizableGroup, ResizableLayout>();
    let focused = false;
    for (const region of hitRegions) {
        if (region.separator && !focused) {
            focused = true;
            region.separator.element.focus();
        }
        initialLayouts.set(region.group, region.group.layout);
    }
    interaction = {
        state: 'active',
        hitRegions,
        initialLayouts,
        pointerDownAt: { x: event.clientX, y: event.clientY },
    };
    if (hitRegions.length) event.preventDefault();
}

/**
 * drag while active; otherwise track hover over hit regions
 */
function onPointerMove(event: PointerEvent) {
    if (event.defaultPrevented) return;
    if (interaction.state === 'active') {
        /** the button was released somewhere we never heard about (e.g. a cross-origin iframe) */
        if (event.buttons === 0) {
            finishInteraction();
            return;
        }
        updateActiveHitRegions(event, interaction.pointerDownAt);
        return;
    }
    const hitRegions = findMatchingHitRegions(event);
    if (hitRegions.length === 0) {
        if (interaction.state !== 'inactive') interaction = { state: 'inactive' };
    } else interaction = { state: 'hover', hitRegions };
    updateCursorStyle();
}

/**
 * end a drag
 */
function onPointerUp(event: PointerEvent) {
    if (event.defaultPrevented || (event.pointerType === 'mouse' && event.button > 0)) return;
    if (interaction.state !== 'active') return;
    const hadRegions = interaction.hitRegions.length > 0;
    finishInteraction();
    if (hadRegions) {
        updateCursorStyle();
        event.preventDefault();
    }
}

/**
 * leaving the document mid-drag pushes the separator to the edge it left through
 */
function onPointerLeave(event: PointerEvent) {
    if (interaction.state === 'active') updateActiveHitRegions(event);
}

/**
 * pointerout never fires into an iframe, so drop a stale hover there
 */
function onPointerOut(event: PointerEvent) {
    if (event.relatedTarget instanceof HTMLIFrameElement && interaction.state === 'hover')
        interaction = { state: 'inactive' };
}

/**
 * double click on a separator restores the neighbouring panel that has a default size
 */
function onDoubleClick(event: MouseEvent) {
    if (event.defaultPrevented) return;
    for (const region of findMatchingHitRegions(event)) {
        if (!region.separator) continue;
        const panel = region.panels.find((current) => current.constraints.defaultSize !== undefined);
        if (panel && panel.constraints.defaultSize !== undefined) {
            region.group.resizePanel(panel.id, panel.constraints.defaultSize);
            event.preventDefault();
        }
    }
}

/**
 * add or remove the document listeners shared by all groups
 */
function toggleDocumentListeners(add: boolean) {
    if (add) {
        document.addEventListener('dblclick', onDoubleClick, true);
        document.addEventListener('pointerdown', onPointerDown, true);
        document.addEventListener('pointerleave', onPointerLeave);
        document.addEventListener('pointermove', onPointerMove);
        document.addEventListener('pointerout', onPointerOut);
        document.addEventListener('pointerup', onPointerUp, true);
        return;
    }
    document.removeEventListener('dblclick', onDoubleClick, true);
    document.removeEventListener('pointerdown', onPointerDown, true);
    document.removeEventListener('pointerleave', onPointerLeave);
    document.removeEventListener('pointermove', onPointerMove);
    document.removeEventListener('pointerout', onPointerOut);
    document.removeEventListener('pointerup', onPointerUp, true);
}

/**
 * One resizable group: its registered panels and separators, the validated layout, and the keyboard and
 * imperative resizing. Create it in the group component and share it with the parts through context.
 */
export class ResizableGroup {
    readonly id: string;
    element: HTMLElement | null = null;
    panels: RegisteredPanel[] = [];
    separators: RegisteredSeparator[] = [];
    inMemoryLayouts: Record<string, ResizableLayout> = {};
    lastExpandedSizes: Record<string, number> = {};

    layout = $state.raw<ResizableLayout>({});
    constraints = $state.raw<PanelConstraints[]>([]);
    separatorPanels = $state.raw(new Map<string, [RegisteredPanel, RegisteredPanel]>());
    isMounted = $state(false);

    #options: ResizableGroupOptions;
    #deferred = false;
    #scheduled = false;
    #observer: ResizeObserver | null = null;
    #reported = { change: {} as ResizableLayout, changed: {} as ResizableLayout };

    constructor(options: ResizableGroupOptions) {
        this.#options = options;
        this.id = options.id;
    }

    get orientation() {
        return this.#options.orientation();
    }

    get disabled() {
        return this.#options.disabled();
    }

    get disableCursor() {
        return this.#options.disableCursor();
    }

    get resizeTargetMinimumSize() {
        return this.#options.resizeTargetMinimumSize();
    }

    /**
     * true while the pointer drags one of this group's hit regions (panels then ignore the pointer)
     */
    get isDragging() {
        return interaction.state === 'active' && interaction.hitRegions.some((region) => region.group === this);
    }

    /**
     * the flex-grow a panel renders with: its layout size, or the default layout before mount
     */
    panelFlexGrow(panelId: string) {
        if (this.isMounted) return this.layout[panelId] ?? 1;
        return this.#options.defaultLayout()?.[panelId] ?? 1;
    }

    /**
     * "inactive", "hover" or "active" for a separator, from the shared pointer interaction
     */
    separatorState(separatorId: string) {
        if (interaction.state === 'inactive') return 'inactive';
        return interaction.hitRegions.some((region) => region.group === this && region.separator?.id === separatorId)
            ? interaction.state
            : 'inactive';
    }

    /**
     * WAI-ARIA values of a separator: the size of the panel before it and how far it can go
     */
    separatorAria(separatorId: string) {
        const panels = this.separatorPanels.get(separatorId);
        if (!panels) return {};
        const panelId = panels[0].id;
        const panelIndex = this.panels.indexOf(panels[0]);
        const layout = this.layout;
        const panelSize = layout[panelId];
        const constraints = this.constraints.find((current) => current.panelId === panelId);
        if (!constraints || panelIndex < 0 || panelIndex + 1 >= this.constraints.length)
            return { valueControls: panelId, valueNow: panelSize };
        const minSize = constraints.collapsible ? constraints.collapsedSize : constraints.minSize;
        const pivotIndices: [number, number] = [panelIndex, panelIndex + 1];
        const limit = (target: number) =>
            validateLayout(
                adjustLayoutByDelta({
                    delta: target - panelSize,
                    initialLayout: layout,
                    constraints: this.constraints,
                    pivotIndices,
                    prevLayout: layout,
                }),
                this.constraints,
            )[panelId];
        return {
            valueControls: panelId,
            valueMin: limit(minSize),
            valueMax: limit(constraints.maxSize),
            valueNow: panelSize,
        };
    }

    /**
     * the group's size along its axis: the sum of its panels
     */
    size() {
        const horizontal = this.orientation === 'horizontal';
        return this.panels.reduce(
            (total, panel) => total + (horizontal ? panel.element.offsetWidth : panel.element.offsetHeight),
            0,
        );
    }

    /**
     * key of the current panel set, for layouts remembered across conditionally rendered panels
     */
    panelKey() {
        return this.panels.map(({ id }) => id).join(',');
    }

    /**
     * attachment for the group element: joins the shared pointer handling and watches the group's size
     */
    attach = (element: HTMLElement) => {
        this.element = element;
        mountedGroups.add(this);
        if (mountedGroups.size === 1) toggleDocumentListeners(true);
        this.#observer = new ResizeObserver((entries) => this.#onResize(entries));
        this.#observer.observe(element);
        this.#schedule();

        return () => {
            this.#observer?.disconnect();
            this.#observer = null;
            mountedGroups.delete(this);
            if (mountedGroups.size === 0) toggleDocumentListeners(false);
            this.element = null;
        };
    };

    /**
     * a panel joins the group; returns its removal
     */
    registerPanel(panel: RegisteredPanel) {
        this.panels = [...this.panels, panel];
        this.#schedule();
        return () => {
            this.panels = this.panels.filter((current) => current !== panel);
            this.#schedule();
        };
    }

    /**
     * a separator joins the group; returns its removal
     */
    registerSeparator(separator: RegisteredSeparator) {
        this.separators = [...this.separators, separator];
        this.#schedule();
        return () => {
            this.separators = this.separators.filter((current) => current !== separator);
            this.#schedule();
        };
    }

    /**
     * store a new layout and report it (onLayoutChanged only once the interaction is over)
     */
    setLayout(next: ResizableLayout, completed: boolean) {
        const prev = this.layout;
        for (const constraints of this.constraints) {
            if (!constraints.collapsible || prev[constraints.panelId] === undefined) continue;
            const isCollapsed = layoutNumbersEqual(constraints.collapsedSize, next[constraints.panelId]);
            const wasCollapsed = layoutNumbersEqual(constraints.collapsedSize, prev[constraints.panelId]);
            if (isCollapsed && !wasCollapsed) this.lastExpandedSizes[constraints.panelId] = prev[constraints.panelId];
        }
        this.layout = next;
        this.notify(completed);
    }

    /**
     * call the layout callbacks when the layout differs from what they last saw
     */
    notify(completed: boolean) {
        if (this.#deferred || this.constraints.length === 0) return;
        const layout = this.layout;
        if (!layoutsEqual(this.#reported.change, layout)) {
            this.#reported.change = layout;
            this.#options.onLayoutChange(layout);
        }
        if (completed && interaction.state !== 'active' && !layoutsEqual(this.#reported.changed, layout)) {
            this.#reported.changed = layout;
            this.#options.onLayoutChanged(layout);
        }
    }

    /**
     * move a separator by `delta` percent from the keyboard
     */
    adjustSeparator(separatorId: string, delta: number) {
        const panels = this.separatorPanels.get(separatorId);
        if (!panels) return;
        const prev = this.layout;
        const next = validateLayout(
            adjustLayoutByDelta({
                delta,
                initialLayout: prev,
                constraints: this.constraints,
                pivotIndices: [this.panels.indexOf(panels[0]), this.panels.indexOf(panels[1])],
                prevLayout: prev,
                trigger: 'keyboard',
            }),
            this.constraints,
        );
        if (!layoutsEqual(prev, next)) this.setLayout(next, true);
    }

    /**
     * the library's separator keyboard: arrows step 5%, Home/End go to the limits, Enter toggles a
     * collapsible panel, F6 cycles through the group's separators
     */
    handleSeparatorKeydown(separatorId: string, event: KeyboardEvent) {
        if (event.defaultPrevented || this.disabled) return;
        const horizontal = this.orientation === 'horizontal';
        switch (event.key) {
            case 'ArrowDown':
                event.preventDefault();
                if (!horizontal) this.adjustSeparator(separatorId, 5);
                break;
            case 'ArrowLeft':
                event.preventDefault();
                if (horizontal) this.adjustSeparator(separatorId, -5);
                break;
            case 'ArrowRight':
                event.preventDefault();
                if (horizontal) this.adjustSeparator(separatorId, 5);
                break;
            case 'ArrowUp':
                event.preventDefault();
                if (!horizontal) this.adjustSeparator(separatorId, -5);
                break;
            case 'End':
                event.preventDefault();
                this.adjustSeparator(separatorId, 100);
                break;
            case 'Home':
                event.preventDefault();
                this.adjustSeparator(separatorId, -100);
                break;
            case 'Enter': {
                event.preventDefault();
                const panels = this.separatorPanels.get(separatorId);
                const constraints = panels && this.constraints.find((current) => current.panelId === panels[0].id);
                if (panels && constraints?.collapsible) {
                    const prevSize = this.layout[panels[0].id];
                    const nextSize =
                        constraints.collapsedSize === prevSize
                            ? (this.lastExpandedSizes[panels[0].id] ?? constraints.minSize)
                            : constraints.collapsedSize;
                    this.adjustSeparator(separatorId, nextSize - prevSize);
                }
                break;
            }
            case 'F6': {
                event.preventDefault();
                const index = this.separators.findIndex((current) => current.id === separatorId);
                const count = this.separators.length;
                const next = event.shiftKey ? (index > 0 ? index - 1 : count - 1) : index + 1 < count ? index + 1 : 0;
                this.separators[next]?.element.focus();
                break;
            }
        }
    }

    /**
     * set one panel's size (any size unit), moving its separator with the next panel (or the previous one
     * for the last panel)
     */
    resizePanel(panelId: string, size: ResizableSize) {
        const index = this.panels.findIndex((current) => current.id === panelId);
        const prevSize = this.layout[panelId];
        if (index < 0 || prevSize === undefined) return;
        const groupSize = this.size();
        if (groupSize === 0) return;
        const nextSize = formatLayoutNumber(
            (sizeToPixels(size, groupSize, this.panels[index].element) / groupSize) * 100,
        );
        if (nextSize === prevSize) return;
        const isLast = index === this.panels.length - 1;
        const prev = this.layout;
        const next = validateLayout(
            adjustLayoutByDelta({
                delta: isLast ? prevSize - nextSize : nextSize - prevSize,
                initialLayout: prev,
                constraints: this.constraints,
                pivotIndices: isLast ? [index - 1, index] : [index, index + 1],
                prevLayout: prev,
                trigger: 'imperative-api',
            }),
            this.constraints,
        );
        if (!layoutsEqual(prev, next)) this.setLayout(next, true);
    }

    /**
     * re-mount after panels or separators changed, once per microtask (before the next paint)
     */
    #schedule() {
        if (this.#scheduled) return;
        this.#scheduled = true;
        queueMicrotask(() => {
            this.#scheduled = false;
            this.#mount();
        });
    }

    /**
     * percentages of each panel's size props against the current group size
     */
    #calculateConstraints(): PanelConstraints[] {
        const groupSize = this.size();
        return this.panels.map((panel) => {
            const { collapsedSize, collapsible, defaultSize, maxSize, minSize } = panel.constraints;
            if (groupSize === 0) {
                return {
                    panelId: panel.id,
                    collapsedSize: 0,
                    collapsible: collapsible === true,
                    defaultSize: undefined,
                    minSize: 0,
                    maxSize: 100,
                };
            }
            const percent = (value: ResizableSize) =>
                formatLayoutNumber((sizeToPixels(value, groupSize, panel.element) / groupSize) * 100);
            return {
                panelId: panel.id,
                collapsedSize: collapsedSize !== undefined ? percent(collapsedSize) : 0,
                collapsible: collapsible === true,
                defaultSize: defaultSize !== undefined ? percent(defaultSize) : undefined,
                minSize: minSize !== undefined ? percent(minSize) : 0,
                maxSize: maxSize !== undefined ? percent(maxSize) : 100,
            };
        });
    }

    /**
     * compute the initial layout for the current panels: remembered, then defaultLayout, then default sizes
     */
    #mount() {
        if (!this.element) return;
        const orientation = this.orientation;
        this.panels = sortByOffset(orientation, this.panels);
        this.separators = sortByOffset(orientation, this.separators);

        const groupSize = this.size();
        const constraints = this.#calculateConstraints();
        const ids = this.panels.map(({ id }) => id);
        let defaultLayout = this.#options.defaultLayout();
        if (
            defaultLayout &&
            (Object.keys(defaultLayout).length !== ids.length || !ids.every((id) => id in defaultLayout!))
        )
            defaultLayout = undefined;
        const layout = validateLayout(
            this.inMemoryLayouts[this.panelKey()] ?? defaultLayout ?? calculateDefaultLayout(constraints),
            constraints,
        );

        const separatorPanels = new Map<string, [RegisteredPanel, RegisteredPanel]>();
        for (const region of calculateHitRegions(this))
            if (region.separator) separatorPanels.set(region.separator.id, region.panels);

        this.#observer?.disconnect();
        if (this.#observer) {
            this.#observer.observe(this.element);
            for (const panel of this.panels) if (panel.onResize) this.#observer.observe(panel.element);
        }

        this.#deferred = groupSize === 0;
        this.constraints = constraints;
        this.separatorPanels = separatorPanels;
        this.isMounted = true;
        this.setLayout(layout, true);
    }

    /**
     * group resized: re-derive pixel-based constraints and re-validate; panel resized: tell its onResize
     */
    #onResize(entries: ResizeObserverEntry[]) {
        for (const entry of entries) {
            if (entry.target === this.element) {
                if (this.size() === 0 || !this.isMounted) continue;
                const constraints = this.#calculateConstraints();
                const prevLayout = this.#deferred ? calculateDefaultLayout(constraints) : this.layout;
                const nextLayout = validateLayout(prevLayout, constraints);
                if (
                    !this.#deferred &&
                    layoutsEqual(prevLayout, nextLayout) &&
                    constraintsEqual(this.constraints, constraints)
                )
                    continue;
                this.#deferred = false;
                this.constraints = constraints;
                this.setLayout(nextLayout, interaction.state !== 'active');
            } else {
                const panel = this.panels.find((current) => current.element === entry.target);
                if (!panel?.onResize || !entry.borderBoxSize[0]) continue;
                const groupSize = this.size();
                const inPixels =
                    this.orientation === 'horizontal' ? panel.element.offsetWidth : panel.element.offsetHeight;
                const next = { asPercentage: formatLayoutNumber((inPixels / groupSize) * 100), inPixels };
                const prev = panel.prevSize;
                panel.prevSize = next;
                panel.onResize(next, panel.id, prev);
            }
        }
    }
}
