<!--
@component
ModuleForm — the menu entry form shared by Create and Edit: placement (parent or group), names, icon, link, permissions
and the two switches.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { RouteDefinition } from '@/frontend/wayfinder/wayfinder';
    import type { ModuleOption, ModuleValues } from '../types';

    import { useForm } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import ModuleController from '@/frontend/wayfinder/actions/Modules/Module/Http/Controllers/ModuleController';
    import { AppForm, CheckboxGroupElement, IconElement, SelectElement, SwitchElement, TextElement } from '@/frontend/components/form';

    /**
     * define types
     */
    interface Props {
        /** the target: `ModuleController.store()` or `ModuleController.update(id)` */
        action: RouteDefinition<'post'> | RouteDefinition<'put'>;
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
     *
     * The form is seeded once from the props (the Edit page remounts it per entry). Selects hold their id as a string,
     * '' for none; a stored permission that is no longer offered is dropped, as the checkbox list never showed it.
     */
    const { t } = useI18n();
    const form = useForm(
        untrack(() => action),
        untrack(() => ({
            parent_id: values.parent_id === null ? '' : String(values.parent_id),
            module_groups_id: values.module_groups_id === null ? '' : String(values.module_groups_id),
            name: values.name,
            label: values.label,
            icon: values.icon ?? '',
            url: values.url ?? '',
            route_name: values.route_name ?? '',
            permission: values.permission.filter((permission) => permissionOptions.includes(permission)),
            external: values.external,
            active: values.active,
        })),
    ).transform((data) => (data.parent_id === '' ? data : { ...data, module_groups_id: '' }));

    /**
     * define variable
     *
     * A sub-menu takes its place from the parent, so the group select is hidden and its value not sent. Permissions
     * are listed under their slug.
     */
    const parentChoices = $derived(parentOptions.map((option) => ({ value: String(option.id), label: option.label })));
    const groupChoices = $derived(groupOptions.map((option) => ({ value: String(option.id), label: option.label })));
    const permissionChoices = $derived(permissionOptions.map(permissionChoice));

    /**
     * `operator.read` → the `read` checkbox under the `operator` heading
     */
    function permissionChoice(permission: string) {
        const dot = permission.lastIndexOf('.');
        const group = dot > 0 ? permission.slice(0, dot) : permission;
        return { value: permission, label: dot > 0 ? permission.slice(dot + 1) : permission, group };
    }
</script>

<AppForm {form} cancelHref={ModuleController.index.url()}>
    <SelectElement name="parent_id" label={t('module.fields.parent')} description={t('module.fields.parentHint')} emptyLabel={t('module.fields.parentNone')} options={parentChoices} />
    <SelectElement name="module_groups_id" label={t('module.fields.group')} emptyLabel={t('common.placeholderSelect')} options={groupChoices} showIf={(data) => data.parent_id === ''} />
    <TextElement name="name" label={t('module.fields.name')} placeholder={t('module.fields.namePlaceholder')} required />
    <TextElement name="label" label={t('module.fields.label')} placeholder={t('module.fields.labelPlaceholder')} required />
    <IconElement name="icon" label={t('module.fields.icon')} description={t('module.fields.iconHint')} placeholder="tabler:users" />
    <TextElement name="url" label={t('module.fields.url')} placeholder="/operator" />
    <TextElement name="route_name" label={t('module.fields.routeName')} placeholder="operator.index" />
    <CheckboxGroupElement
        name="permission"
        label={t('module.fields.permission')}
        description={provisionHint ? t('module.fields.permissionHint') : undefined}
        options={permissionChoices}
        searchable
        searchPlaceholder={t('module.fields.permissionSearch')}
        emptyText={t('module.fields.permissionEmpty')}
        layout="row"
    />
    <SwitchElement name="external" label={t('module.fields.link')} text={t('module.fields.external')} />
    <SwitchElement name="active" label={t('common.status')} text={t('module.fields.active')} />
</AppForm>
