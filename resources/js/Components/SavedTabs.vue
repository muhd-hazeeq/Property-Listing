<template>
    <!-- The two halves of "Saved": listings and searches. -->
    <nav class="mb-4 flex gap-4 border-b border-gray-200 dark:border-gray-700 text-sm" aria-label="Saved">
        <Link
            v-for="tab in tabs"
            :key="tab.key"
            :href="route(tab.route)"
            class="pb-2 -mb-px border-b-2"
            :class="current === tab.key ? 'border-accent-400 text-brand-600 dark:text-brand-300' : 'border-transparent text-gray-500'"
            :aria-current="current === tab.key ? 'page' : undefined"
        >
            {{ tab.label }}
        </Link>
    </nav>
</template>

<script setup>
    import { Link } from '@inertiajs/vue3'

    defineProps({
        // 'listings' or 'searches'
        current: String,
    })

    const tabs = [
        { key: 'listings', label: 'Listings', route: 'favourites.index' },
        { key: 'searches', label: 'Searches', route: 'searches.index' },
    ]
</script>
