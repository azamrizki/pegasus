<!--
@component
FormSchema — renders form elements from data, like Vueform's schema mode: each item has a `type` (`text`, `select`,
`date`, `file`, `editor`, `button`, ... or `section`, `group`, `object`, `list`, `tabs`, `steps`) and the props of that element. Put it
inside an AppForm; a schema can live in a prop sent by Laravel or in a constant of the page.

```svelte
<script lang="ts">
    const form = useForm(BrandController.store(), { name: '', type: '', contacts: [] });
    const schema: FormSchemaItem[] = [
        { type: 'text', name: 'name', label: t('brand.fields.name'), required: true },
        { type: 'select', name: 'type', label: t('brand.fields.type'), options: types },
        { type: 'list', name: 'contacts', label: t('brand.fields.contacts'), item: [{ type: 'text', inputType: 'email', name: 'email' }] },
    ];
</script>

<AppForm {form}><FormSchema items={schema} /></AppForm>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Component } from 'svelte';
    import type { FormSchemaElements, FormSchemaField, FormSchemaItem } from '@/frontend/types/components/form/schema';

    import ButtonElement from '../elements/ButtonElement.svelte';
    import CardCheckboxElement from '../elements/CardCheckboxElement.svelte';
    import CardRadioElement from '../elements/CardRadioElement.svelte';
    import CheckboxElement from '../elements/CheckboxElement.svelte';
    import CheckboxGroupElement from '../elements/CheckboxGroupElement.svelte';
    import ColorElement from '../elements/ColorElement.svelte';
    import ComboboxElement from '../elements/ComboboxElement.svelte';
    import DateElement from '../elements/DateElement.svelte';
    import DateRangeElement from '../elements/DateRangeElement.svelte';
    import DateTimeElement from '../elements/DateTimeElement.svelte';
    import DatesElement from '../elements/DatesElement.svelte';
    import EditorElement from '../elements/EditorElement.svelte';
    import FileElement from '../elements/FileElement.svelte';
    import HiddenElement from '../elements/HiddenElement.svelte';
    import IconElement from '../elements/IconElement.svelte';
    import MatrixElement from '../elements/MatrixElement.svelte';
    import MoneyElement from '../elements/MoneyElement.svelte';
    import MultiSelectElement from '../elements/MultiSelectElement.svelte';
    import NumberElement from '../elements/NumberElement.svelte';
    import OtpElement from '../elements/OtpElement.svelte';
    import PasswordElement from '../elements/PasswordElement.svelte';
    import PermissionMatrixElement from '../elements/PermissionMatrixElement.svelte';
    import PhoneElement from '../elements/PhoneElement.svelte';
    import PinElement from '../elements/PinElement.svelte';
    import RadioGroupElement from '../elements/RadioGroupElement.svelte';
    import SelectElement from '../elements/SelectElement.svelte';
    import SignatureElement from '../elements/SignatureElement.svelte';
    import SliderElement from '../elements/SliderElement.svelte';
    import StaticElement from '../elements/StaticElement.svelte';
    import SwitchElement from '../elements/SwitchElement.svelte';
    import TagsElement from '../elements/TagsElement.svelte';
    import TextElement from '../elements/TextElement.svelte';
    import TextareaElement from '../elements/TextareaElement.svelte';
    import TimeElement from '../elements/TimeElement.svelte';
    import ToggleGroupElement from '../elements/ToggleGroupElement.svelte';
    import FormSection from '../layout/FormSection.svelte';
    import FormStep from '../layout/FormStep.svelte';
    import FormSteps from '../layout/FormSteps.svelte';
    import FormTab from '../layout/FormTab.svelte';
    import FormTabs from '../layout/FormTabs.svelte';
    import GroupElement from '../layout/GroupElement.svelte';
    import ListElement from '../layout/ListElement.svelte';
    import ObjectElement from '../layout/ObjectElement.svelte';
    import FormSchema from './FormSchema.svelte';

    /**
     * define types
     */
    interface Props {
        items: FormSchemaItem[];
    }

    /**
     * define props
     */
    let { items }: Props = $props();

    /**
     * define variable
     *
     * Every field type maps to its element; the structure types are rendered below.
     */
    const elements: { [K in keyof FormSchemaElements]: Component<FormSchemaElements[K]> } = {
        text: TextElement,
        password: PasswordElement,
        number: NumberElement,
        textarea: TextareaElement,
        editor: EditorElement,
        select: SelectElement,
        combobox: ComboboxElement,
        multiselect: MultiSelectElement,
        tags: TagsElement,
        checkbox: CheckboxElement,
        checkboxgroup: CheckboxGroupElement,
        radiogroup: RadioGroupElement,
        switch: SwitchElement,
        togglegroup: ToggleGroupElement,
        slider: SliderElement,
        date: DateElement,
        daterange: DateRangeElement,
        time: TimeElement,
        datetime: DateTimeElement,
        pin: PinElement,
        otp: OtpElement,
        file: FileElement,
        hidden: HiddenElement,
        icon: IconElement,
        permissionmatrix: PermissionMatrixElement,
        static: StaticElement,
        cardradio: CardRadioElement,
        cardcheckbox: CardCheckboxElement,
        money: MoneyElement,
        color: ColorElement,
        dates: DatesElement,
        matrix: MatrixElement,
        phone: PhoneElement,
        signature: SignatureElement,
        button: ButtonElement,
    };

    /**
     * the element of a field item and its props without `type`
     */
    function resolve(item: FormSchemaField): { Element: Component<Record<string, unknown>>; props: Record<string, unknown> } {
        const { type, ...props } = item as FormSchemaField & { inputType?: string; matrixType?: string };
        if (type === 'text' && props.inputType) {
            const { inputType, ...rest } = props;
            return { Element: elements.text as unknown as Component<Record<string, unknown>>, props: { ...rest, type: inputType } };
        }
        if (type === 'matrix' && props.matrixType) {
            const { matrixType, ...rest } = props;
            return { Element: elements.matrix as unknown as Component<Record<string, unknown>>, props: { ...rest, type: matrixType } };
        }
        return { Element: elements[type] as unknown as Component<Record<string, unknown>>, props };
    }

    /**
     * a stable key for an item: its name, else its type and position
     */
    function keyOf(item: FormSchemaItem, index: number): string {
        return 'name' in item && typeof item.name === 'string' ? `${item.type}:${item.name}` : `${item.type}#${index}`;
    }
</script>

{#each items as item, index (keyOf(item, index))}
    {#if item.type === 'section'}
        {@const { type: _type, children, ...props } = item}
        <FormSection {...props}><FormSchema items={children} /></FormSection>
    {:else if item.type === 'group'}
        {@const { type: _type, children, ...props } = item}
        <GroupElement {...props}><FormSchema items={children} /></GroupElement>
    {:else if item.type === 'object'}
        {@const { type: _type, children, ...props } = item}
        <ObjectElement {...props}><FormSchema items={children} /></ObjectElement>
    {:else if item.type === 'list'}
        {@const { type: _type, item: row, ...props } = item}
        <ListElement {...props}>
            {#snippet item()}
                <FormSchema items={row} />
            {/snippet}
        </ListElement>
    {:else if item.type === 'tabs'}
        <FormTabs>
            {#each item.tabs as tab (tab.value)}
                {@const { children, ...props } = tab}
                <FormTab {...props}><FormSchema items={children} /></FormTab>
            {/each}
        </FormTabs>
    {:else if item.type === 'steps'}
        <FormSteps submitLabel={item.submitLabel}>
            {#each item.steps as step, stepIndex (stepIndex)}
                {@const { children, ...props } = step}
                <FormStep {...props}><FormSchema items={children} /></FormStep>
            {/each}
        </FormSteps>
    {:else}
        {@const { Element, props } = resolve(item)}
        <Element {...props} />
    {/if}
{/each}
