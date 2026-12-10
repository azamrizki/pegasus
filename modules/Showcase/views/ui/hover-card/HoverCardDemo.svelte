<script lang="ts">
    /**
     * define import
     */
    import { Avatar, AvatarFallback, AvatarImage } from '@/frontend/components/ui/avatar';
    import { Button } from '@/frontend/components/ui/button';
    import { HoverCard, HoverCardContent, HoverCardTrigger } from '@/frontend/components/ui/hover-card';
</script>

<HoverCard>
    <HoverCardTrigger>
        {#snippet child({ props })}
            <Button variant="link" {...props}>@nextjs</Button>
        {/snippet}
    </HoverCardTrigger>
    <HoverCardContent class="w-80">
        <div class="flex justify-between gap-4">
            <Avatar>
                <AvatarImage src="https://github.com/vercel.png" />
                <AvatarFallback>VC</AvatarFallback>
            </Avatar>
            <div class="space-y-1">
                <h4 class="text-sm font-semibold">@nextjs</h4>
                <p class="text-sm">The React Framework – created and maintained by @vercel.</p>
                <div class="text-xs text-muted-foreground">Joined December 2021</div>
            </div>
        </div>
    </HoverCardContent>
</HoverCard>
