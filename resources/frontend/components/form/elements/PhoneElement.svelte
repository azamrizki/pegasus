<!--
@component
PhoneElement — a phone number as a country dial code plus the national number (Vueform's Phone element). The value is
E.164-like: `+` then digits only (`+628123456789`), `''` while the number is empty. The country chooser is a
searchable list in front of the input (`countries`, default the built-in list of lib/form/elements/phone/countries.ts with
Indonesia first; names in the app locale); `defaultCountry` is used while the value has no dial code. The input takes
digits, spaces and dashes and drops the leading 0 of the national number; pasting a `+` number picks its country. An
existing value picks the country with the longest matching dial code (the chosen or default one on a tie, `+1`).

```svelte
<PhoneElement name="phone" label={t('operator.fields.phone')} />
<PhoneElement name="whatsapp" defaultCountry="MY" countries={[{ code: 'MY', dial: '+60', label: 'Malaysia' }, { code: 'SG', dial: '+65', label: 'Singapore' }]} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';
    import type { PhoneCountry } from '@/frontend/lib/form/elements/phone/countries';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';
    import { PHONE_COUNTRIES } from '@/frontend/lib/form/elements/phone/countries';

    import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/frontend/components/ui/command';
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from '@/frontend/components/form/controls/input-group';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        /** the countries to choose from; the built-in list by default */
        countries?: PhoneCountry[];
        /** ISO code of the country used while the value has no dial code */
        defaultCountry?: string;
        placeholder?: string;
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
        countries = PHONE_COUNTRIES,
        defaultCountry = 'ID',
        placeholder,
    }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();
    const { t } = i18n;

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
     * E.164 numbers hold at most MAX_DIGITS digits, dial code included. `picked` is the country chosen by hand, which
     * wins over another country sharing its dial code; `typed` keeps the input text (spaces, dashes, a leading 0)
     * together with the value it produced, so a value changed from outside shows its own digits again.
     */
    const MAX_DIGITS = 15;
    let open = $state(false);
    let picked = $state<string | null>(null);
    let typed = $state<{ text: string; value: string } | null>(null);
    const current = $derived(typeof field.value === 'string' ? field.value : '');
    const fallback = $derived(countries.find((item) => item.code === defaultCountry) ?? countries[0]);
    const country = $derived(parse(current)?.country ?? countries.find((item) => item.code === picked) ?? fallback);
    const text = $derived(typed && typed.value === current ? typed.text : (parse(current)?.national ?? ''));
    const names = $derived(regionNames(i18n.locale));

    /**
     * the digits of a dial code (`+62` → `62`)
     */
    function dialDigits(entry: PhoneCountry): string {
        return entry.dial.replace(/\D/g, '');
    }

    /**
     * a country's name in the app locale, else its `label`
     */
    function nameOf(entry: PhoneCountry): string {
        return names?.of(entry.code) ?? entry.label;
    }

    /**
     * the Intl region names of a locale, or null where Intl.DisplayNames is missing
     */
    function regionNames(locale: string): Intl.DisplayNames | null {
        try {
            return new Intl.DisplayNames([locale], { type: 'region' });
        } catch {
            return null;
        }
    }

    /**
     * split a `+<digits>` number into the country with the longest matching dial code and the national digits; on a
     * tie the hand-picked country wins, then the default one
     */
    function parse(value: string): { country: PhoneCountry; national: string } | null {
        const digits = value.startsWith('+') ? value.replace(/\D/g, '') : '';
        if (!digits) return null;
        const matches = countries.filter((item) => dialDigits(item) && digits.startsWith(dialDigits(item)));
        if (!matches.length) return null;
        const longest = Math.max(...matches.map((item) => dialDigits(item).length));
        const best = matches.filter((item) => dialDigits(item).length === longest);
        const chosen = best.find((item) => item.code === picked) ?? best.find((item) => item.code === defaultCountry) ?? best[0];
        return { country: chosen, national: digits.slice(longest) };
    }

    /**
     * the value of a country and national digits: `''` without digits
     */
    function compose(entry: PhoneCountry, national: string): string {
        const dial = dialDigits(entry);
        const digits = national.replace(/\D/g, '').replace(/^0+/, '').slice(0, Math.max(MAX_DIGITS - dial.length, 0));
        return digits ? `+${dial}${digits}` : '';
    }

    /**
     * Take the typed text: digits, spaces and dashes only. A pasted `+` number picks its country; otherwise the text is
     * the national number in the current country.
     */
    function input(event: Event & { currentTarget: HTMLInputElement }) {
        const raw = event.currentTarget.value;
        if (raw.trim().startsWith('+')) {
            const found = parse(`+${raw.replace(/\D/g, '')}`);
            if (found) {
                picked = found.country.code;
                write(compose(found.country, found.national), found.national);
                event.currentTarget.value = found.national;
                return;
            }
        }
        const clean = raw.replace(/[^\d\s-]/g, '');
        if (clean !== raw) event.currentTarget.value = clean;
        write(compose(country, clean), clean);
    }

    /**
     * store the number, remembering the text it came from
     */
    function write(value: string, source: string) {
        typed = { text: source, value };
        field.value = value;
    }

    /**
     * leaving the input shows the stored digits and validates them
     */
    function blur() {
        typed = null;
        field.blur();
    }

    /**
     * a country was chosen: keep the national digits under the new dial code
     */
    function choose(code: string) {
        const next = countries.find((item) => item.code === code);
        open = false;
        if (!next) return;
        picked = next.code;
        const national = parse(current)?.national ?? '';
        if (national) {
            typed = null;
            field.value = compose(next, national);
            field.blur();
        }
    }
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <InputGroup class="form-phone" data-disabled={field.disabled ? '' : undefined}>
        <InputGroupAddon align="inline-start">
            <Popover bind:open>
                <PopoverTrigger>
                    {#snippet child({ props })}
                        <InputGroupButton
                            {...props}
                            size="sm"
                            class="form-phone-country"
                            disabled={field.disabled}
                            aria-label={`${t('form.phone.country')}: ${nameOf(country)} ${country.dial}`}
                            title={nameOf(country)}
                        >
                            <span class="form-phone-code">{country.code}</span>
                            <span class="form-phone-dial">{country.dial}</span>
                            <Icon name="chevrons-up-down" />
                        </InputGroupButton>
                    {/snippet}
                </PopoverTrigger>
                <PopoverContent class="form-phone-content" align="start">
                    <Command label={t('form.phone.country')}>
                        <CommandInput placeholder={t('form.phone.search')} />
                        <CommandList>
                            <CommandEmpty>{t('form.noResults')}</CommandEmpty>
                            <CommandGroup>
                                {#each countries as entry (entry.code)}
                                    <CommandItem value={entry.code} keywords={[nameOf(entry), entry.label, entry.dial]} onSelect={choose} class="form-phone-option">
                                        <span class="form-phone-option-name">{nameOf(entry)}</span>
                                        <span class="form-phone-dial">{entry.dial}</span>
                                        <Icon name="check" class="form-phone-check" data-active={entry.code === country.code ? '' : undefined} />
                                    </CommandItem>
                                {/each}
                            </CommandGroup>
                        </CommandList>
                    </Command>
                </PopoverContent>
            </Popover>
        </InputGroupAddon>
        <InputGroupInput
            id={field.id}
            name={field.name}
            type="tel"
            inputmode="tel"
            autocomplete="tel-national"
            value={text}
            {placeholder}
            {required}
            disabled={field.disabled}
            aria-invalid={field.error ? true : undefined}
            oninput={input}
            onblur={blur}
        />
    </InputGroup>
</FormField>
