<script setup>
import { Form, Head, Link } from '@inertiajs/vue3';

defineProps({
    device: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <div class="min-h-dvh bg-[#FDFDFC] px-4 py-8 text-[#1b1b18] dark:bg-[#0a0a0a] dark:text-[#EDEDEC]">
        <Head title="Edit device name" />
        <main class="mx-auto w-full max-w-md">
            <Link href="/dashboard" class="inline-flex min-h-11 items-center text-sm underline underline-offset-4">
                Back to dashboard
            </Link>

            <section class="mt-4 rounded-lg bg-white p-5 shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] sm:p-6 dark:bg-[#161615]">
                <h1 class="text-xl font-medium">Edit device name</h1>
                <p class="mt-1 break-all text-sm text-[#706f6c] dark:text-[#A1A09A]">{{ device.id }}</p>

                <Form
                    action="/device"
                    method="patch"
                    class="mt-6 flex flex-col gap-4"
                    #default="{ errors, processing }"
                >
                    <div>
                        <label for="device_name" class="mb-1 block text-sm">Device name</label>
                        <input
                            id="device_name"
                            type="text"
                            name="name"
                            :value="device.name"
                            maxlength="100"
                            required
                            class="w-full rounded-sm border border-[#e3e3e0] bg-white px-3 py-2.5 text-base outline-none focus:border-[#1b1b18] dark:border-[#3E3E3A] dark:bg-[#0a0a0a] dark:focus:border-[#eeeeec]"
                        >
                        <p v-if="errors.name" class="mt-1 text-sm text-[#f53003] dark:text-[#FF4433]">{{ errors.name }}</p>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row">
                        <button
                            type="submit"
                            :disabled="processing"
                            class="min-h-11 flex-1 rounded-sm bg-[#1b1b18] px-5 py-2.5 text-base text-white hover:bg-black disabled:cursor-not-allowed disabled:opacity-70 dark:bg-[#eeeeec] dark:text-[#1C1C1A] dark:hover:bg-white"
                        >
                            {{ processing ? 'Saving...' : 'Save name' }}
                        </button>
                        <Link
                            href="/dashboard"
                            class="inline-flex min-h-11 items-center justify-center rounded-sm border border-[#19140035] px-5 py-2.5 text-base dark:border-[#3E3E3A]"
                        >
                            Cancel
                        </Link>
                    </div>
                </Form>
            </section>
        </main>
    </div>
</template>
