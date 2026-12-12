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
    import type { OperatorFormOptions } from './partials/types';

    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import OperatorController from '@/frontend/wayfinder/actions/Modules/Operator/Http/Controllers/OperatorController';
    import { AppForm } from '@/frontend/components/form';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';
    import { PageTitle } from '@/frontend/components/page';
    import OperatorFields from './partials/OperatorFields.svelte';

    /**
     * define props
     */
    let { roles, permissions, modules }: OperatorFormOptions = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const form = useForm(OperatorController.store(), {
        role: '',
        username: '',
        password: '',
        fullname: '',
        email: '',
        phone: '',
        active: true,
        permissions: [] as string[],
    });
</script>

<PageTitle title={t('operator.addTitle')} />

<div class="crud-page operator-page">
    <Card class="crud-card">
        <CardHeader>
            <CardTitle class="operator-card-title">
                <Icon name="tabler:user-plus" />
                {t('operator.addTitle')}
            </CardTitle>
        </CardHeader>
        <CardContent>
            <AppForm {form} cancelHref={OperatorController.index.url()} saveShortcut autocomplete="off">
                <OperatorFields {roles} {permissions} {modules} />
            </AppForm>
        </CardContent>
    </Card>
</div>
