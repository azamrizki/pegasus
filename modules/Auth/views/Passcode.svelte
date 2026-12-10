<script lang="ts">
    /**
     * define import
     */

    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/actions/Modules/Auth/Http/Controllers/AuthController';
    import { AppForm, PasswordElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import AuthCard from './partials/AuthCard.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const form = useForm(AuthController.passcode(), { passcode: '' });

    /**
     * define variable
     */
    const options = { onError: () => form.reset() };

    /**
     */
</script>

{#snippet actions()}
    <Button type="submit" disabled={form.processing}>
        {#if form.processing}
            <Spinner />
        {/if}
        {form.processing ? t('auth.passcode.verifying') : t('auth.passcode.continue')}
    </Button>
{/snippet}

<AuthCard title={t('auth.passcode.title')} subtitle={t('auth.passcode.hint')}>
    <AppForm {form} {options} precognitive={false} layout="stack" {actions} class="login-fields">
        <PasswordElement name="passcode" label={t('auth.passcode.label')} autocomplete="off" required />
    </AppForm>
</AuthCard>
