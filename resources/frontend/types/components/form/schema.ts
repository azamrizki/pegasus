/**
 * define import
 */
import type { ComponentProps } from 'svelte';
import type {
    ButtonElement,
    CardCheckboxElement,
    CardRadioElement,
    CheckboxElement,
    CheckboxGroupElement,
    ColorElement,
    ComboboxElement,
    DateElement,
    DateRangeElement,
    DatesElement,
    DateTimeElement,
    EditorElement,
    FileElement,
    FormSection,
    FormStep,
    FormTab,
    GroupElement,
    HiddenElement,
    IconElement,
    ListElement,
    MatrixElement,
    MoneyElement,
    MultiSelectElement,
    NumberElement,
    ObjectElement,
    OtpElement,
    PasswordElement,
    PermissionMatrixElement,
    PhoneElement,
    PinElement,
    RadioGroupElement,
    SelectElement,
    SignatureElement,
    SliderElement,
    StaticElement,
    SwitchElement,
    TagsElement,
    TextareaElement,
    TextElement,
    TimeElement,
    ToggleGroupElement,
} from '@/frontend/components/form';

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
