<template>
    <Head title="Admin: listings" />
    <AdminHeader
        current="admin.listings.index"
        placeholder="Search listings"
        :filters="filters"
        :status="status"
        :tabs="[
            { key: 'live', label: 'Live', count: counts.live },
            { key: 'removed', label: 'Taken down', count: counts.removed },
        ]"
    />

    <p v-if="filters.owner" class="mb-4 text-sm text-gray-500 dark:text-gray-400">
        Showing one owner's listings.
        <Link :href="route('admin.listings.index', { status })" class="text-brand-600 dark:text-brand-300">Show everyone's</Link>
    </p>

    <div v-if="listings.data.length" class="flex flex-col gap-3">
        <Box v-for="listing in listings.data" :key="listing.id">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <img
                    v-if="listing.images.length"
                    :src="listing.images[0].card_src"
                    alt=""
                    loading="lazy"
                    class="aspect-[4/3] w-full rounded-md object-cover sm:w-28"
                />
                <div class="flex-1">
                    <Link :href="route('listing.show', listing.id)" class="font-medium text-brand-600 dark:text-brand-300">{{ listing.title }}</Link>
                    <div class="flex flex-wrap gap-x-3 text-sm">
                        <Price :price="listing.price" :per-month="listing.listing_type === 'rent'" class="font-medium" />
                        <ListingAddress :listing="listing" short />
                    </div>
                    <div v-if="listing.owner" class="text-sm text-gray-500 dark:text-gray-400">
                        {{ listing.owner.name }} ({{ listing.owner.email }})
                        <span v-if="listing.owner.suspended_at" class="text-red-600 dark:text-red-400">&middot; suspended, so this is hidden</span>
                    </div>
                    <div v-if="listing.removed_at" class="mt-1 text-sm">Reason: {{ listing.removal_reason }}</div>
                </div>
                <ModerationControls :listing="listing" class="sm:max-w-72" />
            </div>
        </Box>
    </div>
    <Box v-else class="text-center text-gray-500">No listings here.</Box>

    <Pagination :links="listings.links" class="mt-6" />
</template>

<script setup>
    import { Head, Link } from '@inertiajs/vue3'
    import AdminHeader from '@/Components/AdminHeader.vue'
    import ListingAddress from '@/Components/ListingAddress.vue'
    import ModerationControls from '@/Components/ModerationControls.vue'
    import Price from '@/Components/Price.vue'
    import Box from '@/Components/UI/Box.vue'
    import Pagination from '@/Components/UI/Pagination.vue'

    defineProps({
        listings: Object,
        filters: Object,
        // 'live' or 'removed'
        status: String,
        counts: Object,
    })
</script>
