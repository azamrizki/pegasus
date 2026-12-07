<script lang="ts">
    /**
     * define import
     */
    import { blockExamples, demoExamples, demoGroups } from './registry';

    /**
     * define types
     */
    interface Props {
        example?: string | null;
    }

    /**
     * define props
     */
    let { example = null }: Props = $props();

    /**
     * define variable
     */
    const selected = $derived(demoExamples.find((item) => item.id === example));
    const block = $derived(selected ? undefined : blockExamples.find((item) => item.id === example));
</script>

{#if selected}
    <div class="bg-background" data-ui-example={selected.id}>
        <selected.component />
    </div>
{:else if block}
    {#await block.load() then Page}
        <!-- Same wrapper as ui.shadcn.com's /view page: a chart block's card drops its shadow there. -->
        <div class="bg-background *:data-[slot=card]:has-[[data-slot=chart]]:shadow-none" data-ui-example={block.id}>
            <Page />
        </div>
    {/await}
{:else}
    <main class="mx-auto flex max-w-5xl flex-col gap-12 px-6 py-10">
        <header class="flex flex-col gap-2">
            <h1 class="text-3xl font-semibold tracking-tight">Components</h1>
            <p class="text-muted-foreground">
                shadcn/ui new-york-v4, rewritten in Svelte 5. {demoExamples.length} examples across {demoGroups.length} components.
            </p>
        </header>

        {#each demoGroups as group (group.name)}
            <section id={group.name} class="flex flex-col gap-4">
                <h2 class="text-xl font-semibold tracking-tight">{group.name}</h2>
                {#each group.examples as item (item.id)}
                    <div class="flex flex-col gap-2">
                        <a href="?example={item.id}" class="font-mono text-xs text-muted-foreground hover:underline">{item.id}</a>
                        <div class="flex min-h-40 items-center justify-center rounded-lg border p-10">
                            <item.component />
                        </div>
                    </div>
                {/each}
            </section>
        {/each}

        {#if blockExamples.length}
            <section id="blocks" class="flex flex-col gap-4">
                <h2 class="text-xl font-semibold tracking-tight">blocks</h2>
                <p class="text-sm text-muted-foreground">Whole pages: open one to see it.</p>
                <div class="flex flex-wrap gap-x-4 gap-y-2">
                    {#each blockExamples as item (item.id)}
                        <a href="?example={item.id}" class="font-mono text-xs text-muted-foreground hover:underline">{item.id}</a>
                    {/each}
                </div>
            </section>
        {/if}
    </main>
{/if}
