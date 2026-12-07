<script lang="ts">
    /**
     * define import
     */
    import { Form } from '@inertiajs/svelte';
    import { Button } from '@/frontend/components/ui/button';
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

<AuthCard title={t('auth.passcode.title')} subtitle={t('auth.passcode.hint')}>
    <Form {...AuthController.passcode.form()} resetOnError>
        {#snippet children({ errors, processing })}
            <FieldGroup>
                <Field data-invalid={!!errors.passcode}>
                    <FieldLabel for="passcode">{t('auth.passcode.label')}</FieldLabel>
                    <Input id="passcode" name="passcode" type="password" autocomplete="off" aria-invalid={!!errors.passcode} required />
                    <FieldError errors={[{ message: errors.passcode }]} />
                </Field>
                <Field>
                    <Button type="submit" disabled={processing}>
                        {#if processing}
                            <Spinner />
                        {/if}
                        {processing ? t('auth.passcode.verifying') : t('auth.passcode.continue')}
                    </Button>
                </Field>
            </FieldGroup>
        {/snippet}
    </Form>
</AuthCard>
