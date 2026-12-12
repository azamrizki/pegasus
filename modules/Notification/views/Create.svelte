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
    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import NotificationController from '@/frontend/wayfinder/actions/Modules/Notification/Http/Controllers/NotificationController';
    import { PageTitle } from '@/frontend/components/page';
    import { AppForm, CheckboxGroupElement, IconElement, RadioGroupElement, SelectElement, TextareaElement, TextElement } from '@/frontend/components/form';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';

    /**
     * define types
     */
    interface Props {
        operators: { value: number; label: string }[];
        roles: string[];
        types: string[];
    }

    /**
     * define props
     */
    let { operators, roles, types }: Props = $props();

    /**
     * define initialization
     *
     * Both recipient lists live in the form, only the one of the chosen audience is shown; the server ignores the
     * other (`exclude_unless:target,...`).
     */
    const { t } = useI18n();
    const form = useForm(NotificationController.store(), {
        title: '',
        type: 'info',
        description: '',
        icon: '',
        link: '',
        target: 'all',
        operators: [] as string[],
        roles: [] as string[],
    });

    /**
     * define variable
     */
    const typeOptions = $derived(types.map((option) => ({ value: option, label: t(`notifications.type.${option}`) })));
    const targetOptions = $derived(['all', 'operators', 'roles'].map((option) => ({ value: option, label: t(`notifications.targets.${option}`) })));
    const operatorOptions = $derived(operators.map((operator) => ({ value: String(operator.value), label: operator.label })));
    const roleOptions = $derived(roles.map((role) => ({ value: role, label: role })));
    const alert = $derived(form.type === 'alert');
</script>

<PageTitle title={t('notifications.compose.title')} />

<div class="crud-page notification-page">
    <Card class="crud-card">
        <CardHeader>
            <CardTitle>{t('notifications.compose.title')}</CardTitle>
        </CardHeader>
        <CardContent>
            <AppForm
                {form}
                submitLabel={t('notifications.compose.submit')}
                submitIcon="send"
                cancelHref={NotificationController.index.url()}
                autocomplete="off"
            >
                <TextElement name="title" label={t('notifications.fields.title')} placeholder={t('notifications.fields.titlePlaceholder')} required />
                <SelectElement name="type" label={t('notifications.fields.type')} options={typeOptions} />
                <TextareaElement name="description" label={t('notifications.fields.description')} placeholder={t('notifications.fields.descriptionPlaceholder')} />
                <IconElement
                    name="icon"
                    label={t('notifications.fields.icon')}
                    description={t('notifications.fields.iconHint')}
                    placeholder="tabler:bell"
                    fallback={alert ? 'tabler:alert-triangle' : 'tabler:info-circle'}
                    tone={alert ? 'destructive' : 'primary'}
                />
                <TextElement name="link" label={t('notifications.fields.link')} description={t('notifications.fields.linkHint')} placeholder="/operator" />
                <RadioGroupElement name="target" label={t('notifications.fields.target')} options={targetOptions} layout="row" />
                <CheckboxGroupElement
                    name="operators"
                    label={t('notifications.fields.operators')}
                    options={operatorOptions}
                    searchable
                    searchPlaceholder={t('notifications.fields.search')}
                    emptyText={t('notifications.fields.noMatch')}
                    itemColumns={3}
                    showIf={(data) => data.target === 'operators'}
                />
                <CheckboxGroupElement
                    name="roles"
                    label={t('notifications.fields.roles')}
                    options={roleOptions}
                    searchable
                    searchPlaceholder={t('notifications.fields.search')}
                    emptyText={t('notifications.fields.noMatch')}
                    itemColumns={3}
                    showIf={(data) => data.target === 'roles'}
                />
            </AppForm>
        </CardContent>
    </Card>
</div>
