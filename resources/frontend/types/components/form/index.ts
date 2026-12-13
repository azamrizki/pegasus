/**
 * define import
 */
import type { ElementColumns } from '@/frontend/lib/form/core/columns';

/**
 * define types
 */

/** one grantable permission; `value` is its name following `resource.action` (`operator.read`) */
export interface PermissionItem {
    value: string;
    label?: string;
}

/** one sidebar row (RbacService::menuRows()): a leaf carries its permission prefix, a container carries none */
export interface ModuleOption {
    label: string;
    slug: string | null;
    depth: number;
}

/** the two layouts of the matrix: sidebar order, or one row per permission resource */
export type PermissionMatrixMode = 'module' | 'permission';

/** one option of FormSelect */
export interface FormSelectOption {
    value: string;
    label: string;
}

/**
 * The props every form element shares. `name` is a dot path into the useForm() data (`email`, `address.city`); inside
 * an ObjectElement or a ListElement row it is relative to that prefix.
 */
export interface ElementProps {
    name: string;
    label?: string;
    /** a muted line under the control */
    description?: string;
    /** shown in a tooltip next to the label */
    info?: string;
    /**
     * Vueform columns: `6`, `{ container: 6, label: 3 }`, `{ default: 12, md: 6 }`, ... (lib/form/core/columns.ts); without
     * it the compact elements take the system columns (`'auto'`) and the others the whole row
     */
    columns?: ElementColumns;
    /** the label beside the control instead of above it */
    horizontal?: boolean;
    /** marks the label with `*`; the server still decides */
    required?: boolean;
    disabled?: boolean;
    /** render the field only when this returns true; reads the whole form data */
    showIf?: (values: Record<string, unknown>) => boolean;
    class?: string;
}

/** one option of a choice element (select, radio group, checkbox group, toggle group, combobox) */
export interface ChoiceOption {
    value: string;
    label: string;
    description?: string;
    disabled?: boolean;
    /** a combobox group heading */
    group?: string;
}

/** one option of CardRadioElement / CardCheckboxElement */
export interface CardOption extends ChoiceOption {
    /** a registered icon name shown on the card (`tabler:rocket`) */
    icon?: string;
    /** a short tag beside the label */
    badge?: string;
}

/** a file a record already stores, shown by FileElement on an edit form; `value` (its stored path) is submitted unchanged */
export interface ExistingFile {
    value: string;
    name: string;
    url?: string;
    /** in bytes */
    size?: number;
    mime?: string;
}
