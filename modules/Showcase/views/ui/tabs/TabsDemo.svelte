<script lang="ts">
    /**
     * define import
     */
    import { ButtonElement, FieldScope, PasswordElement, TextElement } from '@/frontend/components/form';
    import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/frontend/components/ui/tabs';

    /**
     * define variable
     */
    const account = $state({ name: 'Pedro Duarte', username: 'peduarte' });
    const password = $state({ current: '', new: '' });
</script>

<div class="flex w-full max-w-sm flex-col gap-6">
    <Tabs defaultValue="account">
        <TabsList>
            <TabsTrigger value="account">Account</TabsTrigger>
            <TabsTrigger value="password">Password</TabsTrigger>
        </TabsList>
        <TabsContent value="account">
            <Card>
                <CardHeader>
                    <CardTitle>Account</CardTitle>
                    <CardDescription>Make changes to your account here. Click save when you're done.</CardDescription>
                </CardHeader>
                <CardContent>
                    <FieldScope value={account} layout="stack">
                        <TextElement name="name" label="Name" />
                        <TextElement name="username" label="Username" prefix="@" />
                    </FieldScope>
                </CardContent>
                <CardFooter>
                    <ButtonElement label="Save changes" />
                </CardFooter>
            </Card>
        </TabsContent>
        <TabsContent value="password">
            <Card>
                <CardHeader>
                    <CardTitle>Password</CardTitle>
                    <CardDescription>Change your password here. After saving, you'll be logged out.</CardDescription>
                </CardHeader>
                <CardContent>
                    <FieldScope value={password} layout="stack">
                        <PasswordElement name="current" label="Current password" autocomplete="current-password" />
                        <PasswordElement name="new" label="New password" autocomplete="new-password" />
                    </FieldScope>
                </CardContent>
                <CardFooter>
                    <ButtonElement label="Save password" />
                </CardFooter>
            </Card>
        </TabsContent>
    </Tabs>
</div>
