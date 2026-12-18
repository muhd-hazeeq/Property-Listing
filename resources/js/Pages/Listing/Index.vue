<template>
    <Head :title="heading" />
    <h1 class="mb-1 text-2xl font-bold">{{ heading }}</h1>
    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">{{ intro }}</p>

    <ListingFilters :filters="filters" :listing-type="listingType" :total="listings.total" />

    <div v-if="listings.data.length" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <ListingCard v-for="listing in listings.data" :key="listing.id" :listing="listing" />
    </div>
    <Box v-else class="text-center text-gray-500">
        No listings match
        <template v-if="filters.q">"{{ filters.q }}"</template>
        <template v-else>these filters</template>.
        Try fewer words or clear some filters.
    </Box>

    <Pagination :links="listings.links" class="mt-6" />
</template>

<script setup>
    import { Head } from '@inertiajs/vue3'
    import { computed } from 'vue'
    import ListingCard from '@/Components/ListingCard.vue'
    import ListingFilters from '@/Components/ListingFilters.vue'
    import Box from '@/Components/UI/Box.vue'
    import Pagination from '@/Components/UI/Pagination.vue'

    const props = defineProps({
        // A Laravel paginator: { data: [...], links: [...], total, ... }
        listings: Object,
        filters: Object,
        // 'sale' (/buy) or 'rent' (/rent)
        listingType: String,
    })

    const heading = computed(() => props.listingType === 'rent'
        ? 'Property for rent in Malaysia'
        : 'Property for sale in Malaysia')

    const intro = computed(() => props.listingType === 'rent'
        ? 'From city condos to family homes, with rent shown per month.'
        : 'Homes across Malaysia, from KL condos to Penang terraces.')
</script>
