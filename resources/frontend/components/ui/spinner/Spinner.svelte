<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    type Props = Omit<ComponentProps<typeof Icon>, 'name'>;

    /**
     * define props
     *
     * The svg has no `ref`: Icon does not expose its element. aria-hidden is cleared below because
     * lucide-react drops it when the icon carries an aria-label.
     */
    let { class: className, ...rest }: Props = $props();
</script>

<Icon name="loader-circle" role="status" aria-label="Loading" aria-hidden={undefined} class={['ui-spinner', className]} {...rest} />
