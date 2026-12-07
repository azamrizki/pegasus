<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Icon } from '@/frontend/components/ui/icon';

    import PaginationLink from './PaginationLink.svelte';

    /**
     * define types
     */
    type Props = Omit<ComponentProps<typeof PaginationLink>, 'children'>;

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<PaginationLink bind:ref aria-label="Go to previous page" size="default" class={['ui-pagination-previous', className]} {...rest}>
    <Icon name="chevron-left" />
    <span class="hidden sm:block">Previous</span>
</PaginationLink>
