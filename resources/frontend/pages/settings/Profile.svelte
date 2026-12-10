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

    import { page, useForm } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import SettingsController from '@/frontend/actions/App/Http/Controllers/SettingsController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import { AppForm, FormField, PasswordElement, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/frontend/components/ui/dialog';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Spinner } from '@/frontend/components/ui/spinner';

    /**
     * define types
     */
    interface Props {
        canDeleteAccount: boolean;
    }

    /**
     * define props
     */
    let { canDeleteAccount }: Props = $props();

    /**
     * define initialization
     *
     * The profile form is seeded once from the shared `auth.user`; a successful save takes the stored values again.
     */
    const { t } = useI18n();
    const form = useForm(SettingsController.updateProfile(), untrack(profileData));
    const deleteForm = useForm(SettingsController.destroyAccount(), { password: '' });

    /**
     * define variable
     *
     * The delete dialog checks the password on submit only, so Precognition is off there.
     */
    const operator = $derived(page.props.auth.user);
    let deleting = $state(false);
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            form.defaults(profileData());
            form.reset();
        },
    };
    const deleteOptions = {
        onSuccess: () => (deleting = false),
        onError: () => deleteForm.reset(),
    };

    /**
     * the editable profile fields of the signed-in operator
     */
    function profileData() {
        const user = page.props.auth.user;

        return {
            fullname: user?.fullname ?? '',
            email: user?.email ?? '',
            phone: user?.phone ?? '',
        };
    }

    /**
     * open the delete dialog with an empty password field
     */
    function askDelete() {
        deleteForm.reset();
        deleteForm.clearErrors();
        deleting = true;
    }
</script>

<AppHead title={t('settings.nav.profile')} />

{#snippet deleteActions(current: AnyForm)}
    <Button type="button" variant="outline" disabled={current.processing} onclick={() => (deleting = false)}>{t('common.cancel')}</Button>
    <Button type="submit" variant="destructive" disabled={current.processing}>
        {#if current.processing}
            <Spinner />
        {/if}
        {t('settings.account.delete')}
    </Button>
{/snippet}

{#if operator}
    <Card class="settings-card">
        <CardHeader>
            <CardTitle>{t('settings.profile.title')}</CardTitle>
            <CardDescription>{t('settings.profile.description')}</CardDescription>
        </CardHeader>
        <CardContent>
            <AppForm {form} {options} submitLabel={t('settings.profile.save')}>
                <TextElement name="fullname" label={t('settings.profile.fullname')} autocomplete="name" span="half" required />
                <FormField label={t('settings.profile.username')} labelFor="settings-username" description={t('settings.profile.usernameHint')} span="half">
                    <Input id="settings-username" value={operator.username} disabled />
                </FormField>
                <TextElement name="email" type="email" label={t('settings.profile.email')} autocomplete="email" span="half" />
                <TextElement name="phone" label={t('settings.profile.phone')} autocomplete="tel" span="half" />
            </AppForm>
        </CardContent>
    </Card>

    {#if canDeleteAccount}
        <Card class="settings-card settings-danger">
            <CardHeader>
                <CardTitle>{t('settings.account.title')}</CardTitle>
                <CardDescription>{t('settings.account.description')}</CardDescription>
            </CardHeader>
            <CardContent>
                <Button variant="destructive" onclick={askDelete}>
                    <Icon name="tabler:trash" />
                    {t('settings.account.delete')}
                </Button>
            </CardContent>
        </Card>

        <Dialog bind:open={deleting}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{t('settings.account.confirmTitle')}</DialogTitle>
                    <DialogDescription>{t('settings.account.confirmDesc')}</DialogDescription>
                </DialogHeader>
                <AppForm form={deleteForm} options={deleteOptions} precognitive={false} layout="stack" actions={deleteActions} class="settings-dialog-form">
                    <PasswordElement name="password" label={t('settings.account.passwordLabel')} required />
                </AppForm>
            </DialogContent>
        </Dialog>
    {/if}
{/if}
