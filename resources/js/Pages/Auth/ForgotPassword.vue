<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({ status: String });

const form = useForm({ email: '' });

const submit = () => { form.post(route('password.email')); };
</script>

<template>
    <GuestLayout>
        <Head title="Forgot Password" />
        <div class="mb-4 text-sm leading-relaxed text-gray-500">Forgot your password? No problem. Just let us know your email address and we'll email you a password reset link.</div>
        <div v-if="status" class="mb-4 rounded-lg bg-green-50 p-3 text-sm font-medium text-green-700">{{ status }}</div>

        <form @submit.prevent="submit" class="space-y-5">
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.email" required autofocus autocomplete="username" />
                <InputError :message="form.errors.email" />
            </div>
            <div class="flex items-center justify-between">
                <Link :href="route('login')" class="text-sm font-medium text-accent hover:text-accent-light">Back to login</Link>
                <PrimaryButton :class="{ 'opacity-50': form.processing }" :disabled="form.processing">Send Reset Link</PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
