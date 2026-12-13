<script lang="ts">
    /**
     * define import
     */
    import { Link, page } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import ChangelogController from '@/frontend/wayfinder/actions/App/Http/Controllers/ChangelogController';

    /**
     * define types
     */
    interface Props {
        appName: string;
    }

    /**
     * define props
     */
    let { appName }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * The release date is shown verbatim, as the backend formats it. The year comes from it too, so the server
     * and the browser render the same text.
     */
    const release = $derived(page.props.app);
    const year = $derived(release?.released_at?.slice(0, 4) || String(new Date().getFullYear()));
</script>

<footer class="app-footer">
    <p class="app-footer-copyright">{t('footer.copyright', { year, app: appName })}</p>
    {#if release?.version}
        <div class="app-footer-build" title={release.released_at ?? undefined}>
            <Link href={ChangelogController.index.url()} class="app-footer-version" title={t('changelog.view')}>v{release.version}</Link>
            {#if release.commit}
                <span class="app-footer-commit">{release.commit}</span>
            {/if}
            {#if release.released_at}
                <span class="app-footer-released">{release.released_at}</span>
            {/if}
        </div>
    {/if}
</footer>
