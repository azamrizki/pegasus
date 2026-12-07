<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/frontend/components/ui/command';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';

    /**
     * define variable
     */
    const frameworks = [
        { value: 'next.js', label: 'Next.js' },
        { value: 'sveltekit', label: 'SvelteKit' },
        { value: 'nuxt.js', label: 'Nuxt.js' },
        { value: 'remix', label: 'Remix' },
        { value: 'astro', label: 'Astro' },
    ];

    let open = $state(false);
    let value = $state('');
</script>

<Popover bind:open>
    <PopoverTrigger>
        {#snippet child({ props })}
            <Button variant="outline" {...props} role="combobox" aria-expanded={open} class="w-[200px] justify-between">
                {value ? frameworks.find((framework) => framework.value === value)?.label : 'Select framework...'}
                <Icon name="chevrons-up-down" class="opacity-50" />
            </Button>
        {/snippet}
    </PopoverTrigger>
    <PopoverContent class="w-[200px] p-0">
        <Command>
            <CommandInput placeholder="Search framework..." class="h-9" />
            <CommandList>
                <CommandEmpty>No framework found.</CommandEmpty>
                <CommandGroup>
                    {#each frameworks as framework (framework.value)}
                        <CommandItem
                            value={framework.value}
                            onSelect={(currentValue) => {
                                value = currentValue === value ? '' : currentValue;
                                open = false;
                            }}
                        >
                            {framework.label}
                            <Icon name="check" class={['ml-auto', value === framework.value ? 'opacity-100' : 'opacity-0']} />
                        </CommandItem>
                    {/each}
                </CommandGroup>
            </CommandList>
        </Command>
    </PopoverContent>
</Popover>
