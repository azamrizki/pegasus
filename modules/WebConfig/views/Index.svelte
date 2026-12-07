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
    import { Form } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import {
        Combobox,
        ComboboxContent,
        ComboboxEmpty,
        ComboboxInput,
        ComboboxItem,
        ComboboxList,
    } from '@/frontend/components/ui/combobox';
    import { Field, FieldContent, FieldError, FieldLabel } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/frontend/components/ui/select';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { Switch } from '@/frontend/components/ui/switch';
    import { useCan } from '@/frontend/composables/useCan';
    import { useI18n } from '@/frontend/composables/useI18n';

    import WebConfigController from '@/frontend/actions/Modules/WebConfig/Http/Controllers/WebConfigController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import IpListField from './partials/IpListField.svelte';

    /**
     * define types
     */
    interface WebConfig {
        maintenance: boolean;
        maintenance_whitelist: string[];
        access_whitelist: string[];
        access_blacklist: string[];
        locale: string;
        timezone: string;
    }

    interface Props {
        config: WebConfig;
        clientIp: string | null;
        timezones: string[];
    }

    /**
     * define props
     */
    let { config, clientIp, timezones }: Props = $props();

    /**
     * define initialization
     */
    const { t, locales } = useI18n();
    const can = useCan();

    /**
     * define variable
     *
     * Each card is its own form and sends only its own keys. The switch and the IP lists are form state, seeded
     * once from the saved config and sent through `transform`, so an unchecked switch and an emptied list are
     * still submitted.
     */
    const id = $props.id();
    const update = WebConfigController.update.form();
    const canUpdate = $derived(can('web-config.update'));
    let maintenance = $state(untrack(() => config.maintenance));
    let maintenanceWhitelist = $state(untrack(() => [...config.maintenance_whitelist]));
    let accessWhitelist = $state(untrack(() => [...config.access_whitelist]));
    let accessBlacklist = $state(untrack(() => [...config.access_blacklist]));
</script>

<AppHead title={t('webConfig.title')} />

<div class="crud-page web-config-page">
    <Card class="crud-card">
        <CardHeader>
            <CardTitle class="web-config-title">
                {t('webConfig.maintenance.title')}
                <Badge variant="outline" class="web-config-status" data-active={config.maintenance}>
                    {t(config.maintenance ? 'common.active' : 'common.inactive')}
                </Badge>
            </CardTitle>
            <CardDescription>{t('webConfig.maintenance.description')}</CardDescription>
        </CardHeader>
        <CardContent>
            <Form
                {...update}
                transform={() => ({ maintenance, maintenance_whitelist: maintenanceWhitelist })}
                options={{ preserveScroll: true }}
                class="crud-form"
            >
                {#snippet children({ errors, processing })}
                    <Field orientation="horizontal" data-invalid={!!errors.maintenance}>
                        <Switch id="{id}-maintenance" bind:checked={maintenance} disabled={!canUpdate || processing} />
                        <FieldContent>
                            <FieldLabel for="{id}-maintenance">{t('webConfig.maintenance.toggle')}</FieldLabel>
                            <FieldError errors={[{ message: errors.maintenance }]} />
                        </FieldContent>
                    </Field>
                    <IpListField
                        id="{id}-maintenance-whitelist"
                        label={t('webConfig.maintenance.whitelist')}
                        hint={t('webConfig.maintenance.whitelistHint')}
                        placeholder={t('webConfig.ipPlaceholder')}
                        bind:value={maintenanceWhitelist}
                        error={errors.maintenance_whitelist}
                        disabled={!canUpdate || processing}
                    />
                    {#if canUpdate}
                        <div class="crud-form-actions">
                            <Button type="submit" disabled={processing}>
                                {#if processing}
                                    <Spinner />
                                {/if}
                                {t('webConfig.save')}
                            </Button>
                        </div>
                    {/if}
                {/snippet}
            </Form>
        </CardContent>
    </Card>

    <Card class="crud-card">
        <CardHeader>
            <CardTitle class="web-config-title">
                {t('webConfig.access.title')}
                {#if clientIp}
                    <span class="web-config-ip">
                        <Icon name="tabler:world-pin" />
                        {t('webConfig.yourIp', { ip: clientIp })}
                    </span>
                {/if}
            </CardTitle>
            <CardDescription>{t('webConfig.access.description')}</CardDescription>
        </CardHeader>
        <CardContent>
            <Form
                {...update}
                transform={() => ({ access_whitelist: accessWhitelist, access_blacklist: accessBlacklist })}
                options={{ preserveScroll: true }}
                class="crud-form"
            >
                {#snippet children({ errors, processing })}
                    <IpListField
                        id="{id}-access-whitelist"
                        label={t('webConfig.access.whitelist')}
                        hint={t('webConfig.access.whitelistHint')}
                        placeholder={t('webConfig.ipPlaceholder')}
                        bind:value={accessWhitelist}
                        error={errors.access_whitelist}
                        disabled={!canUpdate || processing}
                    />
                    <IpListField
                        id="{id}-access-blacklist"
                        label={t('webConfig.access.blacklist')}
                        hint={t('webConfig.access.blacklistHint')}
                        placeholder={t('webConfig.ipPlaceholder')}
                        bind:value={accessBlacklist}
                        error={errors.access_blacklist}
                        disabled={!canUpdate || processing}
                    />
                    <p class="web-config-recovery">
                        <Icon name="tabler:lifebuoy" />
                        {t('webConfig.access.recovery')}
                    </p>
                    {#if canUpdate}
                        <div class="crud-form-actions">
                            <Button type="submit" disabled={processing}>
                                {#if processing}
                                    <Spinner />
                                {/if}
                                {t('webConfig.save')}
                            </Button>
                        </div>
                    {/if}
                {/snippet}
            </Form>
        </CardContent>
    </Card>

    <Card class="crud-card">
        <CardHeader>
            <CardTitle>{t('webConfig.regional.title')}</CardTitle>
            <CardDescription>{t('webConfig.regional.description')}</CardDescription>
        </CardHeader>
        <CardContent>
            <Form {...update} options={{ preserveScroll: true }} class="crud-form">
                {#snippet children({ errors, processing })}
                    <Field class="crud-field-half" data-invalid={!!errors.locale}>
                        <FieldLabel for="{id}-locale">{t('webConfig.regional.locale')}</FieldLabel>
                        <Select name="locale" defaultValue={config.locale} disabled={!canUpdate || processing}>
                            <SelectTrigger id="{id}-locale" class="web-config-select" aria-invalid={!!errors.locale}>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {#each locales as code (code)}
                                    <SelectItem value={code}>{t(`language.${code}`)}</SelectItem>
                                {/each}
                            </SelectContent>
                        </Select>
                        <FieldError errors={[{ message: errors.locale }]} />
                    </Field>
                    <Field class="crud-field-half" data-invalid={!!errors.timezone}>
                        <FieldLabel for="{id}-timezone">{t('webConfig.regional.timezone')}</FieldLabel>
                        <Combobox
                            id="{id}-timezone"
                            name="timezone"
                            items={timezones}
                            defaultValue={config.timezone}
                            disabled={!canUpdate || processing}
                        >
                            <ComboboxInput placeholder={t('webConfig.regional.timezoneSearch')} aria-invalid={!!errors.timezone} />
                            <ComboboxContent>
                                <ComboboxEmpty>{t('webConfig.regional.timezoneEmpty')}</ComboboxEmpty>
                                <ComboboxList>
                                    {#snippet children(timezone)}
                                        <ComboboxItem value={timezone}>{String(timezone)}</ComboboxItem>
                                    {/snippet}
                                </ComboboxList>
                            </ComboboxContent>
                        </Combobox>
                        <FieldError errors={[{ message: errors.timezone }]} />
                    </Field>
                    {#if canUpdate}
                        <div class="crud-form-actions">
                            <Button type="submit" disabled={processing}>
                                {#if processing}
                                    <Spinner />
                                {/if}
                                {t('webConfig.save')}
                            </Button>
                        </div>
                    {/if}
                {/snippet}
            </Form>
        </CardContent>
    </Card>
</div>
