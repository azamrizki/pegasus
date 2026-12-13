<!--
@component
NamePrefix — renders its children under a dot-path prefix, so the elements inside bind to `prefix.<name>`. ListElement
wraps each row in one (`items.2`); a moved row gets its new index through the reactive prefix.

```svelte
<NamePrefix prefix={`items.${index}`}>
    <TextElement name="name" />
</NamePrefix>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { setNamePrefixContext } from '@/frontend/lib/form/core/context.svelte';

    /**
     * define types
     */
    interface Props {
        /** the full dot path the children are relative to */
        prefix: string;
        children: Snippet;
    }

    /**
     * define props
     */
    let { prefix, children }: Props = $props();

    /**
     * define injection
     */
    setNamePrefixContext(() => prefix);
</script>

{@render children()}
