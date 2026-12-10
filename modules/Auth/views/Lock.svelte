<script lang="ts">
    /**
     * define import
     */

    import { Form, page, useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/actions/Modules/Auth/Http/Controllers/AuthController';
    import PinController from '@/frontend/actions/Modules/Auth/Http/Controllers/PinController';
    import { AppForm, PinElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import AuthCard from './partials/AuthCard.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const form = useForm(PinController.unlock(), { pin: '' });

    /**
     * define variable
     */
    const name = $derived(page.props.auth.user?.fullname || page.props.auth.user?.username || '');
    const options = { onError: () => form.reset() };

    /**
     */

    /**
     * send the PIN as soon as all 6 digits are typed
     */
    function submit() {
        if (!form.processing) form.submit(options);
    }
</script>

{#snippet actions()}
    <Button type="submit" disabled={form.processing}>
        {#if form.processing}
            <Spinner />
        {/if}
        {form.processing ? t('auth.lock.unlocking') : t('auth.lock.unlock')}
    </Button>
{/snippet}

<AuthCard title={t('auth.lock.title')} subtitle={t('auth.lock.hint', { name })}>
    <AppForm {form} {options} precognitive={false} layout="stack" {actions} class="login-fields">
        <PinElement name="pin" label={t('auth.lock.label')} class="login-otp" onComplete={submit} />
    </AppForm>

    <Form {...AuthController.logout.form()}>
        <Button type="submit" variant="link" class="w-full">{t('auth.lock.signOut')}</Button>
    </Form>
</AuthCard>
