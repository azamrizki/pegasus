<script lang="ts">
    /**
     * define import
     */

    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/actions/Modules/Auth/Http/Controllers/AuthController';
    import { AppForm, CheckboxElement, PasswordElement, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import AuthCard from './partials/AuthCard.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const form = useForm(AuthController.login(), { username: '', password: '', remember: false });

    /**
     * define variable
     *
     * A failed sign-in clears the password only, so the username stays for the next try.
     */
    const options = { onError: () => form.reset('password') };

    /**
     */
</script>

{#snippet actions()}
    <Button type="submit" disabled={form.processing}>
        {#if form.processing}
            <Spinner />
        {/if}
        {form.processing ? t('auth.signingIn') : t('auth.signIn')}
    </Button>
{/snippet}

<AuthCard title={t('auth.heading')} subtitle={t('auth.subheading')}>
    <AppForm {form} {options} precognitive={false} layout="stack" {actions} class="login-fields">
        <TextElement name="username" label={t('auth.username')} autocomplete="username" placeholder={t('auth.usernamePlaceholder')} required />
        <PasswordElement name="password" label={t('auth.password')} required />
        <CheckboxElement name="remember" label={t('auth.remember')} />
    </AppForm>
</AuthCard>
