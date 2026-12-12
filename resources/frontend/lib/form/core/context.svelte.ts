/**
 * define import
 */
import type { InertiaFormProps, InertiaPrecognitiveForm } from '@inertiajs/svelte';

import type { ElementColumns } from './columns';

import { createContext } from 'svelte';
import { getPath, setPath, toIdFragment } from './path';

/**
 * define types
 */

/**
 * a useForm() store, with or without Precognition: any typed store converts to it (`<AppForm {form}>`); the kit reads
 * and writes the data by dot path, so the fields themselves are not typed here
 */
export type AnyForm = InertiaFormProps<any> & // eslint-disable-line @typescript-eslint/no-explicit-any
    Partial<
        Pick<
            InertiaPrecognitiveForm<any>, // eslint-disable-line @typescript-eslint/no-explicit-any
            'validate' | 'touch' | 'touched' | 'invalid' | 'valid' | 'validating'
        >
    >;

/** when Precognition validates a field: on blur (text fields), on every change, or never */
export type PrecognitiveMode = 'blur' | 'change' | false;

/** what AppForm or FieldScope hands the context, read lazily so prop changes reach the fields */
export interface FormContextSource {
    /** the object the fields read and write by dot path: the useForm() store, or FieldScope's `value` */
    data: () => Record<string, unknown>;
    /** the errors by dot path */
    errors: () => Record<string, string | undefined>;
    /** replace every error (ListElement moves row errors with their rows) */
    setErrors: (errors: Record<string, string>) => void;
    /** whether the data is being sent */
    processing: () => boolean;
    /** the useForm() store behind an AppForm; null in a FieldScope */
    form: () => AnyForm | null;
    id: () => string;
    precognitive: () => PrecognitiveMode;
    disabled: () => boolean;
    /** the form's `columns`, merged under each element's own */
    columns: () => ElementColumns | undefined;
    /** a field changed through its element (FieldScope's `onchange`) */
    changed?: (name: string, value: unknown) => void;
    /** back to the initial values (ButtonElement `reset`) */
    reset?: () => void;
}

/**
 * FormContextState — the AppForm or FieldScope a field sits in: reads and writes its data by dot path, its server and
 * Precognition errors, the busy state and the id prefix. One instance per AppForm / FieldScope, shared through context.
 */
export class FormContextState {
    #source: FormContextSource;

    /** work in progress that must finish before the form may be sent (file uploads) */
    pending = $state(0);

    constructor(source: FormContextSource) {
        this.#source = source;
    }

    /** the useForm() store of an AppForm; null in a FieldScope */
    get form(): AnyForm | null {
        return this.#source.form();
    }

    /** the whole data, for `showIf` conditions */
    get values(): Record<string, unknown> {
        return this.#source.data();
    }

    /** the errors by dot path */
    get errors(): Record<string, string | undefined> {
        return this.#source.errors();
    }

    /** whether the data is being sent */
    get processing(): boolean {
        return this.#source.processing();
    }

    /** fields are disabled while the form is sent, or when AppForm / FieldScope is disabled */
    get disabled(): boolean {
        return this.#source.disabled() || this.processing;
    }

    /** the default columns of the elements (Vueform's form-level `columns`) */
    get columns(): ElementColumns | undefined {
        return this.#source.columns();
    }

    /** whether this form validates through Precognition */
    get precognitive(): PrecognitiveMode {
        return typeof this.form?.validate === 'function' ? this.#source.precognitive() : false;
    }

    /** whether an element still works on its value (an upload in flight); the form waits for it */
    get busy(): boolean {
        return this.pending > 0;
    }

    /**
     * register work the submit must wait for; call the returned function once it is done
     */
    begin = (): (() => void) => {
        this.pending += 1;
        let done = false;
        return () => {
            if (done) return;
            done = true;
            this.pending -= 1;
        };
    };

    /**
     * a stable element id for a field
     */
    id = (name: string): string => `${this.#source.id()}-${toIdFragment(name)}`;

    /**
     * the value at a dot path
     */
    value = (name: string): unknown => getPath(this.#source.data(), name);

    /**
     * the user changed a field: write the value at its dot path, tell FieldScope, and with Precognition on change
     * validate it
     */
    setValue = (name: string, value: unknown): void => {
        setPath(this.#source.data(), name, value);
        this.#source.changed?.(name, value);
        if (this.precognitive === 'change') this.validate(name);
    };

    /**
     * write a value the kit itself fills in (a default, an empty object or array), without validating or `onchange`
     */
    write = (name: string, value: unknown): void => {
        setPath(this.#source.data(), name, value);
    };

    /**
     * replace every error
     */
    setErrors = (errors: Record<string, string>): void => {
        this.#source.setErrors(errors);
    };

    /**
     * back to the initial values and no errors (ButtonElement `reset`)
     */
    reset = (): void => {
        this.#source.reset?.();
    };

    /**
     * the field left focus: with Precognition on blur, validate it
     */
    blur = (name: string): void => {
        if (this.precognitive === 'blur') this.validate(name);
    };

    /**
     * Ask the server to validate one field now (no-op without Precognition). A `confirmed` pair is checked as one:
     * `password` waits until `password_confirmation` holds something (else the mismatch shows before it is typed),
     * and the confirmation validates `password`, which carries the error.
     */
    validate = (name: string): void => {
        if (!this.precognitive) return;
        const data = this.#source.data();
        const confirmation = getPath(data, `${name}_confirmation`);
        if (confirmation !== undefined && (confirmation === '' || confirmation === null)) return;
        const base = name.endsWith('_confirmation') ? name.slice(0, -'_confirmation'.length) : null;
        const target = base !== null && getPath(data, base) !== undefined ? base : name;
        this.form?.validate?.(target as never);
    };

    /**
     * the error of a field, else the first error of its items (`tags.2`, `files.0.size`)
     */
    error = (name: string): string | undefined => {
        const errors = this.errors;
        if (errors[name]) return errors[name];
        const prefix = `${name}.`;
        const nested = Object.keys(errors).find((key) => key.startsWith(prefix) && errors[key]);
        return nested ? errors[nested] : undefined;
    };

    /**
     * whether a field passed Precognition validation (only once it was validated)
     */
    valid = (name: string): boolean => {
        const form = this.form;
        return !!form?.valid && !!form.touched?.(name as never) && form.valid(name as never);
    };
}

/**
 * define export
 */
export const [getFormContext, setFormContext] = createContext<FormContextState>();

/**
 * The dot-path prefix of the fields inside an ObjectElement or a ListElement row (`address`, `items.2`); empty at the
 * top level. A getter, so a row that moves keeps its fields pointing at the right index.
 */
export const [getNamePrefixContext, setNamePrefixContext] = createContext<() => string>();

/**
 * Set by FormActions: ButtonElements inside a button row render only their button, without the field frame.
 */
export const [getButtonRowContext, setButtonRowContext] = createContext<true>();

/**
 * whether a component sits in a FormActions row
 */
export function inButtonRow(): boolean {
    try {
        return getButtonRowContext();
    } catch {
        return false;
    }
}

/**
 * the name prefix of the enclosing ObjectElement or ListElement row, or null at the top level of the form
 */
export function getNamePrefix(): (() => string) | null {
    try {
        return getNamePrefixContext();
    } catch {
        return null;
    }
}

/**
 * the AppForm or FieldScope around a component, or null outside both (ButtonElement works on its own too)
 */
export function findFormContext(): FormContextState | null {
    try {
        return getFormContext();
    } catch {
        return null;
    }
}
