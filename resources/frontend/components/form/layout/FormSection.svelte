<!--
@component
FormSection — a titled block of fields inside an AppForm, spanning the whole grid; its fields keep the same 12-column
grid. Use it to split a long form ("Account", "Security").
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    /**
     * define types
     */
    interface Props {
        title?: string;
        description?: string;
        /** a line above the section */
        separated?: boolean;
        class?: string;
        children: Snippet;
    }

    /**
     * define props
     */
    let { title, description, separated = false, class: className, children }: Props = $props();
</script>

<section class={['form-section', className]} data-separated={separated ? '' : undefined}>
    {#if title || description}
        <header class="form-section-header">
            {#if title}<h3 class="form-section-title">{title}</h3>{/if}
            {#if description}<p class="form-section-description">{description}</p>{/if}
        </header>
    {/if}
    <div class="form-section-body">
        {@render children()}
    </div>
</section>
