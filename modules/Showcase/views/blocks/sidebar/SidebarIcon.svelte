<script lang="ts">
    /**
     * define import
     */
    import ShowcaseCode from '../../partials/ShowcaseCode.svelte';
    import SidebarPreview from './parts/SidebarPreview.svelte';

    /**
     * define variable
     *
     * Folded to an icon rail; the labels become tooltips.
     */
    const config = `'sidebar' => [
    'variant' => 'sidebar',
    'collapsible' => 'icon',
    'side' => 'left',
],`;
</script>

<SidebarPreview variant="sidebar" collapsible="icon" side="left" collapsed />
<ShowcaseCode source={config} path="config/ui.php" open />
