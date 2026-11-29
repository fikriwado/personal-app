<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { store as login } from '@/actions/App/Http/Controllers/Auth/LoginController';
import AuthHeader from '@/components/AuthHeader.vue';
import AuthSplitLayout from '@/components/AuthSplitLayout.vue';
import GoogleButton from '@/components/GoogleButton.vue';
import { Button } from '@/components/ui/button';
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel, FieldSeparator } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const form = useForm({
    email: '',
    password: '',
});

function submit(): void {
    form.post(login.url(), {
        onFinish: () => form.reset('password'),
    });
}

function handleComingSoon(): void {
    alert('Coming soon');
}
</script>

<template>
    <AuthSplitLayout>
        <form @submit.prevent="submit">
            <FieldGroup>
                <AuthHeader title="Welcome back" description="Login to your Acme Inc account" />
                <Field>
                    <FieldLabel for="email">Email</FieldLabel>
                    <Input id="email" v-model="form.email" type="email" placeholder="m@example.com" autocomplete="email" :aria-invalid="!!form.errors.email" />
                    <FieldError :errors="[form.errors.email]" />
                </Field>
                <Field>
                    <div class="flex items-center">
                        <FieldLabel for="password">Password</FieldLabel>
                        <a class="ml-auto text-sm underline-offset-2 hover:underline" href="/forgot-password" @click.prevent="handleComingSoon">Forgot your password?</a>
                    </div>
                    <Input id="password" v-model="form.password" type="password" autocomplete="current-password" :aria-invalid="!!form.errors.password" />
                    <FieldError :errors="[form.errors.password]" />
                </Field>
                <Field>
                    <Button type="submit" :disabled="form.processing">Login</Button>
                </Field>
                <FieldSeparator class="*:data-[slot=field-separator-content]:bg-card">Or continue with</FieldSeparator>
                <Field>
                    <GoogleButton @click="handleComingSoon" />
                </Field>
                <FieldDescription class="text-center"> Don't have an account? <a href="/register">Sign up</a> </FieldDescription>
            </FieldGroup>
        </form>
        <template #footer>
            <FieldDescription class="px-6 text-center"> By clicking continue, you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>. </FieldDescription>
        </template>
    </AuthSplitLayout>
</template>
