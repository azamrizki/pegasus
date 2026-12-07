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
        <CardHeader class="text-center">
            <CardTitle class="text-xl">Create your account</CardTitle>
            <CardDescription>Enter your email below to create your account</CardDescription>
        </CardHeader>
        <CardContent>
            <form>
                <FieldGroup>
                    <Field>
                        <FieldLabel for="name">Full Name</FieldLabel>
                        <Input id="name" type="text" placeholder="John Doe" required />
                    </Field>
                    <Field>
                        <FieldLabel for="email">Email</FieldLabel>
                        <Input id="email" type="email" placeholder="m@example.com" required />
                    </Field>
                    <Field>
                        <Field class="grid grid-cols-2 gap-4">
                            <Field>
                                <FieldLabel for="password">Password</FieldLabel>
                                <Input id="password" type="password" required />
                            </Field>
                            <Field>
                                <FieldLabel for="confirm-password">Confirm Password</FieldLabel>
                                <Input id="confirm-password" type="password" required />
                            </Field>
                        </Field>
                        <FieldDescription>Must be at least 8 characters long.</FieldDescription>
                    </Field>
                    <Field>
                        <Button type="submit">Create Account</Button>
                        <FieldDescription class="text-center">
                            Already have an account? <!-- svelte-ignore a11y_invalid_attribute --><a href="#">Sign in</a>
                        </FieldDescription>
                    </Field>
                </FieldGroup>
            </form>
        </CardContent>
    </Card>
    <FieldDescription class="px-6 text-center">
        By clicking continue, you agree to our <!-- svelte-ignore a11y_invalid_attribute --><a href="#">Terms of Service</a> and
        <!-- svelte-ignore a11y_invalid_attribute --><a href="#">Privacy Policy</a>.
    </FieldDescription>
</div>
