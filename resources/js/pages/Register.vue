<script setup lang="ts">
import AuthHeader from '@/components/AuthHeader.vue';
import AuthSplitLayout from '@/components/AuthSplitLayout.vue';
import GoogleButton from '@/components/GoogleButton.vue';
import { Button } from '@/components/ui/button';
import { Field, FieldDescription, FieldGroup, FieldLabel, FieldSeparator } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
</script>

<template>
    <AuthSplitLayout>
        <FieldGroup>
            <AuthHeader title="Create an account" description="Enter your details below to create your account" />
            <Field>
                <FieldLabel for="name">Name</FieldLabel>
                <Input id="name" type="text" placeholder="John Doe" autocomplete="name" />
            </Field>
            <Field>
                <FieldLabel for="email">Email</FieldLabel>
                <Input id="email" type="email" placeholder="m@example.com" autocomplete="email" />
            </Field>
            <Field>
                <FieldLabel for="password">Password</FieldLabel>
                <Input id="password" type="password" autocomplete="new-password" />
            </Field>
            <Field>
                <FieldLabel for="password-confirmation">Confirm password</FieldLabel>
                <Input id="password-confirmation" type="password" autocomplete="new-password" />
            </Field>
            <Field>
                <Button type="button">Create account</Button>
            </Field>
            <FieldSeparator class="*:data-[slot=field-separator-content]:bg-card">Or continue with</FieldSeparator>
            <Field>
                <GoogleButton label="Sign up with Google" />
            </Field>
            <FieldDescription class="text-center"> Already have an account? <a href="/">Login</a> </FieldDescription>
        </FieldGroup>
        <template #footer>
            <FieldDescription class="px-6 text-center"> By clicking continue, you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>. </FieldDescription>
        </template>
    </AuthSplitLayout>
</template>
