<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';

    import ShowcaseController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseController';
    import { ButtonElement, FieldScope } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const toast = useToast();

    /**
     * define variable
     */
    const values = $state({});
    let loading = $state(false);

    /**
     * pretend to work for a moment
     */
    function refresh() {
        loading = true;
        setTimeout(() => {
            loading = false;
            toast.success(t('showcase.form.flash.refreshed'));
        }, 1200);
    }
</script>

<FieldScope value={values} layout="inline">
    <ButtonElement icon="send" label={t('showcase.actions.send')} onclick={() => toast.info(t('showcase.actions.send'))} />
    <ButtonElement icon="refresh-cw" variant="outline" label={t('showcase.actions.refresh')} {loading} onclick={refresh} />
    <ButtonElement variant="secondary" label={t('common.view')} iconRight="arrow-right" href={ShowcaseController.index.url()} />
    <ButtonElement variant="ghost" icon="copy" label={t('table.copyValue')} onclick={() => toast.info(t('table.copyValue'))} />
    <ButtonElement variant="destructive" icon="trash-2" label={t('common.delete')} onclick={() => toast.error(t('common.delete'))} />
    <ButtonElement variant="outline" icon="pencil" ariaLabel={t('common.edit')} size="icon" disabled />
</FieldScope>
