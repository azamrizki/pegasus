<script lang="ts">
    /**
     * define import
     */
    import ShowcaseCode from '../../partials/ShowcaseCode.svelte';
    import SidebarPreview from './parts/SidebarPreview.svelte';

    /**
     * define variable
     *
     * Folding slides the whole sidebar out of view.
     */
    const config = `'sidebar' => [
    'variant' => 'sidebar',
    'collapsible' => 'offcanvas',
    'side' => 'left',
],`;
</script>

<SidebarPreview variant="sidebar" collapsible="offcanvas" side="left" collapsed />
<ShowcaseCode source={config} path="config/ui.php" open />
