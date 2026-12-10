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
    import type { AnyForm } from '@/frontend/components/form';

    import { router, useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { toIconName } from '@/frontend/utils/icon';

    import NotificationController from '@/frontend/actions/Modules/Notification/Http/Controllers/NotificationController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import { AppForm, FormField, RadioGroupElement, SelectElement, TextareaElement, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import RecipientPicker from './partials/RecipientPicker.svelte';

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
        operators: [] as number[],
        roles: [] as string[],
    });

    /**
     * define variable
     */
    const id = $props.id();
    const typeOptions = $derived(types.map((option) => ({ value: option, label: t(`notifications.type.${option}`) })));
    const targetOptions = $derived(['all', 'operators', 'roles'].map((option) => ({ value: option, label: t(`notifications.targets.${option}`) })));
    const roleOptions = $derived(roles.map((role) => ({ value: role, label: role })));
    const previewIcon = $derived(toIconName(form.icon.trim(), form.type === 'alert' ? 'tabler:alert-triangle' : 'tabler:info-circle'));
</script>

<AppHead title={t('notifications.compose.title')} />

{#snippet actions(current: AnyForm)}
    <Button type="submit" disabled={current.processing}>
        {#if current.processing}
            <Spinner />
        {:else}
            <Icon name="send" />
        {/if}
        {t('notifications.compose.submit')}
    </Button>
    <Button type="button" variant="outline" disabled={current.processing} onclick={() => router.visit(NotificationController.index.url())}>
        {t('common.cancel')}
    </Button>
{/snippet}

<div class="crud-page notification-page">
    <Card class="crud-card">
        <CardHeader>
            <CardTitle>{t('notifications.compose.title')}</CardTitle>
        </CardHeader>
        <CardContent>
            <AppForm {form} {actions} autocomplete="off">
                <TextElement name="title" label={t('notifications.fields.title')} placeholder={t('notifications.fields.titlePlaceholder')} span="half" required />
                <SelectElement name="type" label={t('notifications.fields.type')} options={typeOptions} span="half" />
                <TextareaElement name="description" label={t('notifications.fields.description')} placeholder={t('notifications.fields.descriptionPlaceholder')} />
                <FormField label={t('notifications.fields.icon')} labelFor="{id}-icon" description={t('notifications.fields.iconHint')} error={form.errors.icon} span="half">
                    <div class="notification-icon-input">
                        <span class="notification-icon-preview" data-type={form.type}><Icon name={previewIcon} /></span>
                        <Input id="{id}-icon" name="icon" bind:value={form.icon} onblur={() => form.validate('icon')} placeholder="tabler:bell" aria-invalid={form.errors.icon ? true : undefined} disabled={form.processing} />
                    </div>
                </FormField>
                <TextElement name="link" label={t('notifications.fields.link')} description={t('notifications.fields.linkHint')} placeholder="/operator" span="half" />
                <RadioGroupElement name="target" label={t('notifications.fields.target')} options={targetOptions} layout="row" />
                <RecipientPicker name="operators" label={t('notifications.fields.operators')} options={operators} showIf={(data) => data.target === 'operators'} />
                <RecipientPicker name="roles" label={t('notifications.fields.roles')} options={roleOptions} showIf={(data) => data.target === 'roles'} />
            </AppForm>
        </CardContent>
    </Card>
</div>
