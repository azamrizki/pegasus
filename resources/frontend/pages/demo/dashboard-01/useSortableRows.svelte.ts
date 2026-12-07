/**
 * define import
 */
import type { Attachment } from 'svelte/attachments';

/**
 * useSortableRows — the part of dnd-kit (core 6 + sortable 10) the dashboard-01 table uses: a DndContext with the
 * mouse, touch and keyboard sensors, closestCenter collision detection and restrictToVerticalAxis, around a
 * SortableContext with verticalListSortingStrategy and no DragOverlay. Rows are dragged by a handle.
 *
 * ```ts
 * const sortable = useSortableRows({ get items() { return ids; }, onDragEnd: (activeId, overId) => … });
 * ```
 * - `{@attach sortable.row(id)}` on each row element (the sortable node), `sortable.rowStyle(id)` as its style and
 *   `sortable.isDragging(id)` for `data-dragging`.
 * - `{...sortable.handleProps(id)}` on the drag handle (dnd-kit's `attributes` + `listeners`).
 * - `sortable.describedById` / `sortable.liveRegionId` / `sortable.announcement` for the accessibility markup.
 */

/**
 * define types
 */
export type SortableId = number | string;

export interface SortableRowsOptions {
    /** every sortable id in data order (SortableContext's `items`) */
    readonly items: SortableId[];
    /** called on drop, like DndContext's onDragEnd with `active.id` and `over?.id` */
    onDragEnd: (activeId: SortableId, overId: SortableId | null) => void;
    /** DndContext's `id`, used as the id of the hidden instructions */
    readonly id: string;
}

interface Rect {
    top: number;
    height: number;
}

interface ActiveDrag {
    id: SortableId;
    index: number;
    keyboard: boolean;
    /** document-relative rects of the rendered rows, measured when the drag starts (dnd-kit's droppableRects) */
    rects: Map<SortableId, Rect>;
    /** pointer clientY when the drag started (0 for the keyboard) */
    origin: number;
    /** window scroll when the drag started */
    scrollStart: number;
    /** the dragged row's client top when the drag started (the keyboard sensor's coordinates) */
    clientTop: number;
}

interface Settle {
    activeIndex: number;
    overIndex: number;
}

/**
 * define variable
 */
const TRANSITION = 'transform 200ms ease';
const KEYBOARD_STEP = 25;
const START_KEYS = ['Space', 'Enter'];
const END_KEYS = ['Space', 'Enter', 'Tab'];
const CANCEL_KEYS = ['Escape'];
const INSTRUCTIONS =
    '\n    To pick up a draggable item, press the space bar.\n    While dragging, use the arrow keys to move the item.\n    Press space again to drop the item in its new position, or press escape to cancel.\n  ';

let liveRegionCount = -1;

/**
 * dnd-kit's arrayMove: the list with one item moved from one index to another
 */
export function arrayMove<T>(array: T[], from: number, to: number): T[] {
    const next = array.slice();
    next.splice(to < 0 ? next.length + to : to, 0, next.splice(from, 1)[0]);
    return next;
}

/**
 * SortableRows — the drag state of one sortable list. Create it with `useSortableRows(options)`.
 */
export class SortableRows {
    readonly #options: SortableRowsOptions;
    readonly #nodes = new Map<SortableId, HTMLElement>();
    readonly liveRegionId = `DndLiveRegion-${++liveRegionCount}`;
    readonly instructions = INSTRUCTIONS;

    active = $state.raw<ActiveDrag | null>(null);
    /** the sensor's translation (pointer delta, or the keyboard's coordinates delta) */
    offset = $state(0);
    /** how far the window scrolled since the drag started (dnd-kit's scroll adjustment) */
    scrollDelta = $state(0);
    announcement = $state('');
    #settle = $state.raw<Settle | null>(null);
    #lastOver: SortableId | null = null;
    #detach: (() => void) | null = null;
    #autoScroll: { timer: ReturnType<typeof setInterval> | undefined; forward: boolean; backward: boolean } = {
        timer: undefined,
        forward: false,
        backward: false,
    };
    #stopScroll: (() => void) | null = null;

    /** the dragged row's translation */
    readonly deltaY = $derived(this.offset + this.scrollDelta);

    /** closestCenter: the rendered row whose original center is nearest to the dragged row's center */
    readonly overId = $derived.by((): SortableId | null => {
        const active = this.active;
        if (!active) return null;
        const activeRect = active.rects.get(active.id);
        if (!activeRect) return null;
        const center = activeRect.top + this.deltaY + activeRect.height / 2;
        let best: SortableId | null = null;
        let bestDistance = Infinity;
        for (const [id, rect] of active.rects) {
            const distance = Math.abs(rect.top + rect.height / 2 - center);
            if (distance < bestDistance) {
                best = id;
                bestDistance = distance;
            }
        }
        return best;
    });

    readonly #overIndex = $derived.by(() => (this.overId === null ? -1 : this.#options.items.indexOf(this.overId)));

    /** sortedRects: the measured rects in item order (undefined for rows that aren't rendered) */
    readonly #sortedRects = $derived.by(() => {
        const active = this.active;
        return active ? this.#options.items.map((id) => active.rects.get(id)) : [];
    });

    constructor(options: SortableRowsOptions) {
        this.#options = options;
    }

    get describedById(): string {
        return this.#options.id;
    }

    /**
     * whether this id is the row being dragged
     */
    isDragging(id: SortableId): boolean {
        return this.active?.id === id;
    }

    /**
     * the attachment that registers a row element (the sortable node)
     */
    row(id: SortableId): Attachment<HTMLElement> {
        return (node) => {
            this.#nodes.set(id, node);
            return () => {
                if (this.#nodes.get(id) === node) this.#nodes.delete(id);
            };
        };
    }

    /**
     * the row's inline transform and transition (useSortable's `transform` / `transition` through CSS.*.toString)
     */
    rowStyle(id: SortableId): string | undefined {
        const y = this.#translateY(id);
        const transition = this.#transition(id);
        const parts: string[] = [];
        if (y !== null) parts.push(`transform: translate3d(0px, ${Math.round(y)}px, 0) scaleX(1) scaleY(1);`);
        if (transition) parts.push(`transition: ${transition};`);
        return parts.length ? parts.join(' ') : undefined;
    }

    /**
     * the drag handle's attributes and listeners (useSortable's `attributes` + `listeners`)
     */
    handleProps(id: SortableId): Record<string, unknown> {
        return {
            role: 'button',
            tabindex: 0,
            'aria-disabled': false,
            'aria-pressed': this.isDragging(id) ? true : undefined,
            'aria-roledescription': 'sortable',
            'aria-describedby': this.describedById,
            onmousedown: (event: MouseEvent) => this.#onMouseDown(id, event),
            ontouchstart: (event: TouchEvent) => this.#onTouchStart(id, event),
            onkeydown: (event: KeyboardEvent) => this.#onKeyDown(id, event),
        };
    }

    /**
     * the vertical translation of a row while sorting (null = no transform)
     */
    #translateY(id: SortableId): number | null {
        const active = this.active;
        const overIndex = this.#overIndex;
        if (!active || active.index < 0 || overIndex < 0) return null;
        if (id === active.id) return this.deltaY;
        return verticalListSortingStrategy(this.#sortedRects, active.index, this.#options.items.indexOf(id), overIndex);
    }

    /**
     * the row's transition: on while sorting (not on a pointer-dragged source), and while displaced rows slide back
     * after a cancelled drag
     */
    #transition(id: SortableId): string | undefined {
        const active = this.active;
        if (active) return id === active.id && !active.keyboard ? undefined : TRANSITION;
        const settle = this.#settle;
        if (!settle) return undefined;
        const index = this.#options.items.indexOf(id);
        const newIndex = arrayMove(this.#options.items, settle.activeIndex, settle.overIndex).indexOf(id);
        return newIndex !== index ? TRANSITION : undefined;
    }

    /**
     * MouseSensor activator: any button but the right one starts the drag at once
     */
    #onMouseDown(id: SortableId, event: MouseEvent) {
        if (event.button === 2 || this.active) return;
        this.#start(id, false, event.clientY);
        const move = (moveEvent: MouseEvent) => {
            moveEvent.preventDefault();
            this.#pointerMove(moveEvent.clientY);
        };
        const end = () => this.#end();
        this.#listenPointer('mousemove', move as EventListener, 'mouseup', end);
    }

    /**
     * TouchSensor activator: a single touch starts the drag at once; the page doesn't scroll while dragging
     */
    #onTouchStart(id: SortableId, event: TouchEvent) {
        if (event.touches.length > 1 || this.active) return;
        this.#start(id, false, event.touches[0].clientY);
        const move = (moveEvent: TouchEvent) => {
            if (moveEvent.cancelable) moveEvent.preventDefault();
            const touch = moveEvent.touches[0];
            if (touch) this.#pointerMove(touch.clientY);
        };
        const end = () => this.#end();
        this.#listenPointer('touchmove', move as EventListener, 'touchend', end, 'touchcancel');
    }

    /**
     * the window listeners of a pointer drag (AbstractPointerSensor): move, end, Escape cancels, no text selection
     */
    #listenPointer(moveName: string, move: EventListener, endName: string, end: EventListener, cancelName?: string) {
        const cancel = () => this.#cancel();
        const keydown = (event: KeyboardEvent) => {
            if (event.code === 'Escape') cancel();
        };
        const prevent = (event: Event) => event.preventDefault();
        const clearSelection = () => document.getSelection()?.removeAllRanges();
        const stopClick = (event: Event) => event.stopPropagation();
        clearSelection();
        window.addEventListener(moveName, move, { passive: false });
        window.addEventListener(endName, end);
        if (cancelName) window.addEventListener(cancelName, cancel);
        window.addEventListener('resize', cancel);
        window.addEventListener('dragstart', prevent);
        window.addEventListener('contextmenu', prevent);
        window.addEventListener('keydown', keydown);
        document.addEventListener('visibilitychange', cancel);
        document.addEventListener('selectionchange', clearSelection);
        document.addEventListener('click', stopClick, { capture: true });
        this.#detach = () => {
            window.removeEventListener(moveName, move);
            window.removeEventListener(endName, end);
            if (cancelName) window.removeEventListener(cancelName, cancel);
            window.removeEventListener('resize', cancel);
            window.removeEventListener('dragstart', prevent);
            window.removeEventListener('contextmenu', prevent);
            window.removeEventListener('keydown', keydown);
            document.removeEventListener('visibilitychange', cancel);
            document.removeEventListener('selectionchange', clearSelection);
            setTimeout(() => document.removeEventListener('click', stopClick, { capture: true }));
        };
    }

    /**
     * KeyboardSensor: Space/Enter picks the row up; arrows move it 25px; Space/Enter/Tab drops, Escape cancels
     */
    #onKeyDown(id: SortableId, event: KeyboardEvent) {
        if (this.active || !START_KEYS.includes(event.code)) return;
        event.preventDefault();
        this.#scrollIntoViewIfNeeded(this.#nodes.get(id));
        this.#start(id, true, 0);
        const keydown = (keyEvent: KeyboardEvent) => {
            if (END_KEYS.includes(keyEvent.code)) {
                keyEvent.preventDefault();
                this.#end();
            } else if (CANCEL_KEYS.includes(keyEvent.code)) {
                keyEvent.preventDefault();
                this.#cancel();
            } else if (keyEvent.code === 'ArrowDown' || keyEvent.code === 'ArrowUp') {
                this.#keyboardMove(keyEvent);
            } else if (keyEvent.code === 'ArrowLeft' || keyEvent.code === 'ArrowRight') {
                keyEvent.preventDefault();
            }
        };
        const cancel = () => this.#cancel();
        /** like the sensor, listen from the next task so the activating keydown isn't seen again */
        const timer = setTimeout(() => document.addEventListener('keydown', keydown));
        window.addEventListener('resize', cancel);
        document.addEventListener('visibilitychange', cancel);
        this.#detach = () => {
            clearTimeout(timer);
            document.removeEventListener('keydown', keydown);
            window.removeEventListener('resize', cancel);
            document.removeEventListener('visibilitychange', cancel);
        };
    }

    /**
     * a pointer drag moved: follow the pointer, then auto-scroll the window like dnd-kit's useAutoScroller (pointer
     * activator, 20% edge threshold, acceleration 10 every 5ms, only in a direction the pointer has moved in)
     */
    #pointerMove(clientY: number) {
        const active = this.active;
        if (!active) return;
        const offset = clientY - active.origin;
        if (offset > this.offset) this.#autoScroll.forward = true;
        if (offset < this.offset) this.#autoScroll.backward = true;
        this.#moveTo(offset);
        const scroller = document.scrollingElement ?? document.documentElement;
        const height = window.innerHeight;
        const threshold = height * 0.2;
        const isTop = scroller.scrollTop <= 0;
        const isBottom = scroller.scrollTop >= scroller.scrollHeight - scroller.clientHeight;
        let step = 0;
        if (!isTop && clientY <= threshold) {
            if (this.#autoScroll.backward) step = -10 * Math.abs((threshold - clientY) / threshold);
        } else if (!isBottom && clientY >= height - threshold) {
            if (this.#autoScroll.forward) step = 10 * Math.abs((height - threshold - clientY) / threshold);
        }
        this.#stopAutoScroll();
        if (step) this.#autoScroll.timer = setInterval(() => window.scrollBy(0, step), 5);
    }

    /**
     * stop the auto-scroll interval
     */
    #stopAutoScroll() {
        clearInterval(this.#autoScroll.timer);
        this.#autoScroll.timer = undefined;
    }

    /**
     * the default keyboard coordinate getter (25px per arrow) with the sensor's window scrolling: while the row is
     * past the middle of the viewport in the arrow's direction and the window can scroll, the window scrolls instead
     * (the row follows through the scroll adjustment)
     */
    #keyboardMove(event: KeyboardEvent) {
        const active = this.active;
        if (!active) return;
        const down = event.code === 'ArrowDown';
        const current = active.clientTop + this.offset;
        const next = current + (down ? KEYBOARD_STEP : -KEYBOARD_STEP);
        const scroller = document.scrollingElement ?? document.documentElement;
        const viewport = window.innerHeight;
        const maxScroll = scroller.scrollHeight - scroller.clientHeight;
        const clamped = down
            ? Math.min(viewport / 2, Math.max(0, next))
            : Math.min(viewport, Math.max(viewport / 2, next));
        const canScroll = down ? scroller.scrollTop < maxScroll : scroller.scrollTop > 0;
        let scrollAdjust = 0;
        if (canScroll && clamped !== next) {
            const target = scroller.scrollTop + (next - current);
            if (down ? target <= maxScroll : target >= 0) {
                /** as in the sensor, this branch doesn't prevent the key's default (the browser's own arrow scroll) */
                window.scrollTo({ top: target, behavior: 'smooth' });
                return;
            }
            scrollAdjust = down ? scroller.scrollTop - maxScroll : scroller.scrollTop;
            if (scrollAdjust) window.scrollBy({ top: -scrollAdjust, behavior: 'smooth' });
        }
        event.preventDefault();
        this.#moveTo(next - active.clientTop + scrollAdjust);
    }

    /**
     * dnd-kit's scrollIntoViewIfNeeded: center the row only when it is entirely out of the viewport
     */
    #scrollIntoViewIfNeeded(node: HTMLElement | undefined) {
        if (!node) return;
        const { top, left, bottom, right } = node.getBoundingClientRect();
        if (bottom <= 0 || right <= 0 || top >= window.innerHeight || left >= window.innerWidth) {
            node.scrollIntoView({ block: 'center', inline: 'center' });
        }
    }

    /**
     * measure the rendered rows and make the row active
     */
    #start(id: SortableId, keyboard: boolean, origin: number) {
        const rects = new Map<SortableId, Rect>();
        for (const itemId of this.#options.items) {
            const node = this.#nodes.get(itemId);
            if (!node) continue;
            const rect = node.getBoundingClientRect();
            rects.set(itemId, { top: rect.top + window.scrollY, height: rect.height });
        }
        this.#settle = null;
        this.offset = 0;
        this.scrollDelta = 0;
        const scrollStart = window.scrollY;
        const clientTop = (rects.get(id)?.top ?? scrollStart) - scrollStart;
        this.active = { id, index: this.#options.items.indexOf(id), keyboard, rects, origin, scrollStart, clientTop };
        const onScroll = () => {
            this.scrollDelta = window.scrollY - scrollStart;
            if (this.overId !== this.#lastOver) this.#announceOver();
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        this.#stopScroll = () => window.removeEventListener('scroll', onScroll);
        this.#announce(`Picked up draggable item ${id}.`);
        this.#announceOver();
    }

    /**
     * drop: report active/over (the rows snap to their new places, as without a DragOverlay)
     */
    #end() {
        const active = this.active;
        if (!active) return;
        const overId = this.overId;
        this.#finish(active, -1);
        this.#announce(
            overId !== null
                ? `Draggable item ${active.id} was dropped over droppable area ${overId}`
                : `Draggable item ${active.id} was dropped.`,
        );
        this.#options.onDragEnd(active.id, overId);
    }

    /**
     * cancel: everything slides back
     */
    #cancel() {
        const active = this.active;
        if (!active) return;
        this.#finish(active, this.#overIndex);
        this.#announce(`Dragging was cancelled. Draggable item ${active.id} was dropped.`);
    }

    /**
     * stop listening, clear the drag, let displaced rows slide back to `overIndex` (cancel) and restore keyboard
     * focus on the row's first focusable element (RestoreFocus). React reorders the rows without detaching the
     * focused handle, so it never scrolls; a keyed each moves the dragged row itself, hence preventScroll.
     */
    #finish(active: ActiveDrag, overIndex: number) {
        this.#detach?.();
        this.#detach = null;
        this.#stopScroll?.();
        this.#stopScroll = null;
        this.#stopAutoScroll();
        this.#autoScroll.forward = this.#autoScroll.backward = false;
        this.active = null;
        this.offset = 0;
        this.scrollDelta = 0;
        this.#lastOver = null;
        /** like useSortable, the transition stays on the slid-back rows until the next drag */
        if (overIndex >= 0 && active.index >= 0) this.#settle = { activeIndex: active.index, overIndex };
        if (!active.keyboard) return;
        const handle = document.activeElement;
        requestAnimationFrame(() => {
            const node = this.#nodes.get(active.id);
            if (!node || (handle && node.contains(handle) && document.activeElement === handle)) return;
            node.querySelector<HTMLElement>(
                'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])',
            )?.focus({ preventScroll: true });
        });
    }

    /**
     * move the dragged row (restricted to the vertical axis) and announce a new row under it
     */
    #moveTo(offset: number) {
        this.offset = offset;
        if (this.overId !== this.#lastOver) this.#announceOver();
    }

    /**
     * onDragOver: announce the row under the dragged one
     */
    #announceOver() {
        const active = this.active;
        if (!active) return;
        const overId = this.overId;
        this.#lastOver = overId;
        this.#announce(
            overId !== null
                ? `Draggable item ${active.id} was moved over droppable area ${overId}.`
                : `Draggable item ${active.id} is no longer over a droppable area.`,
        );
    }

    /**
     * set the live region text
     */
    #announce(text: string) {
        this.announcement = text;
    }
}

/**
 * verticalListSortingStrategy for a row that isn't the dragged one
 */
function verticalListSortingStrategy(
    rects: (Rect | undefined)[],
    activeIndex: number,
    index: number,
    overIndex: number,
): number {
    const activeRect = rects[activeIndex];
    if (!activeRect) return 0;
    const gap = itemGap(rects, index, activeIndex);
    if (index > activeIndex && index <= overIndex) return -activeRect.height - gap;
    if (index < activeIndex && index >= overIndex) return activeRect.height + gap;
    return 0;
}

/**
 * the space between a row and its neighbour (dnd-kit's getItemGap)
 */
function itemGap(rects: (Rect | undefined)[], index: number, activeIndex: number): number {
    const current = rects[index];
    const previous = rects[index - 1];
    const next = rects[index + 1];
    if (!current) return 0;
    if (activeIndex < index) {
        return previous
            ? current.top - (previous.top + previous.height)
            : next
              ? next.top - (current.top + current.height)
              : 0;
    }
    return next
        ? next.top - (current.top + current.height)
        : previous
          ? current.top - (previous.top + previous.height)
          : 0;
}

/**
 * create the sortable state during component initialisation
 */
export function useSortableRows(options: SortableRowsOptions): SortableRows {
    return new SortableRows(options);
}
