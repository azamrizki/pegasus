<!--
@component
RoleForm — the role form shared by Create and Edit: name, 2FA requirement and the permission matrix.
`action` is the Wayfinder form definition (`RoleController.store.form()`, `RoleController.update.form(id)`).
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ModuleOption, PermissionItem } from '@/frontend/components/form';
    import type { RouteFormDefinition } from '@/frontend/wayfinder';

    import { Form, router } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import { PermissionMatrix } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Field, FieldContent, FieldDescription, FieldError, FieldLabel } from '@/frontend/components/ui/field';
    import { Input } from '@/frontend/components/ui/input';
    import { Kbd } from '@/frontend/components/ui/kbd';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { Switch } from '@/frontend/components/ui/switch';
    import { useI18n } from '@/frontend/composables/useI18n';

    import RoleController from '@/frontend/actions/Modules/Role/Http/Controllers/RoleController';

    /**
     * define types
     */
    interface RoleDefaults {
        name: string;
        requires_2fa: boolean;
        permissions: string[];
    }

    interface Props {
        action: RouteFormDefinition<'get' | 'post' | 'put' | 'patch' | 'delete'>;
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
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * The ticked permissions are form state: seeded once from the role, then owned by the matrix.
     */
    const id = $props.id();
    let form = $state<{ submit: () => void } | null>(null);
    let selected = $state<string[]>(untrack(() => [...role.permissions]));
    const saveTip = $derived(t('common.saveTip').split('{key}'));

    /**
     * the first error of the permission list or of one of its items (`permissions.3`)
     */
    function permissionError(errors: Record<string, string>): string | undefined {
        return errors.permissions ?? Object.entries(errors).find(([key]) => key.startsWith('permissions.'))?.[1];
    }

    /**
     * save with Ctrl+S (Cmd+S on macOS)
     */
    function handleKeydown(event: KeyboardEvent) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
            event.preventDefault();
            form?.submit();
        }
    }
</script>

<svelte:window onkeydown={handleKeydown} />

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
            <Form bind:this={form} {...action} class="crud-form" autocomplete="off">
                {#snippet children({ errors, processing })}
                    <Field class="crud-field-half" data-invalid={!!errors.name}>
                        <FieldLabel for="{id}-name">{t('role.fields.name')}</FieldLabel>
                        <Input
                            id="{id}-name"
                            name="name"
                            value={role.name}
                            placeholder={t('role.fields.namePlaceholder')}
                            aria-invalid={!!errors.name}
                            disabled={processing}
                            required
                        />
                        <FieldError errors={[{ message: errors.name }]} />
                    </Field>
                    <Field orientation="horizontal" class="crud-field-half role-form-switch">
                        <Switch id="{id}-requires-2fa" name="requires_2fa" value="1" defaultChecked={role.requires_2fa} disabled={processing} />
                        <FieldContent>
                            <FieldLabel for="{id}-requires-2fa">{t('role.fields.requires2fa')}</FieldLabel>
                            <FieldDescription>{t('role.fields.requires2faTooltip')}</FieldDescription>
                        </FieldContent>
                    </Field>
                    <PermissionMatrix
                        name="permissions"
                        label={t('role.fields.permissions')}
                        items={permissions}
                        {modules}
                        bind:value={selected}
                        disabled={processing}
                        error={permissionError(errors)}
                    />
                    <div class="crud-form-actions">
                        <Button type="submit" disabled={processing}>
                            {#if processing}
                                <Spinner />
                            {/if}
                            {t('common.save')}
                        </Button>
                        <Button type="button" variant="outline" disabled={processing} onclick={() => router.visit(RoleController.index.url())}>
                            {t('common.cancel')}
                        </Button>
                        <span class="role-form-hint">{saveTip[0]}<Kbd>Ctrl+S</Kbd>{saveTip[1] ?? ''}</span>
                    </div>
                {/snippet}
            </Form>
        </CardContent>
    </Card>
</div>
