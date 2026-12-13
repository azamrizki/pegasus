<script lang="ts">
    /**
     * define import
     */
    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';

    import { AppForm, ButtonElement, PasswordElement, TextElement } from '@/frontend/components/form';
    import AuthLayout from '@/frontend/layouts/AuthLayout.svelte';
    import ShowcaseCode from '../../partials/ShowcaseCode.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const toast = useToast();
    const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });

    /**
     * define variable
     *
     * The sign-up screen (modules/Auth/views/Register.svelte) shares the layout of the sign-in screen; `image_side`
     * moves the picture of the image and split layouts.
     */
    const config = `'auth' => [
    'layout' => 'split',
    'image_side' => 'right',
],`;

    /**
     * a preview posts nowhere
     */
    function preview() {
        toast.info(t('showcase.blocks.previewOnly'));
    }
</script>

{#snippet actions()}
    <ButtonElement submit label={t('auth.register.submit')} />
{/snippet}

<div class="showcase-blocks-frame">
    <AuthLayout pageTitle={false} variant="split" imageSide="right" title={t('auth.register.title')} subtitle={t('auth.register.subtitle')}>
        <AppForm {form} precognitive={false} layout="stack" {actions} onsubmit={preview} class="login-fields">
            <TextElement name="name" label={t('auth.register.name')} autocomplete="off" placeholder={t('auth.register.namePlaceholder')} required />
            <TextElement name="email" type="email" label={t('auth.register.email')} autocomplete="off" placeholder={t('auth.register.emailPlaceholder')} required />
            <PasswordElement name="password" label={t('auth.password')} autocomplete="new-password" required />
            <PasswordElement name="password_confirmation" label={t('auth.register.passwordConfirmation')} autocomplete="new-password" required />
        </AppForm>
    </AuthLayout>
</div>
<ShowcaseCode source={config} path="config/ui.php" open />
