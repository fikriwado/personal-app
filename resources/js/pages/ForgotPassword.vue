<script setup lang="ts">
import AuthHeader from '@/components/AuthHeader.vue';
import AuthSplitLayout from '@/components/AuthSplitLayout.vue';
import { Button } from '@/components/ui/button';
import { Field, FieldDescription, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
</script>

<template>
    <AuthSplitLayout>
        <FieldGroup>
            <AuthHeader title="Forgot password?" description="Enter your email to receive a reset link" />
            <Field>
                <FieldLabel for="email">Email</FieldLabel>
                <Input id="email" type="email" placeholder="m@example.com" autocomplete="email" />
            </Field>
            <Field>
                <Button type="button">Send reset link</Button>
            </Field>
            <FieldDescription class="text-center"> Remember your password? <a href="/">Back to login</a> </FieldDescription>
        </FieldGroup>
    </AuthSplitLayout>
</template>
