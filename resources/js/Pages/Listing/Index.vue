<template>
    <Head :title="heading" />
    <h1 class="mb-1 text-2xl font-bold">{{ heading }}</h1>
    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Homes across Malaysia, from KL condos to Penang terraces.</p>

    <ListingFilters :filters="filters" />

    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
        {{ listings.total }} {{ listings.total === 1 ? 'listing' : 'listings' }} found
    </p>

    <div v-if="listings.data.length" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <Box v-for="listing in listings.data" :key="listing.id" class="flex flex-col">
            <Link :href="route('listing.show', listing.id)" class="flex-1">
                <img
                    v-if="listing.images.length"
                    :src="listing.images[0].src"
                    alt=""
                    class="mb-2 w-full aspect-[4/3] object-cover rounded-md"
                />
                <div
                    v-else
                    class="mb-2 w-full aspect-[4/3] rounded-md bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-gray-400"
                >
                    No image
                </div>
                <ListingBadges :listing="listing" class="mb-1" />
                <Price :price="listing.price" :per-month="listing.listing_type === 'rent'" class="text-2xl font-bold" />
                <h2 class="font-medium leading-snug line-clamp-2">{{ listing.title }}</h2>
                <ListingUtil :listing="listing" class="mt-1 text-sm" />
                <ListingAddress :listing="listing" short class="text-sm text-gray-500" />
            </Link>
            <div v-if="listing.can.update || listing.can.delete" class="mt-2 flex gap-4 text-sm">
                <Link v-if="listing.can.update" :href="route('listing.edit', listing.id)">
                    Edit
                </Link>
                <Link v-if="listing.can.update" :href="route('listing.image.create', listing.id)">
                    Images ({{ listing.images.length }})
                </Link>
                <Link v-if="listing.can.delete" :href="route('listing.destroy', listing.id)" method="delete" as="button" preserve-scroll>
                    Delete
                </Link>
            </div>
        </Box>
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
    import { Head, Link } from '@inertiajs/vue3'
    import { computed } from 'vue'
    import ListingAddress from '@/Components/ListingAddress.vue'
    import ListingBadges from '@/Components/ListingBadges.vue'
    import ListingFilters from '@/Components/ListingFilters.vue'
    import Box from '@/Components/UI/Box.vue'
    import Pagination from '@/Components/UI/Pagination.vue'
    import ListingUtil from '@/Components/ListingUtil.vue'
    import Price from '@/Components/Price.vue'

    const props = defineProps({
        // A Laravel paginator: { data: [...], links: [...], total, ... }
        listings: Object,
        filters: Object,
    })

    const heading = computed(() => ({
        sale: 'Property for sale in Malaysia',
        rent: 'Property for rent in Malaysia',
    })[props.filters.type] ?? 'Property for sale and rent in Malaysia')
</script>
