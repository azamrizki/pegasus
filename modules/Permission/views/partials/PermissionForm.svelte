<!--
@component
PermissionForm — the permission form shared by Create and Edit: one name field, `resource.action` by convention.
`action` is the Wayfinder form definition (`PermissionController.store.form()`, `PermissionController.update.form(id)`).
-->
<script lang="ts">
    /**
     * define import
     */
    import type { RouteFormDefinition } from '@/frontend/wayfinder';

    import { Form, router } from '@inertiajs/svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Field, FieldError, FieldLabel } from '@/frontend/components/ui/field';
    import { Input } from '@/frontend/components/ui/input';
    import { Kbd } from '@/frontend/components/ui/kbd';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { useI18n } from '@/frontend/composables/useI18n';

    import PermissionController from '@/frontend/actions/Modules/Permission/Http/Controllers/PermissionController';

    /**
     * define types
     */
    interface Props {
        action: RouteFormDefinition<'get' | 'post' | 'put' | 'patch' | 'delete'>;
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
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const id = $props.id();
    let form = $state<{ submit: () => void } | null>(null);
    const saveTip = $derived(t('common.saveTip').split('{key}'));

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
            <Form bind:this={form} {...action} class="crud-form" autocomplete="off">
                {#snippet children({ errors, processing })}
                    <Field class="crud-field-half" data-invalid={!!errors.name}>
                        <FieldLabel for="{id}-name">{t('permission.fields.name')}</FieldLabel>
                        <Input
                            id="{id}-name"
                            name="name"
                            value={name}
                            placeholder={t('permission.fields.namePlaceholder')}
                            aria-invalid={!!errors.name}
                            disabled={processing}
                            required
                        />
                        <FieldError errors={[{ message: errors.name }]} />
                    </Field>
                    <div class="crud-form-actions">
                        <Button type="submit" disabled={processing}>
                            {#if processing}
                                <Spinner />
                            {/if}
                            {t('common.save')}
                        </Button>
                        <Button type="button" variant="outline" disabled={processing} onclick={() => router.visit(PermissionController.index.url())}>
                            {t('common.cancel')}
                        </Button>
                        <span class="permission-form-hint">{saveTip[0]}<Kbd>Ctrl+S</Kbd>{saveTip[1] ?? ''}</span>
                    </div>
                {/snippet}
            </Form>
        </CardContent>
    </Card>
</div>
