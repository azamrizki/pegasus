<script lang="ts">
    /**
     * define import
     */
    import { Link, useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/AuthController';
    import RegisterController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/RegisterController';
    import { AppForm, ButtonElement, PasswordElement, TextElement } from '@/frontend/components/form';
    import AuthLayout from '@/frontend/layouts/AuthLayout.svelte';

    /**
     * define initialization
     *
     * Precognition checks each field on blur, so a taken username or email shows before the form is sent.
     */
    const { t } = useI18n();
    const form = useForm(RegisterController.store(), {
        name: '',
        username: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    /**
     * define variable
     *
     * A refused sign-up clears both passwords, so they are typed again together.
     */
    const options = { onError: () => form.reset('password', 'password_confirmation') };
</script>

{#snippet actions()}
    <ButtonElement submit label={form.processing ? t('auth.register.submitting') : t('auth.register.submit')} />
{/snippet}

<AuthLayout title={t('auth.register.title')} subtitle={t('auth.register.subtitle')}>
    <AppForm {form} {options} layout="stack" {actions} class="login-fields">
        <TextElement name="name" label={t('auth.register.name')} autocomplete="name" placeholder={t('auth.register.namePlaceholder')} required />
        <TextElement name="username" label={t('auth.username')} autocomplete="username" placeholder={t('auth.usernamePlaceholder')} required />
        <TextElement name="email" type="email" label={t('auth.register.email')} autocomplete="email" placeholder={t('auth.register.emailPlaceholder')} required />
        <PasswordElement name="password" label={t('auth.password')} autocomplete="new-password" required />
        <PasswordElement name="password_confirmation" label={t('auth.register.passwordConfirmation')} autocomplete="new-password" required />
    </AppForm>
    <p class="login-alt">
        {t('auth.register.haveAccount')}
        <Link href={AuthController.showLogin.url()}>{t('auth.signIn')}</Link>
    </p>
</AuthLayout>
