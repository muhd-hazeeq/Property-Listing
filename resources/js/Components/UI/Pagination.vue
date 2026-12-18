<template>
    <nav v-if="links.length > 3" class="flex flex-wrap justify-center gap-1" aria-label="Pagination">
        <template v-for="(link, index) in links" :key="index">
            <Link
                v-if="link.url"
                :href="link.url"
                class="px-3 py-1 rounded-md border border-gray-200 dark:border-gray-700"
                :class="{ 'bg-brand-600 text-white border-brand-600 dark:bg-accent-400 dark:text-brand-950 dark:border-accent-400': link.active }"
                :aria-current="link.active ? 'page' : undefined"
            >
                <!-- Laravel's labels contain HTML entities like &laquo; -->
                <span v-html="link.label" />
            </Link>
            <span
                v-else
                class="px-3 py-1 rounded-md border border-gray-200 dark:border-gray-700 text-gray-400"
                v-html="link.label"
            />
        </template>
    </nav>
</template>

<script setup>
    import { Link } from '@inertiajs/vue3'

    // The "links" array from a Laravel paginator: one entry per page number,
    // plus Previous/Next. A null url means that link is disabled.
    defineProps({
        links: Array,
    })
</script>
