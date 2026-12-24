<!--
@component
RoleForm — the role form shared by Create and Edit: name, 2FA requirement and the permission matrix.
With `historyId` (Edit) the form sits in the Details tab next to the role's History tab.
`action` is the Wayfinder route (`RoleController.store()`, `RoleController.update(id)`); the form is a `useForm()`
store on it, so the fields validate live through Precognition.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ModuleOption, PermissionItem } from '@/frontend/components/form';
    import type { RouteDefinition } from '@/frontend/wayfinder/wayfinder';

    import { router, useForm } from '@inertiajs/svelte';
    import { useCan } from '@/frontend/composables/useCan';
    import { useI18n } from '@/frontend/composables/useI18n';

    import RoleController from '@/frontend/wayfinder/actions/Modules/Role/Http/Controllers/RoleController';
    import { AppForm, PermissionMatrixElement, SwitchElement, TextElement } from '@/frontend/components/form';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { HistoryTabs } from '@/frontend/components/page';
    import { roleHistoryFields } from './history';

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
        /** the id of the edited role: shows the Details | History tabs */
        historyId?: number;
    }

    /**
     * define props
     */
    let { action, title, subtitle, permissions, modules, role = { name: '', requires_2fa: false, permissions: [] }, historyId }: Props = $props();

    /**
     * define initialization
     *
     * The form is seeded once from the role and owns the values from then on. After a restore from the History tab
     * the props are reloaded and the form reset, so it shows the restored values.
     */
    const { t } = useI18n();
    const can = useCan();
    const form = useForm(
        () => action,
        () => ({
            name: role.name,
            requires_2fa: role.requires_2fa,
            permissions: [...role.permissions],
        }),
    );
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
            <HistoryTabs subject="role" id={historyId ?? 0} label={subtitle} fields={roleHistoryFields(t)} show={historyId !== undefined && can('role.read')} onrestored={() => router.reload({ onSuccess: () => form.reset() })}>
                <AppForm {form} cancelHref={RoleController.index.url()} saveShortcut autocomplete="off">
                    <TextElement name="name" label={t('role.fields.name')} placeholder={t('role.fields.namePlaceholder')} required />
                    <SwitchElement name="requires_2fa" label={t('role.fields.twoFactor')} text={t('role.fields.requires2fa')} description={t('role.fields.requires2faTooltip')} />
                    <PermissionMatrixElement name="permissions" label={t('role.fields.permissions')} items={permissions} {modules} />
                </AppForm>
            </HistoryTabs>
        </CardContent>
    </Card>
</div>
