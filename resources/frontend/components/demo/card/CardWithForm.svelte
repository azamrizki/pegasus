<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/frontend/components/ui/select';
</script>

<Card class="w-[350px]">
    <CardHeader>
        <CardTitle>Create project</CardTitle>
        <CardDescription>Deploy your new project in one-click.</CardDescription>
    </CardHeader>
    <CardContent>
        <form>
            <div class="grid w-full items-center gap-6">
                <div class="flex flex-col gap-3">
                    <Label for="name">Name</Label>
                    <Input id="name" placeholder="Name of your project" />
                </div>
                <div class="flex flex-col gap-3">
                    <Label for="framework">Framework</Label>
                    <Select>
                        <SelectTrigger id="framework" class="w-full">
                            <SelectValue placeholder="Select" />
                        </SelectTrigger>
                        <SelectContent position="popper">
                            <SelectItem value="next">Next.js</SelectItem>
                            <SelectItem value="sveltekit">SvelteKit</SelectItem>
                            <SelectItem value="astro">Astro</SelectItem>
                            <SelectItem value="nuxt">Nuxt.js</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>
        </form>
    </CardContent>
    <CardFooter class="flex justify-between">
        <Button variant="outline">Cancel</Button>
        <Button>Deploy</Button>
    </CardFooter>
</Card>
