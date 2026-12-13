<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, TextElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ username: 'ayu.lestari', subdomain: '', referral: 'PGS-2026', locked: 'superadmin' });
</script>

<FieldScope value={values}>
    <TextElement name="username" label={t('showcase.form.fields.username')} maxlength={30} counter description={t('showcase.form.hints.username')} />
    <TextElement name="subdomain" label={t('showcase.form.fields.subdomain')} prefix="https://" suffix=".example.com" info={t('showcase.form.hints.subdomain')} />
    <TextElement name="referral" label={t('showcase.form.fields.referral')} suffix="icon:lock" readonly />
    <TextElement name="locked" label={t('showcase.form.fields.locked')} disabled />
</FieldScope>
