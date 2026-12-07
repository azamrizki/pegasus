<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';
    import type { ModuleOption, ModuleValues } from '../types';

    import { Form, router } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { toIconName } from '@/frontend/utils/icon';

    import ModuleController from '@/frontend/actions/Modules/Module/Http/Controllers/ModuleController';
    import { Button } from '@/frontend/components/ui/button';
    import { Field, FieldDescription, FieldError, FieldLabel } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { icons } from '@/frontend/components/ui/icon/icons';
    import { Input } from '@/frontend/components/ui/input';
    import { InputGroup, InputGroupAddon, InputGroupInput } from '@/frontend/components/ui/input-group';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { Switch } from '@/frontend/components/ui/switch';
    import PermissionPicker from './PermissionPicker.svelte';

    /**
     * define types
     */
    interface Props {
        /** the target: `ModuleController.store.form()` or `ModuleController.update.form(id)` */
        action: { action: string; method: 'get' | 'post' | 'put' | 'patch' | 'delete' };
        values: ModuleValues;
        groupOptions: ModuleOption[];
        parentOptions: ModuleOption[];
        permissionOptions: string[];
        /** show the hint about the permissions a new routed entry gets */
        provisionHint?: boolean;
    }

    /**
     * define props
     */
    let { action, values, groupOptions, parentOptions, permissionOptions, provisionHint = false }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * The parent and the icon are tracked to hide the group select of a sub-menu and to preview the icon;
     * every other field is read by <Form> from the DOM.
     */
    const id = $props.id();
    const tablerIcons = Object.keys(icons).filter((name): name is IconName => name.startsWith('tabler:'));
    const initial = untrack(() => values);
    let parentId = $state(initial.parent_id === null ? '' : String(initial.parent_id));
    let icon = $state(initial.icon ?? '');
    const isChild = $derived(parentId !== '');
</script>

<Form {...action} class="crud-form">
    {#snippet children({ errors, processing })}
        <Field class="crud-field-half" data-invalid={!!errors.parent_id}>
            <FieldLabel for="{id}-parent">{t('module.fields.parent')}</FieldLabel>
            <NativeSelect id="{id}-parent" name="parent_id" bind:value={parentId} disabled={processing} aria-invalid={!!errors.parent_id}>
                <NativeSelectOption value="">{t('module.fields.parentNone')}</NativeSelectOption>
                {#each parentOptions as option (option.id)}
                    <NativeSelectOption value={String(option.id)}>{option.label}</NativeSelectOption>
                {/each}
            </NativeSelect>
            <FieldDescription>{t('module.fields.parentHint')}</FieldDescription>
            <FieldError errors={[{ message: errors.parent_id }]} />
        </Field>

        {#if !isChild}
            <Field class="crud-field-half" data-invalid={!!errors.module_groups_id}>
                <FieldLabel for="{id}-group">{t('module.fields.group')}</FieldLabel>
                <NativeSelect id="{id}-group" name="module_groups_id" value={values.module_groups_id === null ? '' : String(values.module_groups_id)} disabled={processing} aria-invalid={!!errors.module_groups_id}>
                    <NativeSelectOption value="">{t('common.placeholderSelect')}</NativeSelectOption>
                    {#each groupOptions as option (option.id)}
                        <NativeSelectOption value={String(option.id)}>{option.label}</NativeSelectOption>
                    {/each}
                </NativeSelect>
                <FieldError errors={[{ message: errors.module_groups_id }]} />
            </Field>
        {/if}

        <Field class="crud-field-half" data-invalid={!!errors.name}>
            <FieldLabel for="{id}-name">{t('module.fields.name')}</FieldLabel>
            <Input id="{id}-name" name="name" value={values.name} placeholder={t('module.fields.namePlaceholder')} disabled={processing} aria-invalid={!!errors.name} required />
            <FieldError errors={[{ message: errors.name }]} />
        </Field>

        <Field class="crud-field-half" data-invalid={!!errors.label}>
            <FieldLabel for="{id}-label">{t('module.fields.label')}</FieldLabel>
            <Input id="{id}-label" name="label" value={values.label} placeholder={t('module.fields.labelPlaceholder')} disabled={processing} aria-invalid={!!errors.label} required />
            <FieldError errors={[{ message: errors.label }]} />
        </Field>

        <Field class="crud-field-third" data-invalid={!!errors.icon}>
            <FieldLabel for="{id}-icon">{t('module.fields.icon')}</FieldLabel>
            <InputGroup>
                <InputGroupAddon>
                    <Icon name={toIconName(icon)} />
                </InputGroupAddon>
                <InputGroupInput id="{id}-icon" name="icon" bind:value={icon} list="{id}-icons" placeholder="tabler:users" autocomplete="off" disabled={processing} aria-invalid={!!errors.icon} />
            </InputGroup>
            <datalist id="{id}-icons">
                {#each tablerIcons as name (name)}
                    <option value={name}></option>
                {/each}
            </datalist>
            <FieldDescription>{t('module.fields.iconHint')}</FieldDescription>
            <FieldError errors={[{ message: errors.icon }]} />
        </Field>

        <Field class="crud-field-third" data-invalid={!!errors.url}>
            <FieldLabel for="{id}-url">{t('module.fields.url')}</FieldLabel>
            <Input id="{id}-url" name="url" value={values.url ?? ''} placeholder="/operator" disabled={processing} aria-invalid={!!errors.url} />
            <FieldError errors={[{ message: errors.url }]} />
        </Field>

        <Field class="crud-field-third" data-invalid={!!errors.route_name}>
            <FieldLabel for="{id}-route">{t('module.fields.routeName')}</FieldLabel>
            <Input id="{id}-route" name="route_name" value={values.route_name ?? ''} placeholder="operator.index" disabled={processing} aria-invalid={!!errors.route_name} />
            <FieldError errors={[{ message: errors.route_name }]} />
        </Field>

        <Field data-invalid={!!errors.permission}>
            <FieldLabel>{t('module.fields.permission')}</FieldLabel>
            <PermissionPicker options={permissionOptions} selected={values.permission} disabled={processing} invalid={!!errors.permission} />
            {#if provisionHint}
                <FieldDescription>{t('module.fields.permissionHint')}</FieldDescription>
            {/if}
            <FieldError errors={[{ message: errors.permission }]} />
        </Field>

        <Field orientation="horizontal" class="crud-field-half">
            <Switch id="{id}-external" name="external" value="1" defaultChecked={values.external} disabled={processing} />
            <FieldLabel for="{id}-external">{t('module.fields.external')}</FieldLabel>
        </Field>

        <Field orientation="horizontal" class="crud-field-half">
            <Switch id="{id}-active" name="active" value="1" defaultChecked={values.active} disabled={processing} />
            <FieldLabel for="{id}-active">{t('module.fields.active')}</FieldLabel>
        </Field>

        <div class="crud-form-actions">
            <Button type="submit" disabled={processing}>
                {#if processing}
                    <Spinner />
                {/if}
                {t('common.save')}
            </Button>
            <Button type="button" variant="outline" disabled={processing} onclick={() => router.visit(ModuleController.index.url())}>{t('common.cancel')}</Button>
        </div>
    {/snippet}
</Form>
