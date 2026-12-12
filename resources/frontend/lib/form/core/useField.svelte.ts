/**
 * define import
 */
import { getFormContext, getNamePrefix } from './context.svelte';
import { joinName } from './path';

/**
 * define types
 */
export interface FieldBinding<T> {
    /** the full dot path (`items.0.name`), the key of the value and of its errors */
    readonly name: string;
    /** the element id of the control, for the label */
    readonly id: string;
    /** the value in the form data */
    value: T;
    /** the server or Precognition error */
    readonly error: string | undefined;
    /** whether the control is disabled (form busy, form disabled, or the field's own `disabled`) */
    readonly disabled: boolean;
    /** whether the field passed Precognition validation */
    readonly valid: boolean;
    /** call on blur: validates text fields with Precognition */
    blur: () => void;
}

/**
 * useField — bind an element to its AppForm: the full name (with the ObjectElement / ListElement prefix), id, value,
 * error and disabled state. Call it during component init with getters, so prop changes are followed.
 *
 * ```ts
 * const field = useField<string>(() => name, () => disabled);
 * // <Input id={field.id} value={field.value ?? ''} oninput={(e) => (field.value = e.currentTarget.value)} onblur={field.blur} />
 * ```
 */
export function useField<T = unknown>(name: () => string, disabled: () => boolean = () => false): FieldBinding<T> {
    const form = getFormContext();
    const prefix = getNamePrefix();

    const fullName = $derived(joinName(prefix?.(), name()));

    return {
        get name() {
            return fullName;
        },
        get id() {
            return form.id(fullName);
        },
        get value() {
            return form.value(fullName) as T;
        },
        set value(next: T) {
            form.setValue(fullName, next);
        },
        get error() {
            return form.error(fullName);
        },
        get disabled() {
            return form.disabled || disabled();
        },
        get valid() {
            return form.valid(fullName);
        },
        blur: () => form.blur(fullName),
    };
}
