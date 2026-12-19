<template>
    <Head title="Saved searches" />
    <h1 class="mb-1 text-2xl font-bold">Saved searches</h1>
    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
        We check once a day and email you when new listings match.
    </p>

    <SavedTabs current="searches" />

    <div v-if="searches.length" class="flex flex-col gap-3">
        <Box v-for="search in searches" :key="search.id">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <Link :href="search.url" class="font-medium text-brand-600 dark:text-brand-300">{{ search.description }}</Link>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        Email alerts {{ search.notify ? 'on' : 'paused' }}
                    </div>
                </div>
                <div class="flex gap-4 text-sm">
                    <Link
                        :href="route('searches.update', search.id)"
                        method="patch"
                        :data="{ notify: !search.notify }"
                        as="button"
                        preserve-scroll
                    >
                        {{ search.notify ? 'Pause alerts' : 'Turn on alerts' }}
                    </Link>
                    <Link
                        :href="route('searches.destroy', search.id)"
                        method="delete"
                        as="button"
                        preserve-scroll
                        class="text-red-600 dark:text-red-400"
                    >
                        Delete
                    </Link>
                </div>
            </div>
        </Box>
    </div>
    <Box v-else class="text-center text-gray-500">
        No saved searches yet. Set some filters, then choose "Save this search".
        <div class="mt-3 flex justify-center gap-4">
            <Link :href="route('listing.sale')" class="text-brand-600 dark:text-brand-300">Browse property for sale</Link>
            <Link :href="route('listing.rent')" class="text-brand-600 dark:text-brand-300">Browse property for rent</Link>
        </div>
    </Box>
</template>

<script setup>
    import { Head, Link } from '@inertiajs/vue3'
    import SavedTabs from '@/Components/SavedTabs.vue'
    import Box from '@/Components/UI/Box.vue'

    defineProps({
        searches: Array,
    })
</script>
