/**
 * define import
 */
import type { IconName } from '@/frontend/components/ui/icon';

import { router } from '@inertiajs/svelte';
import { createContext, flushSync, untrack } from 'svelte';

/**
 * define types
 */

/** one FormTab, as its FormTabs sees it (getters, so prop changes are followed) */
export interface FormTabItem {
    readonly value: string;
    readonly label: string;
    readonly icon?: IconName;
    /** validation keys (`email`, `address`, `items.*.name`) whose errors belong to this tab */
    readonly fields: string[];
}

/** one FormStep, as its FormSteps sees it */
export interface FormStepItem {
    readonly title: string;
    readonly description?: string;
    /** validation keys checked by Next and matched against the errors */
    readonly fields: string[];
}

/**
 * The panels of a FormTabs or a FormSteps, in the order they render. Panels register during their own init, so the
 * list is complete once the children ran; the registration is untracked because it happens inside the render.
 */
class PanelRegistry<T> {
    items = $state.raw<T[]>([]);

    /**
     * add a panel; call the returned function when it goes away
     */
    register = (item: T): (() => void) => {
        untrack(() => (this.items = [...this.items, item]));
        return () => untrack(() => (this.items = this.items.filter((entry) => entry !== item)));
    };

    /**
     * the position of a panel, -1 when it is not registered
     */
    indexOf = (item: T): number => this.items.indexOf(item);
}

/**
 * FormTabsState — the tabs of one FormTabs: the registered tabs and the active one (the first while none is chosen).
 */
export class FormTabsState extends PanelRegistry<FormTabItem> {
    #value: () => string | undefined;
    #select: (value: string) => void;
    #revealing = false;

    constructor(value: () => string | undefined, select: (value: string) => void) {
        super();
        this.#value = value;
        this.#select = select;
    }

    /** the active tab value */
    get active(): string | undefined {
        return this.#value() ?? this.items[0]?.value;
    }

    /**
     * The browser found an invalid control (`required`, ...) in this tab while checking the form: open the tab before
     * it tries to focus the control, else a hidden tab blocks the submit without a word. Only the first invalid
     * control of one check counts.
     */
    reveal = (value: string): void => {
        if (this.#revealing) return;
        this.#revealing = true;
        queueMicrotask(() => (this.#revealing = false));
        if (value === this.active) return;
        this.#select(value);
        flushSync();
    };
}

/**
 * FormStepsState — the steps of one FormSteps: the registered steps and the current one.
 */
export class FormStepsState extends PanelRegistry<FormStepItem> {
    #current: () => number;

    constructor(current: () => number) {
        super();
        this.#current = current;
    }

    /** the index of the visible step, kept inside the registered steps */
    get current(): number {
        return Math.max(0, Math.min(this.#current(), this.items.length - 1));
    }

    /** whether the visible step is the last one: the page shows its submit there */
    get last(): boolean {
        return this.current >= this.items.length - 1;
    }
}

/**
 * define export
 */
export const [getFormTabsContext, setFormTabsContext] = createContext<FormTabsState>();
export const [getFormStepsContext, setFormStepsContext] = createContext<FormStepsState>();

/**
 * whether an error key belongs to a field: the key itself, a nested key (`address` → `address.city`), with `*` matching
 * one segment (`items.*.name` → `items.2.name`)
 */
export function fieldMatches(key: string, field: string): boolean {
    const pattern = field.replace(/[.+?^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '[^.]+');
    return new RegExp(`^${pattern}(\\..+)?$`).test(key);
}

/**
 * how many error keys belong to any of the fields
 */
export function countErrors(errors: Record<string, string | undefined>, fields: string[]): number {
    if (fields.length === 0) return 0;
    return Object.keys(errors).filter((key) => errors[key] && fields.some((field) => fieldMatches(key, field))).length;
}

/**
 * Call `callback` with the errors of every submit the server rejected while `isOwnVisit` holds (the form is being sent;
 * Precognition does not visit, so it never fires here). Call it in `onMount` and return its cleanup.
 */
export function onSubmitErrors(
    isOwnVisit: () => boolean,
    callback: (errors: Record<string, string>) => void,
): () => void {
    return router.on('error', (event) => {
        if (isOwnVisit()) callback(event.detail.errors as Record<string, string>);
    });
}
