<script lang="ts">
    /**
     * define import
     */
    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';

    import { AppForm, ButtonElement, CheckboxElement, PasswordElement, TextElement } from '@/frontend/components/form';
    import AuthLayout from '@/frontend/layouts/AuthLayout.svelte';
    import ShowcaseCode from '../../partials/ShowcaseCode.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const toast = useToast();
    const form = useForm({ username: '', password: '', remember: false });

    /**
     * define variable
     *
     * Every auth screen takes its layout from config/ui.php; `variant` here picks it for this preview only.
     */
    const config = `'auth' => [
    'layout' => 'showcase',
    'image_side' => 'left',
],`;

    /**
     * a preview posts nowhere
     */
    function preview() {
        toast.info(t('showcase.blocks.previewOnly'));
    }
</script>

{#snippet actions()}
    <ButtonElement submit label={t('auth.signIn')} />
{/snippet}

<div class="showcase-blocks-frame">
    <AuthLayout pageTitle={false} variant="showcase" title={t('auth.heading')} subtitle={t('auth.subheading')}>
        <AppForm {form} precognitive={false} layout="stack" {actions} onsubmit={preview} class="login-fields">
            <TextElement name="username" label={t('auth.username')} autocomplete="off" placeholder={t('auth.usernamePlaceholder')} required />
            <PasswordElement name="password" label={t('auth.password')} autocomplete="off" required />
            <CheckboxElement name="remember" label={t('auth.remember')} />
        </AppForm>
    </AuthLayout>
</div>
<ShowcaseCode source={config} path="config/ui.php" open />
