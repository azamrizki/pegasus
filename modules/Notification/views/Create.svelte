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
    import { Form, router } from '@inertiajs/svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Field, FieldDescription, FieldError, FieldLabel } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';
    import { RadioGroup, RadioGroupItem } from '@/frontend/components/ui/radio-group';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { Textarea } from '@/frontend/components/ui/textarea';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { toIconName } from '@/frontend/utils/icon';

    import NotificationController from '@/frontend/actions/Modules/Notification/Http/Controllers/NotificationController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import RecipientPicker from './partials/RecipientPicker.svelte';

    /**
     * define types
     */
    type Target = 'all' | 'operators' | 'roles';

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
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * Only the picker of the chosen audience is rendered, so only its list is submitted.
     */
    const id = $props.id();
    const targets: Target[] = ['all', 'operators', 'roles'];
    let target = $state<Target>('all');
    let type = $state('info');
    let icon = $state('');
    const roleOptions = $derived(roles.map((role) => ({ value: role, label: role })));
    const previewIcon = $derived(toIconName(icon.trim(), type === 'alert' ? 'tabler:alert-triangle' : 'tabler:info-circle'));

    /**
     * switch the audience from the radio group
     */
    function changeTarget(value: string) {
        if (value === 'all' || value === 'operators' || value === 'roles') target = value;
    }

    /**
     * the first error of a recipient list or of one of its items (`operators.2`)
     */
    function listError(errors: Record<string, string>, field: string): string | undefined {
        return errors[field] ?? Object.entries(errors).find(([key]) => key.startsWith(`${field}.`))?.[1];
    }
</script>

<AppHead title={t('notifications.compose.title')} />

<div class="crud-page notification-page">
    <Card class="crud-card">
        <CardHeader>
            <CardTitle>{t('notifications.compose.title')}</CardTitle>
        </CardHeader>
        <CardContent>
            <Form {...NotificationController.store.form()} class="crud-form" autocomplete="off">
                {#snippet children({ errors, processing })}
                    <Field class="crud-field-half" data-invalid={!!errors.title}>
                        <FieldLabel for="{id}-title">{t('notifications.fields.title')}</FieldLabel>
                        <Input id="{id}-title" name="title" placeholder={t('notifications.fields.titlePlaceholder')} aria-invalid={!!errors.title} disabled={processing} required />
                        <FieldError errors={[{ message: errors.title }]} />
                    </Field>
                    <Field class="crud-field-half" data-invalid={!!errors.type}>
                        <FieldLabel for="{id}-type">{t('notifications.fields.type')}</FieldLabel>
                        <NativeSelect id="{id}-type" name="type" bind:value={type} aria-invalid={!!errors.type} disabled={processing}>
                            {#each types as option (option)}
                                <NativeSelectOption value={option}>{t(`notifications.type.${option}`)}</NativeSelectOption>
                            {/each}
                        </NativeSelect>
                        <FieldError errors={[{ message: errors.type }]} />
                    </Field>
                    <Field data-invalid={!!errors.description}>
                        <FieldLabel for="{id}-description">{t('notifications.fields.description')}</FieldLabel>
                        <Textarea id="{id}-description" name="description" placeholder={t('notifications.fields.descriptionPlaceholder')} aria-invalid={!!errors.description} disabled={processing} />
                        <FieldError errors={[{ message: errors.description }]} />
                    </Field>
                    <Field class="crud-field-half" data-invalid={!!errors.icon}>
                        <FieldLabel for="{id}-icon">{t('notifications.fields.icon')}</FieldLabel>
                        <div class="notification-icon-input">
                            <span class="notification-icon-preview" data-type={type}><Icon name={previewIcon} /></span>
                            <Input id="{id}-icon" name="icon" bind:value={icon} placeholder="tabler:bell" aria-invalid={!!errors.icon} disabled={processing} />
                        </div>
                        <FieldDescription>{t('notifications.fields.iconHint')}</FieldDescription>
                        <FieldError errors={[{ message: errors.icon }]} />
                    </Field>
                    <Field class="crud-field-half" data-invalid={!!errors.link}>
                        <FieldLabel for="{id}-link">{t('notifications.fields.link')}</FieldLabel>
                        <Input id="{id}-link" name="link" placeholder="/operator" aria-invalid={!!errors.link} disabled={processing} />
                        <FieldDescription>{t('notifications.fields.linkHint')}</FieldDescription>
                        <FieldError errors={[{ message: errors.link }]} />
                    </Field>
                    <Field data-invalid={!!errors.target}>
                        <FieldLabel>{t('notifications.fields.target')}</FieldLabel>
                        <RadioGroup name="target" value={target} onValueChange={changeTarget} class="notification-targets" disabled={processing}>
                            {#each targets as option (option)}
                                <div class="notification-target">
                                    <RadioGroupItem id="{id}-target-{option}" value={option} />
                                    <Label for="{id}-target-{option}">{t(`notifications.targets.${option}`)}</Label>
                                </div>
                            {/each}
                        </RadioGroup>
                        <FieldError errors={[{ message: errors.target }]} />
                    </Field>
                    {#if target === 'operators'}
                        <Field data-invalid={!!listError(errors, 'operators')}>
                            <FieldLabel>{t('notifications.fields.operators')}</FieldLabel>
                            <RecipientPicker options={operators} name="operators[]" label={t('notifications.fields.operators')} disabled={processing} invalid={!!listError(errors, 'operators')} />
                            <FieldError errors={[{ message: listError(errors, 'operators') }]} />
                        </Field>
                    {:else if target === 'roles'}
                        <Field data-invalid={!!listError(errors, 'roles')}>
                            <FieldLabel>{t('notifications.fields.roles')}</FieldLabel>
                            <RecipientPicker options={roleOptions} name="roles[]" label={t('notifications.fields.roles')} disabled={processing} invalid={!!listError(errors, 'roles')} />
                            <FieldError errors={[{ message: listError(errors, 'roles') }]} />
                        </Field>
                    {/if}
                    <div class="crud-form-actions">
                        <Button type="submit" disabled={processing}>
                            {#if processing}
                                <Spinner />
                            {:else}
                                <Icon name="send" />
                            {/if}
                            {t('notifications.compose.submit')}
                        </Button>
                        <Button type="button" variant="outline" disabled={processing} onclick={() => router.visit(NotificationController.index.url())}>
                            {t('common.cancel')}
                        </Button>
                    </div>
                {/snippet}
            </Form>
        </CardContent>
    </Card>
</div>
