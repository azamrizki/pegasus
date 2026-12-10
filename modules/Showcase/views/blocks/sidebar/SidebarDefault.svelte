<script lang="ts">
    /**
     * define import
     */
    import ShowcaseCode from '../../partials/ShowcaseCode.svelte';
    import SidebarPreview from './parts/SidebarPreview.svelte';

    /**
     * define variable
     *
     * The app's sidebar is set in config/ui.php and applied by AppLayout; the preview only shows the result.
     */
    const config = `'sidebar' => [
    'variant' => 'sidebar',
    'collapsible' => 'icon',
    'side' => 'left',
],`;
</script>

<SidebarPreview variant="sidebar" collapsible="icon" side="left" />
<ShowcaseCode source={config} path="config/ui.php" open />
