<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { Direction } from '@/frontend/components/ui/direction';
    import type { Orientation } from '@/frontend/lib/core/composables/useRovingFocus.svelte';
    import type { TabsActivationMode } from '@/frontend/lib/ui/tabs/context';

    import { useDirection } from '@/frontend/components/ui/direction';
    import { setTabsContext } from '@/frontend/lib/ui/tabs/context';

    /**
     * define types
     *
     * `activationMode="automatic"` selects a tab as soon as it gets focus; "manual" waits for Space/Enter/click.
     */
    interface Props extends Omit<HTMLAttributes<HTMLDivElement>, 'dir'> {
        value?: string;
        defaultValue?: string;
        onValueChange?: (value: string) => void;
        orientation?: Orientation;
        dir?: Direction;
        activationMode?: TabsActivationMode;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        defaultValue,
        value = $bindable(defaultValue),
        onValueChange,
        orientation = 'horizontal',
        dir,
        activationMode = 'automatic',
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define initialization
     */
    const direction = useDirection();

    /**
     * define variable
     */
    const baseId = $props.id();
    const resolvedDir = $derived(dir ?? direction.current);

    /**
     * define injection
     */
    setTabsContext({
        get value() {
            return value;
        },
        get orientation() {
            return orientation;
        },
        get dir() {
            return resolvedDir;
        },
        get activationMode() {
            return activationMode;
        },
        triggerId: (tab) => `${baseId}-trigger-${tab}`,
        contentId: (tab) => `${baseId}-content-${tab}`,
        select: (tab) => {
            if (tab === value) return;
            value = tab;
            onValueChange?.(tab);
        },
    });
</script>

<div bind:this={ref} dir={resolvedDir} data-orientation={orientation} data-slot="tabs" class={['ui-tabs', 'group/tabs', className]} {...rest}>
    {@render children?.()}
</div>
