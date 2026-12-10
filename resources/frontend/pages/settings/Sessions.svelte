<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';
    import SettingsLayout from './partials/SettingsLayout.svelte';

    export const layout = [AppLayout, SettingsLayout];
</script>

<script lang="ts">
    /**
     * define import
     */
    import type { AnyForm } from '@/frontend/components/form';
    import type { IconName } from '@/frontend/components/ui/icon';

    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import SettingsController from '@/frontend/actions/App/Http/Controllers/SettingsController';
    import AppHead from '@/frontend/components/app/AppHead.svelte';
    import { AppForm, PasswordElement } from '@/frontend/components/form';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/frontend/components/ui/dialog';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Spinner } from '@/frontend/components/ui/spinner';

    /**
     * define types
     */
    interface DeviceSession {
        key: string;
        ip_address: string | null;
        browser: string | null;
        os: string | null;
        last_activity: string | null;
        is_current: boolean;
    }

    interface LoginAttempt {
        id: number;
        created_at: string | null;
        ip_address: string | null;
        browser: string | null;
        os: string | null;
        status: 'success' | 'failed';
        reason: string | null;
    }

    interface Props {
        sessions: DeviceSession[];
        loginHistory: LoginAttempt[];
    }

    /**
     * define props
     */
    let { sessions, loginHistory }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const form = useForm({ current_password: '' });

    /**
     * define variable
     *
     * `target` is the device being signed out; null while the dialog is open means "every other device". The store
     * has no route of its own because the target picks it, so AppForm gets it as `action` (and Precognition is off,
     * which also spares the routes' rate limit).
     */
    let open = $state(false);
    let target = $state.raw<DeviceSession | null>(null);
    const hasOthers = $derived(sessions.some((session) => !session.is_current));
    const action = $derived(target ? SettingsController.destroySession(target.key) : SettingsController.destroyOtherSessions());
    const options = {
        preserveScroll: true,
        onSuccess: () => (open = false),
        onError: () => form.reset(),
    };

    /**
     * "Chrome · Windows", degrading to whichever half is known
     */
    function deviceLabel(item: { browser: string | null; os: string | null }): string {
        const parts = [item.browser, item.os].filter(Boolean);
        return parts.length ? parts.join(' · ') : t('settings.sessions.unknownDevice');
    }

    /**
     * phones and tablets get the mobile icon, so a stray device stands out
     */
    function deviceIcon(session: DeviceSession): IconName {
        return /android|ios|iphone|ipad/i.test(session.os ?? '') ? 'tabler:device-mobile' : 'tabler:device-desktop';
    }

    /**
     * the failure reason in the active locale; an unknown code is shown as sent
     */
    function reasonLabel(reason: string | null): string {
        if (!reason) return '—';
        const key = `settings.loginHistory.reasons.${reason}`;
        const label = t(key);
        return label === key ? reason : label;
    }

    /**
     * open the password dialog for one device, or for every other device when omitted
     */
    function ask(session: DeviceSession | null = null) {
        target = session;
        form.reset();
        form.clearErrors();
        open = true;
    }
</script>

<AppHead title={t('settings.nav.sessions')} />

{#snippet actions(current: AnyForm)}
    <Button type="button" variant="outline" disabled={current.processing} onclick={() => (open = false)}>{t('common.cancel')}</Button>
    <Button type="submit" variant="destructive" disabled={current.processing}>
        {#if current.processing}
            <Spinner />
        {/if}
        {target ? t('settings.sessions.revoke') : t('settings.sessions.revokeAll')}
    </Button>
{/snippet}

<Card class="settings-card">
    <CardHeader>
        <CardTitle>{t('settings.sessions.title')}</CardTitle>
        <CardDescription>{t('settings.sessions.description')}</CardDescription>
    </CardHeader>
    <CardContent class="settings-stack">
        {#if sessions.length}
            <ul class="settings-list">
                {#each sessions as session (session.key)}
                    <li class="settings-list-item">
                        <Icon name={deviceIcon(session)} class="settings-list-icon" />
                        <div class="settings-list-meta">
                            <p class="settings-list-title">
                                {deviceLabel(session)}
                                {#if session.is_current}
                                    <Badge variant="outline">{t('settings.sessions.thisDevice')}</Badge>
                                {/if}
                            </p>
                            <p class="settings-list-detail">IP {session.ip_address ?? '—'} · {t('settings.sessions.lastActivity')}: {session.last_activity ?? '—'}</p>
                        </div>
                        {#if !session.is_current}
                            <Button variant="outline" size="sm" onclick={() => ask(session)}>{t('settings.sessions.revoke')}</Button>
                        {/if}
                    </li>
                {/each}
            </ul>
        {:else}
            <p class="settings-note">{t('settings.sessions.empty')}</p>
        {/if}

        {#if hasOthers}
            <div class="settings-actions">
                <Button variant="destructive" onclick={() => ask()}>{t('settings.sessions.revokeAll')}</Button>
            </div>
        {/if}
    </CardContent>
</Card>

<Card class="settings-card">
    <CardHeader>
        <CardTitle>{t('settings.loginHistory.title')}</CardTitle>
        <CardDescription>{t('settings.loginHistory.description')}</CardDescription>
    </CardHeader>
    <CardContent>
        {#if loginHistory.length}
            <ul class="settings-list">
                {#each loginHistory as attempt (attempt.id)}
                    <li class="settings-list-item" data-status={attempt.status}>
                        <Icon name={attempt.status === 'success' ? 'tabler:circle-check' : 'tabler:alert-triangle'} class="settings-list-icon" />
                        <div class="settings-list-meta">
                            <p class="settings-list-title">
                                {deviceLabel(attempt)}
                                <Badge variant={attempt.status === 'success' ? 'outline' : 'destructive'}>
                                    {attempt.status === 'success' ? t('settings.loginHistory.success') : t('settings.loginHistory.failed')}
                                </Badge>
                            </p>
                            <p class="settings-list-detail">
                                {attempt.created_at ?? '—'} · IP {attempt.ip_address ?? '—'}
                                {#if attempt.status === 'failed'}
                                    · {t('settings.loginHistory.reason')}: {reasonLabel(attempt.reason)}
                                {/if}
                            </p>
                        </div>
                    </li>
                {/each}
            </ul>
        {:else}
            <p class="settings-note">{t('settings.loginHistory.empty')}</p>
        {/if}
    </CardContent>
</Card>

<Dialog bind:open>
    <DialogContent>
        <DialogHeader>
            <DialogTitle>{target ? t('settings.sessions.revokeTitle') : t('settings.sessions.revokeAllTitle')}</DialogTitle>
            <DialogDescription>
                {target ? t('settings.sessions.revokeDesc', { device: deviceLabel(target) }) : t('settings.sessions.revokeAllDesc')}
            </DialogDescription>
        </DialogHeader>
        <AppForm {form} {action} {options} precognitive={false} layout="stack" {actions} class="settings-dialog-form">
            <PasswordElement name="current_password" label={t('settings.sessions.passwordLabel')} required />
        </AppForm>
    </DialogContent>
</Dialog>
