<script lang="ts">
    /**
     * define import
     */
    import type { SVGAttributes } from 'svelte/elements';
    import type { IconName } from '@/frontend/lib/ui/icon/icons';

    import { icons } from '@/frontend/lib/ui/icon/icons';

    /**
     * define types
     */
    interface Props extends SVGAttributes<SVGSVGElement> {
        name: IconName;
        size?: number | string;
        strokeWidth?: number | string;
    }

    /**
     * define props
     */
    let { name, size = 24, strokeWidth = 2, class: className, ...rest }: Props = $props();

    /**
     * define variable
     *
     * Mirrors the classes lucide-react and @tabler/icons-react put on their <svg>. Tabler's filled
     * icons ("tabler:<name>-filled") are painted with fill instead of stroke, like @tabler/icons-react.
     */
    const filled = $derived(name.startsWith('tabler:') && name.endsWith('-filled'));
    const brand = $derived(name.startsWith('tabler:') ? ['icon', 'icon-tabler', filled ? 'icons-tabler-filled' : 'icons-tabler-outline', `icon-tabler-${name.slice(7)}`] : ['lucide', `lucide-${name}`]);
</script>

<svg
    xmlns="http://www.w3.org/2000/svg"
    width={size}
    height={size}
    viewBox="0 0 24 24"
    fill={filled ? 'currentColor' : 'none'}
    stroke={filled ? 'none' : 'currentColor'}
    stroke-width={filled ? undefined : strokeWidth}
    stroke-linecap={filled ? undefined : 'round'}
    stroke-linejoin={filled ? undefined : 'round'}
    aria-hidden="true"
    class={[...brand, className]}
    {...rest}
>
    {@html icons[name]}
</svg>
