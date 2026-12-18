<template>
    <Head title="My listings" />

    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-bold">My listings</h1>
        <Link :href="route('listing.create')" class="btn-primary">+ New Listing</Link>
    </div>

    <div class="mb-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
        <Box>
            <template #header>Listings</template>
            <div class="text-2xl font-bold">{{ stats.listings }}</div>
        </Box>
        <Box>
            <template #header>Total asking price</template>
            <Price :price="stats.total_value" class="text-2xl font-bold" />
        </Box>
        <Box>
            <template #header>Without photos</template>
            <div class="text-2xl font-bold" :class="{ 'text-amber-600 dark:text-amber-400': stats.without_images }">
                {{ stats.without_images }}
            </div>
        </Box>
    </div>

    <div v-if="listings.data.length" class="flex flex-col gap-3">
        <Box v-for="listing in listings.data" :key="listing.id">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <Link :href="route('listing.show', listing.id)" class="shrink-0">
                    <img
                        v-if="listing.images.length"
                        :src="listing.images[0].src"
                        alt=""
                        class="w-full sm:w-32 aspect-[4/3] object-cover rounded-md"
                    />
                    <div
                        v-else
                        class="w-full sm:w-32 aspect-[4/3] rounded-md bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-sm text-gray-400"
                    >
                        No image
                    </div>
                </Link>

                <div class="flex-1">
                    <Link :href="route('listing.show', listing.id)">
                        <Price :price="listing.price" class="text-xl font-bold" />
                    </Link>
                    <ListingUtil :listing="listing" />
                    <ListingAddress :listing="listing" class="text-gray-500" />
                    <div class="text-xs text-gray-400">Listed {{ formatDate(listing.created_at) }}</div>
                </div>

                <div class="flex flex-wrap gap-4 text-sm">
                    <Link :href="route('listing.show', listing.id)">View</Link>
                    <Link :href="route('listing.edit', listing.id)">Edit</Link>
                    <Link :href="route('listing.image.create', listing.id)">Images ({{ listing.images.length }})</Link>
                    <Link
                        :href="route('listing.destroy', listing.id)"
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
        You haven't listed any properties yet.
        <Link :href="route('listing.create')" class="text-indigo-600 dark:text-indigo-300">Create your first listing</Link>.
    </Box>

    <Pagination :links="listings.links" class="mt-6" />
</template>

<script setup>
    import { Head, Link } from '@inertiajs/vue3'
    import ListingAddress from '@/Components/ListingAddress.vue'
    import ListingUtil from '@/Components/ListingUtil.vue'
    import Price from '@/Components/Price.vue'
    import Box from '@/Components/UI/Box.vue'
    import Pagination from '@/Components/UI/Pagination.vue'

    defineProps({
        stats: Object,
        // A Laravel paginator of the current user's listings.
        listings: Object,
    })

    const formatDate = (value) => new Date(value).toLocaleDateString('en-MY', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    })
</script>
