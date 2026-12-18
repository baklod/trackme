<script setup>
import { Form, Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="min-h-dvh bg-[#FDFDFC] px-4 py-8 text-[#1b1b18] dark:bg-[#0a0a0a] dark:text-[#EDEDEC]">
        <Head title="Register" />
        <main class="mx-auto flex min-h-[calc(100dvh-4rem)] w-full max-w-sm flex-col items-center justify-center gap-5">
            <img
                src="/images/TrackMe%20Location%20Orbit%20Logo.png"
                alt="TrackMe"
                class="h-48 w-48 object-contain sm:h-56 sm:w-56"
            >
            <section class="w-full">
                <p class="text-center text-sm text-[#706f6c] dark:text-[#A1A09A]">Create an account with a username and device ID.</p>

                <Form
                    action="/register"
                    method="post"
                    #default="{ errors, processing }"
                    class="mt-6 flex flex-col gap-4"
                >
                    <div>
                        <label for="username" class="mb-1 block text-sm">Username</label>
                        <input
                            id="username"
                            type="text"
                            name="username"
                            autocomplete="username"
                            required
                            class="w-full rounded-sm border border-[#e3e3e0] bg-white px-3 py-2.5 text-base outline-none focus:border-[#1b1b18] dark:border-[#3E3E3A] dark:bg-[#0a0a0a] dark:focus:border-[#eeeeec]"
                        >
                        <p v-if="errors.username" class="mt-1 text-sm text-[#f53003] dark:text-[#FF4433]">{{ errors.username }}</p>
                    </div>

                    <div>
                        <label for="device_id" class="mb-1 block text-sm">Device ID</label>
                        <input
                            id="device_id"
                            type="text"
                            name="device_id"
                            autocomplete="off"
                            required
                            class="w-full rounded-sm border border-[#e3e3e0] bg-white px-3 py-2.5 text-base outline-none focus:border-[#1b1b18] dark:border-[#3E3E3A] dark:bg-[#0a0a0a] dark:focus:border-[#eeeeec]"
                        >
                        <p v-if="errors.device_id" class="mt-1 text-sm text-[#f53003] dark:text-[#FF4433]">{{ errors.device_id }}</p>
                    </div>

                    <button
                        type="submit"
                        :disabled="processing"
                        class="min-h-11 w-full rounded-sm bg-[#1b1b18] px-5 py-2.5 text-base text-white hover:bg-black disabled:cursor-not-allowed disabled:opacity-70 dark:bg-[#eeeeec] dark:text-[#1C1C1A] dark:hover:bg-white"
                    >
                        {{ processing ? 'Creating account...' : 'Register' }}
                    </button>
                </Form>

                <p class="mt-6 text-center text-sm">
                    Already registered?
                    <Link href="/" class="font-medium underline underline-offset-4">Sign in</Link>
                </p>
            </section>
        </main>
    </div>
</template>
