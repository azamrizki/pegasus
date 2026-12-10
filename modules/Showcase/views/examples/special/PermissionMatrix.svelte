<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, PermissionMatrixElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ permissions: ['operator.read', 'role.read'] });
    const items = ['operator', 'role', 'permission'].flatMap((resource) =>
        ['read', 'create', 'update', 'delete'].map((action) => ({ value: `${resource}.${action}` })),
    );
</script>

<FieldScope value={values}>
    <PermissionMatrixElement name="permissions" label={t('showcase.form.fields.permissions')} {items} />
</FieldScope>
