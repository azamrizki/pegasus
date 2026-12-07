<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';

    export const layout = AppLayout;
</script>

<script lang="ts">
    /**
     * define import
     */
    import type { EditableOperator, OperatorFormOptions } from './partials/types';

    import { Form, router } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import OperatorController from '@/frontend/actions/Modules/Operator/Http/Controllers/OperatorController';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import OperatorFields from './partials/OperatorFields.svelte';

    /**
     * define types
     */
    interface Props extends OperatorFormOptions {
        operator: EditableOperator;
    }

    /**
     * define props
     */
    let { operator, roles, permissions, modules }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    let form = $state<ReturnType<typeof Form>>();

    /**
     * Ctrl+S (Cmd+S on macOS) saves the form
     */
    function onKeydown(event: KeyboardEvent) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
            event.preventDefault();
            form?.submit();
        }
    }
</script>

<svelte:head>
    <title>{t('operator.editTitle', { name: operator.username })}</title>
</svelte:head>

<svelte:window onkeydown={onKeydown} />

<div class="crud-page operator-page">
    <Card class="crud-card">
        <CardHeader>
            <CardTitle class="operator-card-title">
                <Icon name="tabler:user-edit" />
                {t('operator.editLabel')}
                <span class="operator-card-subtle">{operator.username}</span>
            </CardTitle>
        </CardHeader>
        <CardContent>
            <Form bind:this={form} {...OperatorController.update.form(operator.id)} class="crud-form" autocomplete="off">
                {#snippet children({ errors, processing })}
                    <OperatorFields {errors} {processing} {roles} {permissions} {modules} {operator} />
                    <div class="crud-form-actions">
                        <Button type="submit" disabled={processing}>
                            {#if processing}
                                <Spinner />
                            {/if}
                            {t('common.save')}
                        </Button>
                        <Button type="button" variant="outline" disabled={processing} onclick={() => router.visit(OperatorController.index.url())}>
                            {t('common.cancel')}
                        </Button>
                        <span class="operator-form-hint">{t('common.saveTip', { key: 'Ctrl+S' })}</span>
                    </div>
                {/snippet}
            </Form>
        </CardContent>
    </Card>
</div>
