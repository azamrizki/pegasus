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
    import { page, useForm } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import SettingsController from '@/frontend/wayfinder/actions/App/Http/Controllers/SettingsController';
    import { PageTitle } from '@/frontend/components/page';
    import { AppForm, ButtonElement, FormActions, PasswordElement, StaticElement, TextElement } from '@/frontend/components/form';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/frontend/components/ui/dialog';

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

<PageTitle title={t('settings.nav.profile')} />

{#snippet deleteActions()}
    <ButtonElement variant="outline" label={t('common.cancel')} onclick={() => (deleting = false)} />
    <ButtonElement submit variant="destructive" label={t('settings.account.delete')} />
{/snippet}

{#if operator}
    <Card class="settings-card">
        <CardHeader>
            <CardTitle>{t('settings.profile.title')}</CardTitle>
            <CardDescription>{t('settings.profile.description')}</CardDescription>
        </CardHeader>
        <CardContent>
            <AppForm {form} {options} submitLabel={t('settings.profile.save')}>
                <TextElement name="fullname" label={t('settings.profile.fullname')} autocomplete="name" required />
                <StaticElement label={t('settings.profile.username')} description={t('settings.profile.usernameHint')} value={operator.username} />
                <TextElement name="email" type="email" label={t('settings.profile.email')} autocomplete="email" />
                <TextElement name="phone" label={t('settings.profile.phone')} autocomplete="tel" />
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
                <FormActions>
                    <ButtonElement variant="destructive" icon="tabler:trash" label={t('settings.account.delete')} onclick={askDelete} />
                </FormActions>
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
