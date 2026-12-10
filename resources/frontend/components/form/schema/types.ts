/**
 * define import
 */
import type { ComponentProps } from 'svelte';
import type ButtonElement from '../elements/ButtonElement.svelte';
import type CardCheckboxElement from '../elements/CardCheckboxElement.svelte';
import type CardRadioElement from '../elements/CardRadioElement.svelte';
import type CheckboxElement from '../elements/CheckboxElement.svelte';
import type CheckboxGroupElement from '../elements/CheckboxGroupElement.svelte';
import type ColorElement from '../elements/ColorElement.svelte';
import type ComboboxElement from '../elements/ComboboxElement.svelte';
import type DateElement from '../elements/DateElement.svelte';
import type DateRangeElement from '../elements/DateRangeElement.svelte';
import type DateTimeElement from '../elements/DateTimeElement.svelte';
import type DatesElement from '../elements/DatesElement.svelte';
import type EditorElement from '../elements/EditorElement.svelte';
import type FileElement from '../elements/FileElement.svelte';
import type HiddenElement from '../elements/HiddenElement.svelte';
import type IconElement from '../elements/IconElement.svelte';
import type MatrixElement from '../elements/MatrixElement.svelte';
import type MoneyElement from '../elements/MoneyElement.svelte';
import type MultiSelectElement from '../elements/MultiSelectElement.svelte';
import type NumberElement from '../elements/NumberElement.svelte';
import type OtpElement from '../elements/OtpElement.svelte';
import type PasswordElement from '../elements/PasswordElement.svelte';
import type PermissionMatrixElement from '../elements/PermissionMatrixElement.svelte';
import type PhoneElement from '../elements/PhoneElement.svelte';
import type PinElement from '../elements/PinElement.svelte';
import type RadioGroupElement from '../elements/RadioGroupElement.svelte';
import type SelectElement from '../elements/SelectElement.svelte';
import type SignatureElement from '../elements/SignatureElement.svelte';
import type SliderElement from '../elements/SliderElement.svelte';
import type StaticElement from '../elements/StaticElement.svelte';
import type SwitchElement from '../elements/SwitchElement.svelte';
import type TagsElement from '../elements/TagsElement.svelte';
import type TextElement from '../elements/TextElement.svelte';
import type TextareaElement from '../elements/TextareaElement.svelte';
import type TimeElement from '../elements/TimeElement.svelte';
import type ToggleGroupElement from '../elements/ToggleGroupElement.svelte';
import type FormSection from '../layout/FormSection.svelte';
import type FormStep from '../layout/FormStep.svelte';
import type GroupElement from '../layout/GroupElement.svelte';
import type FormTab from '../layout/FormTab.svelte';
import type ListElement from '../layout/ListElement.svelte';
import type ObjectElement from '../layout/ObjectElement.svelte';

/**
 * define types
 */

/** the props of a component without its snippets (`children`, `item`), which the schema renders itself */
type Plain<T> = Omit<T, 'children' | 'item'>;

/** element type → the element's props */
export interface FormSchemaElements {
    /** `type` picks the element, so the input type of a text field is `inputType` (`email`, `url`, ...) */
    text: Omit<ComponentProps<typeof TextElement>, 'type'> & { inputType?: ComponentProps<typeof TextElement>['type'] };
    password: ComponentProps<typeof PasswordElement>;
    number: ComponentProps<typeof NumberElement>;
    textarea: ComponentProps<typeof TextareaElement>;
    editor: ComponentProps<typeof EditorElement>;
    select: ComponentProps<typeof SelectElement>;
    combobox: ComponentProps<typeof ComboboxElement>;
    multiselect: ComponentProps<typeof MultiSelectElement>;
    tags: ComponentProps<typeof TagsElement>;
    checkbox: ComponentProps<typeof CheckboxElement>;
    checkboxgroup: ComponentProps<typeof CheckboxGroupElement>;
    radiogroup: ComponentProps<typeof RadioGroupElement>;
    switch: ComponentProps<typeof SwitchElement>;
    togglegroup: ComponentProps<typeof ToggleGroupElement>;
    slider: ComponentProps<typeof SliderElement>;
    date: ComponentProps<typeof DateElement>;
    daterange: ComponentProps<typeof DateRangeElement>;
    time: ComponentProps<typeof TimeElement>;
    datetime: ComponentProps<typeof DateTimeElement>;
    pin: ComponentProps<typeof PinElement>;
    otp: ComponentProps<typeof OtpElement>;
    file: ComponentProps<typeof FileElement>;
    hidden: ComponentProps<typeof HiddenElement>;
    icon: ComponentProps<typeof IconElement>;
    permissionmatrix: ComponentProps<typeof PermissionMatrixElement>;
    static: Plain<ComponentProps<typeof StaticElement>>;
    cardradio: ComponentProps<typeof CardRadioElement>;
    cardcheckbox: ComponentProps<typeof CardCheckboxElement>;
    money: ComponentProps<typeof MoneyElement>;
    color: ComponentProps<typeof ColorElement>;
    dates: ComponentProps<typeof DatesElement>;
    /** `type` picks the element, so the kind of matrix is `matrixType` (`radio` / `checkbox`) */
    matrix: Omit<ComponentProps<typeof MatrixElement>, 'type'> & {
        matrixType?: ComponentProps<typeof MatrixElement>['type'];
    };
    phone: ComponentProps<typeof PhoneElement>;
    signature: ComponentProps<typeof SignatureElement>;
    button: Plain<ComponentProps<typeof ButtonElement>>;
}

/** one field of a schema: `{ type: 'text', name: 'email', label: 'Email' }` */
export type FormSchemaField = {
    [K in keyof FormSchemaElements]: { type: K } & FormSchemaElements[K];
}[keyof FormSchemaElements];

/** a titled block (FormSection) */
export type FormSchemaSection = { type: 'section'; children: FormSchemaItem[] } & Plain<
    ComponentProps<typeof FormSection>
>;

/** fields side by side in one labelled cell, names unchanged (GroupElement) */
export type FormSchemaGroup = { type: 'group'; children: FormSchemaItem[] } & Plain<
    ComponentProps<typeof GroupElement>
>;

/** fields under a dot-path prefix (ObjectElement) */
export type FormSchemaObject = { type: 'object'; children: FormSchemaItem[] } & Plain<
    ComponentProps<typeof ObjectElement>
>;

/** a repeater (ListElement); `item` are the fields of one row, named relative to the row */
export type FormSchemaList = { type: 'list'; item: FormSchemaItem[] } & Plain<ComponentProps<typeof ListElement>>;

/** tabs (FormTabs); each tab lists its own items */
export type FormSchemaTabs = {
    type: 'tabs';
    tabs: ({ children: FormSchemaItem[] } & Plain<ComponentProps<typeof FormTab>>)[];
};

/** a wizard (FormSteps): use it with `<AppForm actions={null}>`, the steps render their own buttons */
export type FormSchemaSteps = {
    type: 'steps';
    submitLabel?: string;
    steps: ({ children: FormSchemaItem[] } & Plain<ComponentProps<typeof FormStep>>)[];
};

/** anything a schema may hold */
export type FormSchemaItem =
    | FormSchemaField
    | FormSchemaSection
    | FormSchemaGroup
    | FormSchemaObject
    | FormSchemaList
    | FormSchemaTabs
    | FormSchemaSteps;
