<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Field, FieldDescription, FieldGroup, FieldLabel } from '@/frontend/components/ui/field';
    import { Input } from '@/frontend/components/ui/input';

    /**
     * define types
     */
    type Props = HTMLAttributes<HTMLDivElement>;

    /**
     * define props
     */
    let { class: className, ...rest }: Props = $props();
</script>

<div class={['flex flex-col gap-6', className]} {...rest}>
    <Card>
        <CardHeader>
            <CardTitle>Login to your account</CardTitle>
            <CardDescription>Enter your email below to login to your account</CardDescription>
        </CardHeader>
        <CardContent>
            <form>
                <FieldGroup>
                    <Field>
                        <FieldLabel for="email">Email</FieldLabel>
                        <Input id="email" type="email" placeholder="m@example.com" required />
                    </Field>
                    <Field>
                        <div class="flex items-center">
                            <FieldLabel for="password">Password</FieldLabel>
                            <!-- svelte-ignore a11y_invalid_attribute -->
                            <a href="#" class="ml-auto inline-block text-sm underline-offset-4 hover:underline">Forgot your password?</a>
                        </div>
                        <Input id="password" type="password" required />
                    </Field>
                    <Field>
                        <Button type="submit">Login</Button>
                        <Button variant="outline" type="button">Login with Google</Button>
                        <FieldDescription class="text-center">
                            Don&apos;t have an account? <!-- svelte-ignore a11y_invalid_attribute --><a href="#">Sign up</a>
                        </FieldDescription>
                    </Field>
                </FieldGroup>
            </form>
        </CardContent>
    </Card>
</div>
