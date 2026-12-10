<script lang="ts">
    /**
     * define import
     */
    import { ButtonElement, FieldScope, PasswordElement, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardAction, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';

    /**
     * define variable
     */
    const values = $state({ email: '', password: '' });
</script>

<Card class="w-full max-w-sm">
    <CardHeader>
        <CardTitle>Login to your account</CardTitle>
        <CardDescription>Enter your email below to login to your account</CardDescription>
        <CardAction>
            <Button variant="link">Sign Up</Button>
        </CardAction>
    </CardHeader>
    <CardContent>
        <FieldScope value={values} layout="stack">
            <TextElement name="email" type="email" label="Email" placeholder="m@example.com" autocomplete="email" required />
            <PasswordElement name="password" label="Password" autocomplete="current-password" required />
        </FieldScope>
    </CardContent>
    <CardFooter class="flex-col gap-2">
        <ButtonElement label="Login" full />
        <ButtonElement variant="outline" label="Login with Google" full />
    </CardFooter>
</Card>
