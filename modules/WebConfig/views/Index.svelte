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
    import { untrack } from 'svelte';
    import { useCan } from '@/frontend/composables/useCan';
    import { useI18n } from '@/frontend/composables/useI18n';

    import WebConfigController from '@/frontend/wayfinder/actions/Modules/WebConfig/Http/Controllers/WebConfigController';
    import { PageTitle, StatusBadge } from '@/frontend/components/page';
    import { AppForm, ComboboxElement, SelectElement, SwitchElement, TagsElement } from '@/frontend/components/form';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';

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
        /** `app.timezone`: data is stored in it whatever the default display timezone is */
        storageTimezone: string;
    }

    /**
     * define props
     */
    let { config, clientIp, timezones, storageTimezone }: Props = $props();

    /**
     * define initialization
     *
     * Each card is its own form on the same route and sends only its own keys (the request validates them with
     * `sometimes`), seeded once from the saved config.
     */
    const { t, locales } = useI18n();
    const can = useCan();
    const initial = untrack(() => config);
    const maintenanceForm = useForm(WebConfigController.update(), {
        maintenance: initial.maintenance,
        maintenance_whitelist: [...initial.maintenance_whitelist],
    });
    const accessForm = useForm(WebConfigController.update(), {
        access_whitelist: [...initial.access_whitelist],
        access_blacklist: [...initial.access_blacklist],
    });
    const regionalForm = useForm(WebConfigController.update(), {
        locale: initial.locale,
        timezone: initial.timezone,
    });

    /**
     * define variable
     *
     * Without `web-config.update` the forms are read-only and have no Save button.
     */
    const canUpdate = $derived(can('web-config.update'));
    /** an IP list entry ends with a space, a comma or a semicolon (Enter too) */
    const IP_SEPARATORS = [' ', ',', ';'];
    const actions = $derived(canUpdate ? undefined : null);
    const localeOptions = $derived(locales.map((code) => ({ value: code, label: t(`language.${code}`) })));
    const timezoneOptions = $derived(timezones.map((timezone) => ({ value: timezone, label: timezone })));
</script>

<PageTitle title={t('webConfig.title')} />

<div class="crud-page web-config-page">
    <Card class="crud-card">
        <CardHeader>
            <CardTitle class="web-config-title">
                {t('webConfig.maintenance.title')}
                <StatusBadge tone={config.maintenance ? 'warning' : 'neutral'} label={t(config.maintenance ? 'common.active' : 'common.inactive')} />
            </CardTitle>
            <CardDescription>{t('webConfig.maintenance.description')}</CardDescription>
        </CardHeader>
        <CardContent>
            <AppForm form={maintenanceForm} options={{ preserveScroll: true }} disabled={!canUpdate} submitLabel={t('webConfig.save')} {actions}>
                <SwitchElement name="maintenance" label={t('webConfig.maintenance.title')} text={t('webConfig.maintenance.toggle')} />
                <TagsElement name="maintenance_whitelist" label={t('webConfig.maintenance.whitelist')} description={t('webConfig.maintenance.whitelistHint')} placeholder={t('webConfig.ipPlaceholder')} separators={IP_SEPARATORS} />
            </AppForm>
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
            <AppForm form={accessForm} options={{ preserveScroll: true }} disabled={!canUpdate} submitLabel={t('webConfig.save')} {actions}>
                <TagsElement name="access_whitelist" label={t('webConfig.access.whitelist')} description={t('webConfig.access.whitelistHint')} placeholder={t('webConfig.ipPlaceholder')} separators={IP_SEPARATORS} />
                <TagsElement name="access_blacklist" label={t('webConfig.access.blacklist')} description={t('webConfig.access.blacklistHint')} placeholder={t('webConfig.ipPlaceholder')} separators={IP_SEPARATORS} />
                <p class="web-config-recovery">
                    <Icon name="tabler:lifebuoy" />
                    {t('webConfig.access.recovery')}
                </p>
            </AppForm>
        </CardContent>
    </Card>

    <Card class="crud-card">
        <CardHeader>
            <CardTitle>{t('webConfig.regional.title')}</CardTitle>
            <CardDescription>{t('webConfig.regional.description')}</CardDescription>
        </CardHeader>
        <CardContent>
            <AppForm form={regionalForm} options={{ preserveScroll: true }} disabled={!canUpdate} submitLabel={t('webConfig.save')} {actions}>
                <SelectElement name="locale" label={t('webConfig.regional.locale')} options={localeOptions} />
                <ComboboxElement name="timezone" label={t('webConfig.regional.timezone')} description={t('webConfig.regional.timezoneHint', { storage: storageTimezone })} placeholder={t('webConfig.regional.timezoneSearch')} emptyText={t('webConfig.regional.timezoneEmpty')} options={timezoneOptions} />
            </AppForm>
        </CardContent>
    </Card>
</div>
