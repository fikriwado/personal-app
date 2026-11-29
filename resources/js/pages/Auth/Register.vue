<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { store as register } from '@/actions/App/Http/Controllers/Auth/RegisterController';
import AuthHeader from '@/components/AuthHeader.vue';
import AuthSplitLayout from '@/components/AuthSplitLayout.vue';
import GoogleButton from '@/components/GoogleButton.vue';
import { Button } from '@/components/ui/button';
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel, FieldSeparator } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post(register.url(), {
        onFinish: () => form.reset('password', 'password_confirmation'),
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
                <AuthHeader title="Create an account" description="Enter your details below to create your account" />
                <Field>
                    <FieldLabel for="name">Name</FieldLabel>
                    <Input id="name" v-model="form.name" type="text" placeholder="John Doe" autocomplete="name" :aria-invalid="!!form.errors.name" />
                    <FieldError :errors="[form.errors.name]" />
                </Field>
                <Field>
                    <FieldLabel for="email">Email</FieldLabel>
                    <Input id="email" v-model="form.email" type="email" placeholder="m@example.com" autocomplete="email" :aria-invalid="!!form.errors.email" />
                    <FieldError :errors="[form.errors.email]" />
                </Field>
                <Field>
                    <FieldLabel for="password">Password</FieldLabel>
                    <Input id="password" v-model="form.password" type="password" autocomplete="new-password" :aria-invalid="!!form.errors.password" />
                    <FieldError :errors="[form.errors.password]" />
                </Field>
                <Field>
                    <FieldLabel for="password-confirmation">Confirm password</FieldLabel>
                    <Input id="password-confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" />
                </Field>
                <Field>
                    <Button type="submit" :disabled="form.processing">Create account</Button>
                </Field>
                <FieldSeparator class="*:data-[slot=field-separator-content]:bg-card">Or continue with</FieldSeparator>
                <Field>
                    <GoogleButton label="Sign up with Google" @click="handleComingSoon" />
                </Field>
                <FieldDescription class="text-center"> Already have an account? <a href="/">Login</a> </FieldDescription>
            </FieldGroup>
        </form>
        <template #footer>
            <FieldDescription class="px-6 text-center"> By clicking continue, you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>. </FieldDescription>
        </template>
    </AuthSplitLayout>
</template>
