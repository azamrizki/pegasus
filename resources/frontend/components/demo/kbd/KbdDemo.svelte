<script lang="ts">
    /**
     * define import
     */
    import { Kbd, KbdGroup } from '@/frontend/components/ui/kbd';
</script>

<div class="flex flex-col items-center gap-4">
    <KbdGroup>
        <Kbd>⌘</Kbd>
        <Kbd>⇧</Kbd>
        <Kbd>⌥</Kbd>
        <Kbd>⌃</Kbd>
    </KbdGroup>
    <KbdGroup>
        <Kbd>Ctrl</Kbd>
        <span>+</span>
        <Kbd>B</Kbd>
    </KbdGroup>
</div>
