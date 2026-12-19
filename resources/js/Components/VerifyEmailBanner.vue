<template>
    <!-- Shown on every page until the user opens the link in their email. -->
    <div
        v-if="user && !user.email_verified_at"
        class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-md border border-accent-300 bg-accent-50 p-4 text-sm text-accent-900 dark:border-accent-700 dark:bg-accent-900/30 dark:text-accent-100"
    >
        <p class="min-w-0 break-words">
            <strong>Confirm your email</strong> to publish listings and contact owners.
            Open the link we sent to {{ user.email }}.
        </p>
        <Link :href="route('verification.send')" method="post" as="button" preserve-scroll class="font-medium underline underline-offset-4">
            Send the link again
        </Link>
    </div>
</template>

<script setup>
    import { Link, usePage } from '@inertiajs/vue3'
    import { computed } from 'vue'

    const user = computed(() => usePage().props.auth.user)
</script>
