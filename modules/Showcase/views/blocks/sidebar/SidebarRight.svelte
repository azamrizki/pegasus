<script lang="ts">
    /**
     * define import
     */
    import ShowcaseCode from '../../partials/ShowcaseCode.svelte';
    import SidebarPreview from './parts/SidebarPreview.svelte';

    /**
     * define variable
     *
     * The sidebar on the right; AppLayout puts it after the content.
     */
    const config = `'sidebar' => [
    'variant' => 'sidebar',
    'collapsible' => 'icon',
    'side' => 'right',
],`;
</script>

<SidebarPreview variant="sidebar" collapsible="icon" side="right" />
<ShowcaseCode source={config} path="config/ui.php" open />
