<script lang="ts">
    /**
     * define import
     */
    import {
        Breadcrumb,
        BreadcrumbItem,
        BreadcrumbLink,
        BreadcrumbList,
        BreadcrumbPage,
        BreadcrumbSeparator,
    } from '@/frontend/components/ui/breadcrumb';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Separator } from '@/frontend/components/ui/separator';
    import { useSidebar } from '@/frontend/components/ui/sidebar';

    import SearchForm from './SearchForm.svelte';

    /**
     * define injection
     */
    const sidebar = useSidebar();
</script>

<header class="sticky top-0 z-50 flex w-full items-center border-b bg-background">
    <div class="flex h-(--header-height) w-full items-center gap-2 px-4">
        <Button class="h-8 w-8" variant="ghost" size="icon" onclick={sidebar.toggleSidebar}>
            <Icon name="panel-left" />
        </Button>
        <Separator orientation="vertical" class="mr-2 h-4" />
        <Breadcrumb class="hidden sm:block">
            <BreadcrumbList>
                <BreadcrumbItem>
                    <BreadcrumbLink href="#">Build Your Application</BreadcrumbLink>
                </BreadcrumbItem>
                <BreadcrumbSeparator />
                <BreadcrumbItem>
                    <BreadcrumbPage>Data Fetching</BreadcrumbPage>
                </BreadcrumbItem>
            </BreadcrumbList>
        </Breadcrumb>
        <SearchForm class="w-full sm:ml-auto sm:w-auto" />
    </div>
</header>
