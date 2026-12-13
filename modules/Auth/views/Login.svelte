<script lang="ts">
    /**
     * define import
     */
    import { Link, useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/AuthController';
    import RegisterController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/RegisterController';
    import { AppForm, ButtonElement, CheckboxElement, PasswordElement, TextElement } from '@/frontend/components/form';
    import AuthLayout from '@/frontend/layouts/AuthLayout.svelte';

    /**
     * define types
     */
    interface Props {
        /** registration is open: show the sign-up link */
        canRegister?: boolean;
    }

    /**
     * define props
     */
    let { canRegister = false }: Props = $props();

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
</script>

{#snippet actions()}
    <ButtonElement submit label={form.processing ? t('auth.signingIn') : t('auth.signIn')} />
{/snippet}

<AuthLayout title={t('auth.heading')} subtitle={t('auth.subheading')}>
    <AppForm {form} {options} precognitive={false} layout="stack" {actions} class="login-fields">
        <TextElement name="username" label={t('auth.username')} autocomplete="username" placeholder={t('auth.usernamePlaceholder')} required />
        <PasswordElement name="password" label={t('auth.password')} required />
        <CheckboxElement name="remember" label={t('auth.remember')} />
    </AppForm>
    {#if canRegister}
        <p class="login-alt">
            {t('auth.noAccount')}
            <Link href={RegisterController.create.url()}>{t('auth.signUp')}</Link>
        </p>
    {/if}
</AuthLayout>
