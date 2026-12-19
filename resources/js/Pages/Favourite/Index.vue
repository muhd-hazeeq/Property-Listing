<template>
    <Head title="Saved listings" />
    <h1 class="mb-1 text-2xl font-bold">Saved listings</h1>
    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
        Listings you saved with the heart, most recent first.
    </p>

    <SavedTabs current="listings" />

    <div v-if="listings.data.length" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <ListingCard v-for="listing in listings.data" :key="listing.id" :listing="listing" />
    </div>
    <Box v-else class="text-center text-gray-500">
        Nothing saved yet. Tap the heart on any listing to keep it here.
        <div class="mt-3 flex justify-center gap-4">
            <Link :href="route('listing.sale')" class="text-brand-600 dark:text-brand-300">Browse property for sale</Link>
            <Link :href="route('listing.rent')" class="text-brand-600 dark:text-brand-300">Browse property for rent</Link>
        </div>
    </Box>

    <Pagination :links="listings.links" class="mt-6" />
</template>

<script setup>
    import { Head, Link } from '@inertiajs/vue3'
    import ListingCard from '@/Components/ListingCard.vue'
    import SavedTabs from '@/Components/SavedTabs.vue'
    import Box from '@/Components/UI/Box.vue'
    import Pagination from '@/Components/UI/Pagination.vue'

    defineProps({
        listings: Object,
    })
</script>
