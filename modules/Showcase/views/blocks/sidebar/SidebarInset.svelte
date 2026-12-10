<script lang="ts">
    /**
     * define import
     */
    import ShowcaseCode from '../../partials/ShowcaseCode.svelte';
    import SidebarPreview from './parts/SidebarPreview.svelte';

    /**
     * define variable
     *
     * The page sits in a rounded panel inside the sidebar colour.
     */
    const config = `'sidebar' => [
    'variant' => 'inset',
    'collapsible' => 'icon',
    'side' => 'left',
],`;
</script>

<SidebarPreview variant="inset" collapsible="icon" side="left" />
<ShowcaseCode source={config} path="config/ui.php" open />
