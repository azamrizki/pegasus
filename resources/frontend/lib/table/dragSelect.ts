/**
 * define types
 */
export interface DragSelectOptions<TBase> {
    /** how many rows the body has */
    count: () => number;
    /** whether the row at an index is selected */
    isSelected: (index: number) => boolean;
    /** the selection a gesture starts from, handed back to `apply` so rows the box leaves return to it */
    snapshot: () => TBase;
    /** set the rows at these indexes to `selected`, on top of `base` */
    apply: (indexes: number[], selected: boolean, base: TBase) => void;
    /** the positioned element the selection box is drawn in (the rows' scroll container); the tbody's parent otherwise */
    layer?: () => HTMLElement | null;
    /** the viewport band the rows show in (below a sticky head, above a sticky foot): dragging near its edges scrolls */
    edges?: () => { top: number; bottom: number };
}

interface Point {
    x: number;
    y: number;
}

/**
 * define variable
 */
const ROW = 'tr[data-index]';
const INTERACTIVE =
    'a, button, input, select, textarea, label, summary, [role="button"], [role="checkbox"], [role="menuitem"], [contenteditable="true"], [data-no-drag]';
const THRESHOLD = 4;
const EDGE = 48;
const MAX_SPEED = 18;

/**
 * dragSelect — an attachment for a table body (`{@attach dragSelect({...})}` on the tbody) that selects rows with a
 * selection box, like a design tool's canvas:
 *
 * - press on a row and drag: a box follows the pointer (`.data-table-marquee`, drawn in `layer`, with `data-mode`
 *   select | unselect, `data-count` = rows touched and `data-x` / `data-y` start | end = the pointer's corner, for its
 *   count badge) and every row it touches takes the opposite of the first row's state (so a box that starts on a
 *   selected row unselects); rows the box leaves go back to how they were. A plain click selects nothing. No text gets
 *   selected while dragging, and dragging near the top or bottom of `edges` scrolls the page (the box keeps growing).
 * - Shift + click a row (its checkbox included): the rows from the last clicked checkbox (or the last box) to this one
 *   take the opposite of this row's state.
 *
 * Buttons, links, menus and checkboxes keep their own click; touch keeps scrolling. Rows carry `data-index`.
 */
export function dragSelect<TBase>(options: DragSelectOptions<TBase>) {
    return (node: HTMLElement) => {
        let anchor: number | null = null;
        let start = -1;
        let selecting = true;
        let dragging = false;
        let base: TBase | null = null;
        let origin: Point = { x: 0, y: 0 };
        let pointer: Point = { x: 0, y: 0 };
        let painted = '';
        let box: HTMLDivElement | null = null;
        let frame = 0;
        let userSelect = '';
        /** measured once when the box appears, in layer coordinates: rows do not move while it is dragged */
        let rows: { index: number; top: number; bottom: number }[] = [];
        let limit = { width: 0, height: 0 };
        let drawn = { x: '', y: '', count: '' };

        const layer = (): HTMLElement => options.layer?.() ?? node.parentElement ?? node;

        const indexOf = (target: EventTarget | null): number | null => {
            const row = target instanceof Element ? target.closest<HTMLElement>(ROW) : null;
            if (!row || !node.contains(row)) return null;
            const index = Number(row.dataset.index);
            return Number.isInteger(index) ? index : null;
        };

        /** a viewport point in the layer's content coordinates, which stay put while the page or the layer scrolls */
        const local = (point: Point): Point => {
            const surface = layer();
            const rect = surface.getBoundingClientRect();
            return { x: point.x - rect.left + surface.scrollLeft, y: point.y - rect.top + surface.scrollTop };
        };

        const range = (from: number, to: number): number[] => {
            const last = options.count() - 1;
            const low = Math.max(0, Math.min(from, to));
            const high = Math.min(last, Math.max(from, to));
            return Array.from({ length: Math.max(0, high - low + 1) }, (_, offset) => low + offset);
        };

        /** set a data attribute of the box only when it changes (each change restyles it) */
        const mark = (key: keyof typeof drawn, value: string) => {
            if (!box || drawn[key] === value) return;
            drawn[key] = value;
            box.dataset[key] = value;
        };

        /**
         * one frame: scroll when the pointer is near an edge, draw the box from the press point to the pointer and
         * select the rows it touches. Reads the layout once, then only writes; frames run while the page auto scrolls.
         */
        const tick = () => {
            frame = 0;
            if (!dragging || !box || base === null) return;
            const band = options.edges?.() ?? { top: 0, bottom: window.innerHeight };
            let speed = 0;
            if (pointer.y < band.top + EDGE) speed = -Math.ceil(((band.top + EDGE - pointer.y) / EDGE) * MAX_SPEED);
            else if (pointer.y > band.bottom - EDGE)
                speed = Math.ceil(((pointer.y - band.bottom + EDGE) / EDGE) * MAX_SPEED);
            if (speed) window.scrollBy(0, Math.max(-MAX_SPEED, Math.min(MAX_SPEED, speed)));

            const end = local(pointer);
            const left = Math.max(0, Math.min(origin.x, end.x));
            const top = Math.max(0, Math.min(origin.y, end.y));
            const right = Math.min(limit.width, Math.max(origin.x, end.x));
            const bottom = Math.min(limit.height, Math.max(origin.y, end.y));
            box.style.transform = `translate3d(${left}px, ${top}px, 0)`;
            box.style.width = `${Math.max(0, right - left)}px`;
            box.style.height = `${Math.max(0, bottom - top)}px`;
            /** the corner under the pointer, where the count badge sits */
            mark('x', end.x < origin.x ? 'start' : 'end');
            mark('y', end.y < origin.y ? 'start' : 'end');

            const touched = rows.filter((row) => row.top < bottom && row.bottom > top).map((row) => row.index);
            mark('count', String(touched.length));
            const key = touched.join(',');
            if (key !== painted) {
                painted = key;
                options.apply(touched, selecting, base);
            }
            if (speed) schedule();
        };

        const schedule = () => {
            if (!frame) frame = requestAnimationFrame(tick);
        };

        const blockSelect = (event: Event) => event.preventDefault();

        const swallowClick = (event: MouseEvent) => {
            event.preventDefault();
            event.stopPropagation();
        };

        const begin = () => {
            dragging = true;
            node.dataset.dragging = '';
            userSelect = document.body.style.userSelect;
            document.body.style.userSelect = 'none';
            document.addEventListener('selectstart', blockSelect);
            window.getSelection()?.removeAllRanges();
            box = document.createElement('div');
            box.className = 'data-table-marquee';
            box.dataset.mode = selecting ? 'select' : 'unselect';
            box.setAttribute('aria-hidden', 'true');
            const surface = layer();
            const rect = surface.getBoundingClientRect();
            const offset = rect.top - surface.scrollTop;
            limit = { width: surface.scrollWidth, height: surface.scrollHeight };
            rows = [...node.querySelectorAll<HTMLElement>(ROW)].map((row) => {
                const bounds = row.getBoundingClientRect();
                return { index: Number(row.dataset.index), top: bounds.top - offset, bottom: bounds.bottom - offset };
            });
            surface.append(box);
            window.addEventListener('scroll', schedule, { passive: true });
        };

        const onMove = (event: PointerEvent) => {
            pointer = { x: event.clientX, y: event.clientY };
            if (!dragging) {
                const end = local(pointer);
                if (Math.hypot(end.x - origin.x, end.y - origin.y) < THRESHOLD) return;
                begin();
            }
            schedule();
        };

        const onUp = () => {
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', onUp);
            window.removeEventListener('pointercancel', onUp);
            window.removeEventListener('scroll', schedule);
            document.removeEventListener('selectstart', blockSelect);
            if (frame) cancelAnimationFrame(frame);
            frame = 0;
            if (dragging) {
                anchor = start;
                delete node.dataset.dragging;
                document.body.style.userSelect = userSelect;
                box?.remove();
                box = null;
                window.addEventListener('click', swallowClick, { capture: true, once: true });
                setTimeout(() => window.removeEventListener('click', swallowClick, { capture: true }), 0);
            }
            dragging = false;
            base = null;
            painted = '';
            rows = [];
            drawn = { x: '', y: '', count: '' };
        };

        const onDown = (event: PointerEvent) => {
            if (event.button !== 0 || event.pointerType === 'touch' || event.ctrlKey || event.metaKey || event.altKey)
                return;
            const index = indexOf(event.target);
            if (index === null) return;
            if (event.shiftKey) {
                /** keep Shift + click from selecting text; the click handler selects the range */
                if (anchor !== null) event.preventDefault();
                return;
            }
            if (event.target instanceof Element && event.target.closest(INTERACTIVE)) return;
            start = index;
            selecting = !options.isSelected(index);
            base = options.snapshot();
            pointer = { x: event.clientX, y: event.clientY };
            origin = local(pointer);
            window.addEventListener('pointermove', onMove);
            window.addEventListener('pointerup', onUp);
            window.addEventListener('pointercancel', onUp);
        };

        const onClick = (event: MouseEvent) => {
            const index = indexOf(event.target);
            if (index === null) return;
            const target = event.target instanceof Element ? event.target : null;
            const onCheckbox = Boolean(target?.closest('[role="checkbox"]'));
            if (event.shiftKey && anchor !== null && (onCheckbox || !target?.closest(INTERACTIVE))) {
                event.preventDefault();
                event.stopPropagation();
                window.getSelection()?.removeAllRanges();
                options.apply(range(anchor, index), !options.isSelected(index), options.snapshot());
                anchor = index;
            } else if (onCheckbox) {
                anchor = index;
            }
        };

        node.addEventListener('pointerdown', onDown);
        node.addEventListener('click', onClick, { capture: true });

        return () => {
            onUp();
            node.removeEventListener('pointerdown', onDown);
            node.removeEventListener('click', onClick, { capture: true });
        };
    };
}
