<!--
@component
ColorElement — a colour as a hex code: typed in the field, or picked from the swatch in front of it, which opens a
popover with the browser's colour picker and the `swatches` presets. The value is `#rrggbb` (lower case) or `null` when
empty. While typing, a full code is stored as soon as it is complete; on blur `#abc` becomes `#aabbcc` and a code
without `#` gets one. Any other text is kept as typed (so the server rejects it too) and, once the field is left, shows
`form.color.invalid` under it.

```svelte
<ColorElement name="brand_color" label={t('webConfig.fields.brandColor')} />
<ColorElement name="tag_color" swatches={['#ef4444', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6']} required />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from '@/frontend/components/form/controls/input-group';
    import { Button } from '@/frontend/components/ui/button';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        /** preset colours offered in the popover (`#rrggbb` or `#rgb`) */
        swatches?: string[];
        placeholder?: string;
        readonly?: boolean;
        autofocus?: boolean;
    }

    /**
     * define props
     */
    let {
        name,
        label,
        description,
        info,
        columns,
        horizontal,
        required,
        disabled = false,
        showIf,
        class: className,
        swatches = [],
        placeholder = '#000000',
        readonly = false,
        autofocus = false,
    }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const field = useField<string | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     *
     * `draft` is the text while the field is being typed in; `left` turns on the format error once the field is left.
     */
    const FULL_HEX = /^#?([0-9a-f]{6})$/i;
    const SHORT_HEX = /^#?([0-9a-f])([0-9a-f])([0-9a-f])$/i;
    let draft = $state<string | null>(null);
    let left = $state(false);
    let open = $state(false);
    const raw = $derived(typeof field.value === 'string' ? field.value : '');
    const color = $derived(toHex(raw));
    const text = $derived(draft ?? raw);
    const locked = $derived(field.disabled || readonly);
    const presets = $derived([...new Set(swatches.map(toHex).filter((swatch) => swatch !== null))]);
    const formatError = $derived(left && raw.trim() !== '' && color === null ? t('form.color.invalid') : undefined);

    /**
     * a 6- or 3-digit hex code, with or without `#`, as `#rrggbb` in lower case; null for anything else
     */
    function toHex(value: string): string | null {
        const trimmed = value.trim();
        const full = FULL_HEX.exec(trimmed);
        if (full) return `#${full[1].toLowerCase()}`;
        const short = SHORT_HEX.exec(trimmed);
        return short ? `#${short[1]}${short[1]}${short[2]}${short[2]}${short[3]}${short[3]}`.toLowerCase() : null;
    }

    /**
     * take the typed text: a complete 6-digit code is stored normalised, empty text as null, anything else as typed
     */
    function handleInput(event: Event & { currentTarget: EventTarget & HTMLInputElement }) {
        const typed = event.currentTarget.value;
        const trimmed = typed.trim();
        draft = typed;
        left = false;
        if (trimmed === '') field.value = null;
        else field.value = FULL_HEX.test(trimmed) ? toHex(trimmed) : trimmed;
    }

    /**
     * leaving the field: complete a short code, show the stored text, then validate
     */
    function handleBlur() {
        if (draft !== null && color !== null && color !== raw) field.value = color;
        draft = null;
        left = true;
        field.blur();
    }

    /**
     * the browser's picker moved: store its colour as it goes
     */
    function handlePicker(event: Event & { currentTarget: EventTarget & HTMLInputElement }) {
        draft = null;
        left = false;
        field.value = event.currentTarget.value.toLowerCase();
    }

    /**
     * take a preset (or clear with null), close the popover and validate
     */
    function pick(value: string | null) {
        draft = null;
        left = false;
        field.value = value;
        open = false;
        field.blur();
    }

    /**
     * focus the control once mounted
     */
    function focusOnMount(node: HTMLElement) {
        if (autofocus) node.focus();
    }
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error ?? formatError} {columns} auto {horizontal} {required} {showIf} class={className}>
    <InputGroup class="form-color" data-disabled={field.disabled ? '' : undefined}>
        <InputGroupAddon align="inline-start">
            <Popover bind:open>
                <PopoverTrigger>
                    {#snippet child({ props })}
                        <InputGroupButton {...props} size="icon-xs" disabled={locked} aria-label={t('form.color.pick')} title={t('form.color.pick')}>
                            <span class="form-color-swatch" style:--swatch={color ?? undefined} data-empty={color ? undefined : ''}></span>
                        </InputGroupButton>
                    {/snippet}
                </PopoverTrigger>
                <PopoverContent class="form-color-popover" align="start">
                    <input
                        type="color"
                        class="form-color-native"
                        value={color ?? '#000000'}
                        aria-label={t('form.color.custom')}
                        oninput={handlePicker}
                        onchange={field.blur}
                    />
                    {#if presets.length}
                        <div class="form-color-presets" role="group" aria-label={t('form.color.presets')}>
                            {#each presets as preset (preset)}
                                <button
                                    type="button"
                                    class="form-color-preset"
                                    style:--swatch={preset}
                                    aria-label={preset}
                                    title={preset}
                                    aria-pressed={preset === color}
                                    onclick={() => pick(preset)}
                                ></button>
                            {/each}
                        </div>
                    {/if}
                    {#if raw !== '' && !required}
                        <Button type="button" variant="ghost" size="sm" class="form-color-clear" onclick={() => pick(null)}>{t('form.clear')}</Button>
                    {/if}
                </PopoverContent>
            </Popover>
        </InputGroupAddon>
        <InputGroupInput
            {@attach focusOnMount}
            id={field.id}
            name={field.name}
            type="text"
            value={text}
            {placeholder}
            maxlength={7}
            autocomplete="off"
            spellcheck={false}
            {readonly}
            {required}
            disabled={field.disabled}
            aria-invalid={field.error || formatError ? true : undefined}
            class="form-color-input"
            oninput={handleInput}
            onblur={handleBlur}
        />
    </InputGroup>
</FormField>
