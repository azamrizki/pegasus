<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, MultiSelectElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ skills: ['laravel'] });
    const skills = [
        { value: 'laravel', label: 'Laravel' },
        { value: 'svelte', label: 'Svelte' },
        { value: 'typescript', label: 'TypeScript' },
        { value: 'tailwind', label: 'Tailwind CSS' },
        { value: 'postgres', label: 'PostgreSQL' },
        { value: 'docker', label: 'Docker' },
    ];
</script>

<FieldScope value={values}>
    <MultiSelectElement name="skills" label={t('showcase.form.fields.skills')} options={skills} max={3} placeholder={t('showcase.form.placeholders.skills')} />
</FieldScope>
