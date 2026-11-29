<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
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
            <AuthHeader title="Welcome back" description="Login to your Acme Inc account" />
            <Field>
                <FieldLabel for="email">Email</FieldLabel>
                <Input id="email" type="email" placeholder="m@example.com" autocomplete="email" />
            </Field>
            <Field>
                <div class="flex items-center">
                    <FieldLabel for="password">Password</FieldLabel>
                    <a class="ml-auto text-sm underline-offset-2 hover:underline" href="/forgot-password">Forgot your password?</a>
                </div>
                <Input id="password" type="password" autocomplete="current-password" />
            </Field>
            <Field>
                <Button as-child>
                    <Link href="/app/dashboard">Login</Link>
                </Button>
            </Field>
            <FieldSeparator class="*:data-[slot=field-separator-content]:bg-card">Or continue with</FieldSeparator>
            <Field>
                <GoogleButton />
            </Field>
            <FieldDescription class="text-center"> Don't have an account? <a href="/register">Sign up</a> </FieldDescription>
        </FieldGroup>
        <template #footer>
            <FieldDescription class="px-6 text-center"> By clicking continue, you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>. </FieldDescription>
        </template>
    </AuthSplitLayout>
</template>
