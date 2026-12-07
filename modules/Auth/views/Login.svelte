<script lang="ts">
    /**
     * define import
     */
    import { Form } from '@inertiajs/svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import { Field, FieldError, FieldGroup, FieldLabel } from '@/frontend/components/ui/field';
    import { Input } from '@/frontend/components/ui/input';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/actions/Modules/Auth/Http/Controllers/AuthController';
    import AuthCard from './partials/AuthCard.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<AuthCard title={t('auth.heading')} subtitle={t('auth.subheading')}>
    <Form {...AuthController.login.form()} resetOnError={['password']}>
        {#snippet children({ errors, processing })}
            <FieldGroup>
                <Field data-invalid={!!errors.username}>
                    <FieldLabel for="username">{t('auth.username')}</FieldLabel>
                    <Input id="username" name="username" autocomplete="username" placeholder={t('auth.usernamePlaceholder')} aria-invalid={!!errors.username} required />
                    <FieldError errors={[{ message: errors.username }]} />
                </Field>
                <Field data-invalid={!!errors.password}>
                    <FieldLabel for="password">{t('auth.password')}</FieldLabel>
                    <Input id="password" name="password" type="password" autocomplete="current-password" aria-invalid={!!errors.password} required />
                    <FieldError errors={[{ message: errors.password }]} />
                </Field>
                <Field orientation="horizontal">
                    <Checkbox id="remember" name="remember" value="1" />
                    <FieldLabel for="remember">{t('auth.remember')}</FieldLabel>
                </Field>
                <Field>
                    <Button type="submit" disabled={processing}>
                        {#if processing}
                            <Spinner />
                        {/if}
                        {processing ? t('auth.signingIn') : t('auth.signIn')}
                    </Button>
                </Field>
            </FieldGroup>
        {/snippet}
    </Form>
</AuthCard>
