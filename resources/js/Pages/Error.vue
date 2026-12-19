<template>
    <Head :title="title" />

    <GuestLayout>
        <div class="py-4 text-center">
            <div class="text-5xl font-bold text-brand-600 dark:text-brand-300">{{ status }}</div>
            <h1 class="mt-2 text-xl font-semibold text-gray-800 dark:text-gray-200">{{ title }}</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">{{ description }}</p>
            <a href="/buy" class="btn-primary mt-6 inline-block">Back to listings</a>
        </div>
    </GuestLayout>
</template>

<script setup>
    import { Head } from '@inertiajs/vue3'
    import { computed } from 'vue'
    import GuestLayout from '@/Layouts/GuestLayout.vue'

    // Rendered by the exception handler in bootstrap/app.php. It uses its own
    // simple layout because errors can happen before the usual shared props
    // (logged-in user, flash messages) have been prepared.
    const props = defineProps({
        status: Number,
    })

    const messages = {
        403: ['Not allowed', "You don't have permission to do that."],
        404: ['Page not found', "This page doesn't exist, or the listing was removed."],
        429: ['Too many requests', 'Please wait a minute and try again.'],
        500: ['Something went wrong', 'An error occurred on our side. Please try again later.'],
        503: ['Down for maintenance', "We'll be back shortly."],
    }

    const title = computed(() => messages[props.status]?.[0] ?? 'Error')
    const description = computed(() => messages[props.status]?.[1] ?? '')
</script>
