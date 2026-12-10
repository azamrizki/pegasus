<script lang="ts">
    /**
     * define import
     */
    import { Form, page } from '@inertiajs/svelte';
    import { PinInput } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Field, FieldError, FieldGroup, FieldLabel } from '@/frontend/components/ui/field';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/actions/Modules/Auth/Http/Controllers/AuthController';
    import PinController from '@/frontend/actions/Modules/Auth/Http/Controllers/PinController';
    import AuthCard from './partials/AuthCard.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const name = $derived(page.props.auth.user?.fullname || page.props.auth.user?.username || '');
</script>

<AuthCard title={t('auth.lock.title')} subtitle={t('auth.lock.hint', { name })}>
    <Form {...PinController.unlock.form()} resetOnError>
        {#snippet children({ errors, processing, submit })}
            <FieldGroup>
                <Field data-invalid={!!errors.pin}>
                    <FieldLabel for="pin">{t('auth.lock.label')}</FieldLabel>
                    <PinInput id="pin" name="pin" class="login-otp" invalid={!!errors.pin} disabled={processing} onComplete={() => submit()} />
                    <FieldError errors={[{ message: errors.pin }]} />
                </Field>
                <Field>
                    <Button type="submit" disabled={processing}>
                        {#if processing}
                            <Spinner />
                        {/if}
                        {processing ? t('auth.lock.unlocking') : t('auth.lock.unlock')}
                    </Button>
                </Field>
            </FieldGroup>
        {/snippet}
    </Form>

    <Form {...AuthController.logout.form()}>
        <Button type="submit" variant="link" class="w-full">{t('auth.lock.signOut')}</Button>
    </Form>
</AuthCard>
