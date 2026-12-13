<!--
@component
KbdShortcut — a keyboard shortcut in the operator's platform keys: `keys` is written once, platform-free
(`mod+enter`, `mod+s`, `mod+shift+p`; see utils/shortcut.ts), and shows ⌘ ↵ on macOS and iOS, Ctrl Enter on
Windows and Linux. A KbdGroup of Kbd, one per key; `class` goes to the group.

```svelte
<KbdShortcut keys="mod+enter" />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    import { useShortcut } from '@/frontend/composables/useShortcut';

    import Kbd from './Kbd.svelte';
    import KbdGroup from './KbdGroup.svelte';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLElement> {
        /** the shortcut, e.g. `mod+enter` */
        keys: string;
    }

    /**
     * define props
     */
    let { keys, ...rest }: Props = $props();

    /**
     * define initialization
     */
    const shortcut = useShortcut();
</script>

<KbdGroup title={shortcut.label(keys)} {...rest}>
    {#each shortcut.keys(keys) as key, index (index)}
        <Kbd>{key}</Kbd>
    {/each}
</KbdGroup>
