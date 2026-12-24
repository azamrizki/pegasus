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

    import { router, useForm } from '@inertiajs/svelte';
    import { useCan } from '@/frontend/composables/useCan';
    import { useI18n } from '@/frontend/composables/useI18n';

    import OperatorController from '@/frontend/wayfinder/actions/Modules/Operator/Http/Controllers/OperatorController';
    import { AppForm } from '@/frontend/components/form';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';
    import { HistoryTabs, PageTitle } from '@/frontend/components/page';
    import OperatorFields from './partials/OperatorFields.svelte';
    import { operatorHistoryFields } from './partials/history';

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
     *
     * The form is seeded once from the operator and owns the values from then on. The username cannot change, so it
     * is not part of the data; the reason of an unblocked operator is dropped by the server. After a restore from the
     * History tab the props are reloaded and the form reset, so it shows the restored values.
     */
    const { t } = useI18n();
    const can = useCan();
    const form = useForm(
        () => OperatorController.update(operator.id),
        () => ({
            role: operator.role ?? '',
            password: '',
            fullname: operator.fullname ?? '',
            email: operator.email ?? '',
            phone: operator.phone ?? '',
            active: operator.active,
            blocked: operator.blocked,
            blocked_reason: operator.blocked_reason ?? '',
            permissions: [...operator.permissions],
        }),
    );
</script>

<PageTitle title={t('operator.editTitle', { name: operator.username })} />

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
            <HistoryTabs subject="operator" id={operator.id} fields={operatorHistoryFields(t)} label={operator.username} show={can('operator.read')} onrestored={() => router.reload({ onSuccess: () => form.reset() })}>
                <AppForm {form} cancelHref={OperatorController.index.url()} saveShortcut autocomplete="off">
                    <OperatorFields {roles} {permissions} {modules} {operator} />
                </AppForm>
            </HistoryTabs>
        </CardContent>
    </Card>
</div>
