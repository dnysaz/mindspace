<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({ status: String });

const form = useForm({});

const submit = () => { form.post(route('verification.send')); };
</script>

<template>
    <GuestLayout>
        <Head title="Email Verification" />
        <div class="mb-4 text-sm leading-relaxed text-gray-500">Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn't receive the email, we'll gladly send you another.</div>
        <div v-if="status === 'verification-link-sent'" class="mb-4 rounded-lg bg-green-50 p-3 text-sm font-medium text-green-700">A new verification link has been sent to the email address you provided during registration.</div>

        <div class="mt-4 flex items-center justify-between">
            <form @submit.prevent="submit">
                <PrimaryButton :class="{ 'opacity-50': form.processing }" :disabled="form.processing">Resend Verification Email</PrimaryButton>
            </form>
            <Link :href="route('logout')" method="post" as="button" class="text-sm font-medium text-accent hover:text-accent-light">Log out</Link>
        </div>
    </GuestLayout>
</template>
