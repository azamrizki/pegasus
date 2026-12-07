<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
    import { Toggle } from '@/frontend/components/ui/toggle';
</script>

<Toggle aria-label="Toggle bookmark" size="sm" variant="outline" class="data-[state=on]:bg-transparent data-[state=on]:*:[svg]:fill-blue-500 data-[state=on]:*:[svg]:stroke-blue-500">
    <Icon name="bookmark" />
    Bookmark
</Toggle>
