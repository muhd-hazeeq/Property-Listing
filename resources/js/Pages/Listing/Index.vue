<template>
    <Head :title="heading" />
    <h1 class="mb-1 text-2xl font-bold">{{ heading }}</h1>
    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">{{ intro }}</p>

    <ListingFilters :filters="filters" :listing-type="listingType" :view="view" :total="listings.total" />

    <!-- Grid / Map switch; keeps the current filters. -->
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <SaveSearchButton v-if="canSaveSearch" :filters="filters" :listing-type="listingType" :saved="searchIsSaved" />
        <div class="ml-auto flex gap-1 text-sm" role="group" aria-label="View">
            <Link
                v-for="option in ['grid', 'map']"
                :key="option"
                :href="route(listingType === 'rent' ? 'listing.rent' : 'listing.sale', { ...filters, view: option === 'map' ? 'map' : undefined })"
                preserve-scroll
                class="rounded-md border px-3 py-1"
                :class="view === option
                    ? 'border-brand-600 bg-brand-600 text-white dark:border-accent-400 dark:bg-accent-400 dark:text-brand-950'
                    : 'border-gray-300 dark:border-gray-600'"
                :aria-current="view === option ? 'true' : undefined"
            >
                {{ option === 'map' ? 'Map' : 'Grid' }}
            </Link>
        </div>
    </div>

    <template v-if="view === 'map'">
        <ListingMap :listings="mapListings" class="h-[32rem] border border-gray-200 dark:border-gray-700" />
        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
            {{ mapListings.length }} of {{ listings.total }} matching listings have a map pin. Click a pin for details.
        </p>
    </template>

    <div v-else-if="listings.data.length" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <ListingCard v-for="listing in listings.data" :key="listing.id" :listing="listing" />
    </div>
    <Box v-else-if="view === 'grid'" class="text-center text-gray-500">
        No listings match
        <template v-if="filters.q">"{{ filters.q }}"</template>
        <template v-else>these filters</template>.
        Try fewer words or clear some filters.
    </Box>

    <Pagination v-if="view === 'grid'" :links="listings.links" class="mt-6" />
</template>

<script setup>
    import { Head, Link } from '@inertiajs/vue3'
    import { computed } from 'vue'
    import ListingCard from '@/Components/ListingCard.vue'
    import ListingFilters from '@/Components/ListingFilters.vue'
    import ListingMap from '@/Components/ListingMap.vue'
    import SaveSearchButton from '@/Components/SaveSearchButton.vue'
    import Box from '@/Components/UI/Box.vue'
    import Pagination from '@/Components/UI/Pagination.vue'

    const props = defineProps({
        // A Laravel paginator: { data: [...], links: [...], total, ... }
        listings: Object,
        filters: Object,
        // 'sale' (/buy) or 'rent' (/rent)
        listingType: String,
        // 'grid' or 'map'
        view: String,
        // Is a filter set, and has this user saved these filters already?
        canSaveSearch: Boolean,
        searchIsSaved: Boolean,
        // In map view: every matching listing with a pin.
        mapListings: Array,
    })

    const heading = computed(() => props.listingType === 'rent'
        ? 'Property for rent in Malaysia'
        : 'Property for sale in Malaysia')

    const intro = computed(() => props.listingType === 'rent'
        ? 'From city condos to family homes, with rent shown per month.'
        : 'Homes across Malaysia, from KL condos to Penang terraces.')
</script>
