<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { CheckboxGroupElement, FieldScope } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ channels: ['email'], stack: [] });
    const channels = $derived(['email', 'sms', 'push', 'whatsapp'].map((channel) => ({ value: channel, label: t(`showcase.form.channels.${channel}`) })));
    const stack = $derived([
        { value: 'laravel', label: 'Laravel', group: t('showcase.form.options.backend') },
        { value: 'postgres', label: 'PostgreSQL', group: t('showcase.form.options.backend') },
        { value: 'redis', label: 'Redis', group: t('showcase.form.options.backend') },
        { value: 'svelte', label: 'Svelte', group: t('showcase.form.options.frontend') },
        { value: 'typescript', label: 'TypeScript', group: t('showcase.form.options.frontend') },
        { value: 'tailwind', label: 'Tailwind CSS', group: t('showcase.form.options.frontend') },
    ]);
</script>

<FieldScope value={values}>
    <CheckboxGroupElement name="channels" label={t('showcase.form.fields.channels')} options={channels} layout="row" />
    <CheckboxGroupElement name="stack" label={t('showcase.form.fields.stack')} options={stack} searchable itemColumns={2} />
</FieldScope>
