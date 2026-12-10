<!--
@component
RoleForm — the role form shared by Create and Edit: name, 2FA requirement and the permission matrix.
`action` is the Wayfinder route (`RoleController.store()`, `RoleController.update(id)`); the form is a `useForm()`
store on it, so the fields validate live through Precognition.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ModuleOption, PermissionItem } from '@/frontend/components/form';
    import type { RouteDefinition } from '@/frontend/wayfinder';

    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import RoleController from '@/frontend/actions/Modules/Role/Http/Controllers/RoleController';
    import { AppForm, PermissionMatrix, SwitchElement, TextElement } from '@/frontend/components/form';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';

    /**
     * define types
     */
    interface RoleDefaults {
        name: string;
        requires_2fa: boolean;
        permissions: string[];
    }

    interface Props {
        action: RouteDefinition<'post' | 'put'>;
        title: string;
        subtitle?: string;
        permissions: PermissionItem[];
        modules: ModuleOption[];
        role?: RoleDefaults;
    }

    /**
     * define props
     */
    let { action, title, subtitle, permissions, modules, role = { name: '', requires_2fa: false, permissions: [] } }: Props = $props();

    /**
     * define initialization
     *
     * The form is seeded once from the role and owns the values from then on.
     */
    const { t } = useI18n();
    const form = useForm(
        () => action,
        () => ({
            name: role.name,
            requires_2fa: role.requires_2fa,
            permissions: [...role.permissions],
        }),
    );

    /**
     * define variable
     */
    const permissionError = $derived(permissionErrorOf(form.errors));

    /**
     * the first error of the permission list or of one of its items (`permissions.3`)
     */
    function permissionErrorOf(errors: Record<string, string | undefined>): string | undefined {
        return errors.permissions ?? Object.entries(errors).find(([key, message]) => key.startsWith('permissions.') && message)?.[1];
    }
</script>

<div class="crud-page role-page">
    <Card class="crud-card">
        <CardHeader>
            <CardTitle>
                {title}
                {#if subtitle}
                    <span class="role-form-subtitle">{subtitle}</span>
                {/if}
            </CardTitle>
        </CardHeader>
        <CardContent>
            <AppForm {form} cancelHref={RoleController.index.url()} saveShortcut autocomplete="off">
                <TextElement name="name" label={t('role.fields.name')} placeholder={t('role.fields.namePlaceholder')} span="half" required />
                <SwitchElement name="requires_2fa" label={t('role.fields.requires2fa')} description={t('role.fields.requires2faTooltip')} span="half" class="role-form-switch" />
                <PermissionMatrix
                    name="permissions"
                    label={t('role.fields.permissions')}
                    items={permissions}
                    {modules}
                    bind:value={form.permissions}
                    disabled={form.processing}
                    error={permissionError}
                />
            </AppForm>
        </CardContent>
    </Card>
</div>
