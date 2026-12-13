<script lang="ts">
    /**
     * define import
     */
    import ShowcaseCode from '../../partials/ShowcaseCode.svelte';
    import SidebarPreview from './parts/SidebarPreview.svelte';

    /**
     * define variable
     *
     * Always open, without a toggle.
     */
    const config = `'sidebar' => [
    'variant' => 'sidebar',
    'collapsible' => 'none',
    'side' => 'left',
],`;
</script>

<SidebarPreview variant="sidebar" collapsible="none" side="left" />
<ShowcaseCode source={config} path="config/ui.php" open />
