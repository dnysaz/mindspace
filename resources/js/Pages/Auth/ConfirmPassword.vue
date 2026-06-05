<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({ password: '' });

const submit = () => { form.post(route('password.confirm'), { onFinish: () => form.reset() }); };
</script>

<template>
    <GuestLayout>
        <Head title="Confirm Password" />
        <div class="mb-4 text-sm leading-relaxed text-gray-500">This is a secure area of the application. Please confirm your password before continuing.</div>
        <form @submit.prevent="submit" class="space-y-5">
            <div>
                <InputLabel for="password" value="Password" />
                <TextInput id="password" type="password" class="mt-1 block w-full" v-model="form.password" required autofocus autocomplete="current-password" />
                <InputError :message="form.errors.password" />
            </div>
            <div class="flex justify-end">
                <PrimaryButton :class="{ 'opacity-50': form.processing }" :disabled="form.processing">Confirm</PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
