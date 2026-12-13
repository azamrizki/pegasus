<!--
@component
PermissionForm — the permission form shared by Create and Edit: one name field, `resource.action` by convention.
`action` is the Wayfinder route (`PermissionController.store()`, `PermissionController.update(id)`); the form is a
`useForm()` store on it, so the name validates live through Precognition.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { RouteDefinition } from '@/frontend/wayfinder/wayfinder';

    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import PermissionController from '@/frontend/wayfinder/actions/Modules/Permission/Http/Controllers/PermissionController';
    import { AppForm, TextElement } from '@/frontend/components/form';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';

    /**
     * define types
     */
    interface Props {
        action: RouteDefinition<'post' | 'put'>;
        title: string;
        subtitle?: string;
        name?: string;
    }

    /**
     * define props
     */
    let { action, title, subtitle, name = '' }: Props = $props();

    /**
     * define initialization
     *
     * The form is seeded once from the permission and owns the value from then on.
     */
    const { t } = useI18n();
    const form = useForm(
        () => action,
        () => ({ name }),
    );
</script>

<div class="crud-page permission-page">
    <Card class="crud-card">
        <CardHeader>
            <CardTitle>
                {title}
                {#if subtitle}
                    <span class="permission-form-subtitle">{subtitle}</span>
                {/if}
            </CardTitle>
        </CardHeader>
        <CardContent>
            <AppForm {form} cancelHref={PermissionController.index.url()} saveShortcut autocomplete="off">
                <TextElement name="name" label={t('permission.fields.name')} placeholder={t('permission.fields.namePlaceholder')} required />
            </AppForm>
        </CardContent>
    </Card>
</div>
