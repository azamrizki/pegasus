<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';

    export const layout = AppLayout;
</script>

<script lang="ts">
    /**
     * define import
     */
    import type { CheckedState } from '@/frontend/components/ui/checkbox';
    import type { BadgeVariant } from '@/frontend/components/ui/badge';
    import type { IconName } from '@/frontend/components/ui/icon';

    import { SvelteSet } from 'svelte/reactivity';
    import { demoGroups } from '@/frontend/components/demo/registry';
    import { Alert, AlertDescription, AlertTitle } from '@/frontend/components/ui/alert';
    import { Avatar, AvatarFallback, AvatarImage } from '@/frontend/components/ui/avatar';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { ButtonGroup } from '@/frontend/components/ui/button-group';
    import { Card, CardAction, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/frontend/components/ui/empty';
    import { Field, FieldContent, FieldDescription, FieldGroup, FieldLabel, FieldSeparator } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { InputGroup, InputGroupAddon, InputGroupInput } from '@/frontend/components/ui/input-group';
    import { Item, ItemActions, ItemContent, ItemDescription, ItemMedia, ItemTitle } from '@/frontend/components/ui/item';
    import { Kbd } from '@/frontend/components/ui/kbd';
    import { Label } from '@/frontend/components/ui/label';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';
    import { Pagination, PaginationContent, PaginationItem, PaginationLink, PaginationNext, PaginationPrevious } from '@/frontend/components/ui/pagination';
    import { Progress } from '@/frontend/components/ui/progress';
    import { RadioGroup, RadioGroupItem } from '@/frontend/components/ui/radio-group';
    import { Slider } from '@/frontend/components/ui/slider';
    import { Switch } from '@/frontend/components/ui/switch';
    import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/frontend/components/ui/table';
    import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/frontend/components/ui/tabs';
    import { Textarea } from '@/frontend/components/ui/textarea';

    /**
     * define types
     */
    interface Stat {
        label: string;
        value: string;
        change: string;
        up: boolean;
        summary: string;
        note: string;
    }

    interface Customer {
        id: number;
        name: string;
        email: string;
        avatar: string;
        status: 'Active' | 'Pending' | 'Cancelled';
        plan: string;
        amount: number;
    }

    interface Goal {
        id: string;
        label: string;
        value: number;
    }

    interface Range {
        id: string;
        label: string;
        bars: number[];
    }

    /**
     * define variable
     *
     * Static sample data: the page exists to show every component inside a real dashboard layout.
     */
    const stats: Stat[] = [
        { label: 'Total Revenue', value: '$1,250.00', change: '+12.5%', up: true, summary: 'Trending up this month', note: 'Visitors for the last 6 months' },
        { label: 'New Customers', value: '1,234', change: '-20%', up: false, summary: 'Down 20% this period', note: 'Acquisition needs attention' },
        { label: 'Active Accounts', value: '45,678', change: '+12.5%', up: true, summary: 'Strong user retention', note: 'Engagement exceed targets' },
        { label: 'Growth Rate', value: '4.5%', change: '+4.5%', up: true, summary: 'Steady performance increase', note: 'Meets growth projections' },
    ];

    const ranges: Range[] = [
        { id: '3m', label: '3 months', bars: [42, 58, 35, 66, 72, 48, 80, 61, 54, 90, 76, 68] },
        { id: '30d', label: '30 days', bars: [30, 45, 62, 51, 70, 38, 57, 84, 66, 49, 73, 60] },
        { id: '7d', label: '7 days', bars: [55, 71, 40, 88, 64, 77, 52] },
    ];

    const goals: Goal[] = [
        { id: 'revenue', label: 'Quarterly revenue', value: 72 },
        { id: 'signups', label: 'New signups', value: 48 },
        { id: 'retention', label: 'Retention', value: 91 },
    ];

    const customers: Customer[] = [
        { id: 1, name: 'Olivia Martin', email: 'olivia.martin@email.com', avatar: 'https://github.com/shadcn.png', status: 'Active', plan: 'Pro', amount: 1999 },
        { id: 2, name: 'Jackson Lee', email: 'jackson.lee@email.com', avatar: 'https://github.com/maxleiter.png', status: 'Pending', plan: 'Team', amount: 390 },
        { id: 3, name: 'Isabella Nguyen', email: 'isabella.nguyen@email.com', avatar: 'https://github.com/evilrabbit.png', status: 'Active', plan: 'Pro', amount: 299 },
        { id: 4, name: 'William Kim', email: 'will@email.com', avatar: '', status: 'Cancelled', plan: 'Free', amount: 0 },
        { id: 5, name: 'Sofia Davis', email: 'sofia.davis@email.com', avatar: '', status: 'Active', plan: 'Enterprise', amount: 4500 },
    ];

    const statusVariant: Record<Customer['status'], BadgeVariant> = { Active: 'secondary', Pending: 'outline', Cancelled: 'destructive' };
    const statusIcon: Record<Customer['status'], IconName> = { Active: 'circle-check', Pending: 'loader', Cancelled: 'x' };
    const money = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });

    const selected = new SvelteSet<number>();
    const allSelected: CheckedState = $derived(selected.size === customers.length ? true : selected.size > 0 ? 'indeterminate' : false);

    let customerQuery = $state('');
    let galleryQuery = $state('');
    let gallerySearch = $state<HTMLInputElement | null>(null);

    const visibleCustomers = $derived(customers.filter((customer) => matches(customerQuery, customer.name, customer.email, customer.plan, customer.status)));
    const visibleGroups = $derived(demoGroups.filter((group) => matches(galleryQuery, group.name, ...group.examples.map((example) => example.id))));

    /**
     * case-insensitive "contains" over several fields; an empty query matches everything
     */
    function matches(query: string, ...fields: string[]): boolean {
        const needle = query.trim().toLowerCase();
        return !needle || fields.some((field) => field.toLowerCase().includes(needle));
    }

    /**
     * the header checkbox selects every row, or clears the selection when some are already picked
     */
    function toggleAll(checked: CheckedState) {
        selected.clear();
        if (checked === true) customers.forEach((customer) => selected.add(customer.id));
    }

    /**
     * add or remove one row from the selection
     */
    function toggleRow(id: number, checked: CheckedState) {
        if (checked === true) selected.add(id);
        else selected.delete(id);
    }

    /**
     * "/" jumps to the component search, unless the user is already typing somewhere
     */
    function handleKeydown(event: KeyboardEvent) {
        const target = event.target as HTMLElement;
        if (event.key !== '/' || target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) return;
        event.preventDefault();
        gallerySearch?.focus();
    }

    /**
     * two-letter fallback for avatars without an image
     */
    function initials(name: string): string {
        return name
            .split(' ')
            .map((part) => part[0])
            .join('')
            .slice(0, 2);
    }
</script>

<svelte:window onkeydown={handleKeydown} />

<div class="demo">
    <div class="demo-heading">
        <div>
            <h1 class="demo-title">Dashboard</h1>
            <p class="demo-subtitle">Every shadcn/ui new-york-v4 component, rewritten in Svelte 5, inside one admin layout.</p>
        </div>
        <ButtonGroup>
            <Button variant="outline" size="sm">
                <Icon name="file-text" />
                Export
            </Button>
            <Button size="sm">
                <Icon name="plus" />
                New project
            </Button>
        </ButtonGroup>
    </div>

    <section id="overview" class="demo-stats">
        {#each stats as stat (stat.label)}
            <Card class="demo-stat">
                <CardHeader>
                    <CardDescription>{stat.label}</CardDescription>
                    <CardTitle class="demo-stat-value">{stat.value}</CardTitle>
                    <CardAction>
                        <Badge variant="outline">
                            <Icon name={stat.up ? 'trending-up' : 'trending-down'} />
                            {stat.change}
                        </Badge>
                    </CardAction>
                </CardHeader>
                <CardFooter class="demo-stat-footer">
                    <div class="demo-stat-summary">
                        {stat.summary}
                        <Icon name={stat.up ? 'trending-up' : 'trending-down'} class="size-4" />
                    </div>
                    <div class="text-muted-foreground">{stat.note}</div>
                </CardFooter>
            </Card>
        {/each}
    </section>

    <section id="analytics" class="demo-analytics">
        <Card class="lg:col-span-4">
            <Tabs defaultValue="3m" class="gap-6">
                <CardHeader>
                    <CardTitle>Total Visitors</CardTitle>
                    <CardDescription>Total for the selected period</CardDescription>
                    <CardAction class="demo-card-action">
                        <TabsList>
                            {#each ranges as range (range.id)}
                                <TabsTrigger value={range.id}>{range.label}</TabsTrigger>
                            {/each}
                        </TabsList>
                    </CardAction>
                </CardHeader>
                <CardContent>
                    {#each ranges as range (range.id)}
                        <TabsContent value={range.id}>
                            <div class="demo-bars" role="img" aria-label="Visitors, last {range.label}">
                                {#each range.bars as bar, index (index)}
                                    <span class="demo-bar" style:--bar="{bar}%"></span>
                                {/each}
                            </div>
                        </TabsContent>
                    {/each}
                </CardContent>
            </Tabs>
        </Card>

        <Card class="lg:col-span-3">
            <CardHeader>
                <CardTitle>Goals</CardTitle>
                <CardDescription>Progress towards this quarter's targets</CardDescription>
            </CardHeader>
            <CardContent class="demo-goals">
                {#each goals as goal (goal.id)}
                    <div class="demo-goal">
                        <div class="demo-goal-label">
                            <span>{goal.label}</span>
                            <span class="text-muted-foreground tabular-nums">{goal.value}%</span>
                        </div>
                        <Progress value={goal.value} aria-label={goal.label} />
                    </div>
                {/each}
                <Item variant="outline" size="sm">
                    <ItemMedia>
                        <Icon name="badge-check" class="size-5" />
                    </ItemMedia>
                    <ItemContent>
                        <ItemTitle>Your profile has been verified.</ItemTitle>
                        <ItemDescription>Two-factor authentication is on.</ItemDescription>
                    </ItemContent>
                    <ItemActions>
                        <Icon name="chevron-right" class="size-4" />
                    </ItemActions>
                </Item>
            </CardContent>
        </Card>
    </section>

    <section id="customers">
        <Card>
            <CardHeader>
                <CardTitle>Customers</CardTitle>
                <CardDescription>Recent customers and their subscription.</CardDescription>
                <CardAction class="demo-card-action">
                    <InputGroup class="demo-search">
                        <InputGroupInput placeholder="Filter customers..." bind:value={customerQuery} />
                        <InputGroupAddon>
                            <Icon name="search" />
                        </InputGroupAddon>
                    </InputGroup>
                </CardAction>
            </CardHeader>
            <CardContent>
                <div class="demo-table">
                    <Table>
                        <TableHeader class="bg-muted">
                            <TableRow>
                                <TableHead class="w-10">
                                    <Checkbox checked={allSelected} onCheckedChange={toggleAll} aria-label="Select all" />
                                </TableHead>
                                <TableHead>Customer</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Plan</TableHead>
                                <TableHead class="text-right">Amount</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {#each visibleCustomers as customer (customer.id)}
                                <TableRow data-state={selected.has(customer.id) ? 'selected' : undefined}>
                                    <TableCell>
                                        <Checkbox
                                            checked={selected.has(customer.id)}
                                            onCheckedChange={(checked) => toggleRow(customer.id, checked)}
                                            aria-label="Select {customer.name}"
                                        />
                                    </TableCell>
                                    <TableCell>
                                        <div class="demo-customer">
                                            <Avatar class="size-8">
                                                <AvatarImage src={customer.avatar} alt={customer.name} />
                                                <AvatarFallback>{initials(customer.name)}</AvatarFallback>
                                            </Avatar>
                                            <div class="demo-customer-text">
                                                <span class="font-medium">{customer.name}</span>
                                                <span class="text-muted-foreground">{customer.email}</span>
                                            </div>
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <Badge variant={statusVariant[customer.status]}>
                                            <Icon name={statusIcon[customer.status]} />
                                            {customer.status}
                                        </Badge>
                                    </TableCell>
                                    <TableCell>{customer.plan}</TableCell>
                                    <TableCell class="text-right tabular-nums">{money.format(customer.amount)}</TableCell>
                                </TableRow>
                            {:else}
                                <TableRow>
                                    <TableCell colspan={5} class="h-24 text-center text-muted-foreground">No customers match.</TableCell>
                                </TableRow>
                            {/each}
                        </TableBody>
                    </Table>
                </div>
            </CardContent>
            <CardFooter class="demo-table-footer">
                <span class="text-muted-foreground">{selected.size} of {customers.length} row(s) selected.</span>
                <div class="demo-table-pager">
                    <div class="flex items-center gap-2">
                        <Label for="rows-per-page" class="whitespace-nowrap">Rows per page</Label>
                        <NativeSelect id="rows-per-page" size="sm" value="10">
                            <NativeSelectOption value="10">10</NativeSelectOption>
                            <NativeSelectOption value="20">20</NativeSelectOption>
                            <NativeSelectOption value="50">50</NativeSelectOption>
                        </NativeSelect>
                    </div>
                    <Pagination class="mx-0 w-auto">
                        <PaginationContent>
                            <PaginationItem>
                                <PaginationPrevious href="#customers" />
                            </PaginationItem>
                            <PaginationItem>
                                <PaginationLink href="#customers" isActive>1</PaginationLink>
                            </PaginationItem>
                            <PaginationItem>
                                <PaginationLink href="#customers">2</PaginationLink>
                            </PaginationItem>
                            <PaginationItem>
                                <PaginationNext href="#customers" />
                            </PaginationItem>
                        </PaginationContent>
                    </Pagination>
                </div>
            </CardFooter>
        </Card>
    </section>

    <section id="settings" class="demo-settings">
        <Card>
            <CardHeader>
                <CardTitle>Profile</CardTitle>
                <CardDescription>How other people see you on the site.</CardDescription>
            </CardHeader>
            <CardContent>
                <FieldGroup>
                    <Field>
                        <FieldLabel for="profile-name">Name</FieldLabel>
                        <Input id="profile-name" value="shadcn" />
                    </Field>
                    <Field>
                        <FieldLabel for="profile-email">Email</FieldLabel>
                        <Input id="profile-email" type="email" value="m@example.com" />
                        <FieldDescription>We never share your email with anyone.</FieldDescription>
                    </Field>
                    <Field>
                        <FieldLabel for="profile-bio">Bio</FieldLabel>
                        <Textarea id="profile-bio" placeholder="Tell us a little about yourself" />
                    </Field>
                </FieldGroup>
            </CardContent>
            <CardFooter class="justify-end gap-2">
                <Button variant="outline">Cancel</Button>
                <Button>Save changes</Button>
            </CardFooter>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Preferences</CardTitle>
                <CardDescription>Notifications, density and volume.</CardDescription>
            </CardHeader>
            <CardContent>
                <FieldGroup>
                    <Field orientation="horizontal">
                        <FieldContent>
                            <FieldLabel for="pref-email">Email notifications</FieldLabel>
                            <FieldDescription>Receive a digest of account activity.</FieldDescription>
                        </FieldContent>
                        <Switch id="pref-email" defaultChecked />
                    </Field>
                    <Field orientation="horizontal">
                        <Checkbox id="pref-marketing" />
                        <FieldLabel for="pref-marketing" class="font-normal">Send me product updates</FieldLabel>
                    </Field>
                    <FieldSeparator />
                    <Field>
                        <FieldLabel>Density</FieldLabel>
                        <RadioGroup defaultValue="comfortable" class="demo-density">
                            <Field orientation="horizontal">
                                <RadioGroupItem value="compact" id="density-compact" />
                                <FieldLabel for="density-compact" class="font-normal">Compact</FieldLabel>
                            </Field>
                            <Field orientation="horizontal">
                                <RadioGroupItem value="comfortable" id="density-comfortable" />
                                <FieldLabel for="density-comfortable" class="font-normal">Comfortable</FieldLabel>
                            </Field>
                        </RadioGroup>
                    </Field>
                    <Field>
                        <FieldLabel>Volume</FieldLabel>
                        <Slider defaultValue={[60]} max={100} step={1} aria-label="Volume" />
                    </Field>
                    <Alert>
                        <Icon name="info" />
                        <AlertTitle>Heads up!</AlertTitle>
                        <AlertDescription>Changes apply to every device you are signed in on.</AlertDescription>
                    </Alert>
                </FieldGroup>
            </CardContent>
        </Card>
    </section>

    <section id="components" class="demo-gallery">
        <div class="demo-heading">
            <div>
                <h2 class="demo-title">Components</h2>
                <p class="demo-subtitle">
                    {demoGroups.reduce((sum, group) => sum + group.examples.length, 0)} examples across {demoGroups.length} components. Click an example id to open it alone.
                </p>
            </div>
            <InputGroup class="demo-search">
                <InputGroupInput placeholder="Search components..." bind:value={galleryQuery} bind:ref={gallerySearch} />
                <InputGroupAddon>
                    <Icon name="search" />
                </InputGroupAddon>
                <InputGroupAddon align="inline-end">
                    <Kbd>/</Kbd>
                </InputGroupAddon>
            </InputGroup>
        </div>

        {#each visibleGroups as group (group.name)}
            <Card id="component-{group.name}" class="demo-gallery-group">
                <CardHeader>
                    <CardTitle class="capitalize">{group.name.replaceAll('-', ' ')}</CardTitle>
                    <CardDescription>{group.examples.length} example{group.examples.length === 1 ? '' : 's'}</CardDescription>
                    <CardAction>
                        <Button variant="ghost" size="sm" href="/components#{group.name}">
                            Open
                            <Icon name="arrow-up-right" />
                        </Button>
                    </CardAction>
                </CardHeader>
                <CardContent class="demo-gallery-grid">
                    {#each group.examples as example (example.id)}
                        <div class="demo-example">
                            <a href="/components?example={example.id}" class="demo-example-id">{example.id}</a>
                            <div class="demo-example-canvas">
                                <example.component />
                            </div>
                        </div>
                    {/each}
                </CardContent>
            </Card>
        {:else}
            <Empty class="border">
                <EmptyHeader>
                    <EmptyMedia variant="icon">
                        <Icon name="search" />
                    </EmptyMedia>
                    <EmptyTitle>No components found</EmptyTitle>
                    <EmptyDescription>Nothing matches "{galleryQuery}". Try another name.</EmptyDescription>
                </EmptyHeader>
            </Empty>
        {/each}
    </section>
</div>
