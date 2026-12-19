<template>
    <Head title="My listings" />

    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-bold">My listings</h1>
        <!-- Wide screens already show this button in the header. -->
        <Link :href="route('listing.create')" class="btn-primary lg:hidden">+ New Listing</Link>
    </div>

    <div class="mb-6 grid grid-cols-2 lg:grid-cols-5 gap-4">
        <Box>
            <template #header>Listings</template>
            <div class="text-2xl font-bold">{{ stats.listings }}</div>
        </Box>
        <!-- A long number, so on phones it gets the full width, on top. -->
        <Box class="order-first col-span-2 lg:order-none lg:col-span-1">
            <template #header>For sale, total</template>
            <Price :price="stats.sale_value" class="text-2xl font-bold" />
        </Box>
        <Box>
            <template #header>For rent, per month</template>
            <Price :price="stats.monthly_rent" class="text-2xl font-bold" />
        </Box>
        <Box>
            <template #header>Drafts</template>
            <Link :href="route('dashboard', { tab: 'drafts' })" class="text-2xl font-bold text-brand-600 dark:text-brand-300">
                {{ stats.drafts }}
            </Link>
        </Box>
        <Box>
            <template #header>Without photos</template>
            <div class="text-2xl font-bold" :class="{ 'text-amber-600 dark:text-amber-400': stats.without_images }">
                {{ stats.without_images }}
            </div>
        </Box>
    </div>

    <nav class="mb-4 flex flex-wrap gap-x-4 gap-y-2 border-b border-gray-200 dark:border-gray-700 text-sm" aria-label="Listing status">
        <Link
            v-for="item in tabs"
            :key="item.key"
            :href="item.href"
            class="pb-2 -mb-px border-b-2"
            :class="tab === item.key ? 'border-accent-400 text-brand-600 dark:text-brand-300' : 'border-transparent text-gray-500'"
            :aria-current="tab === item.key ? 'page' : undefined"
        >
            {{ item.label }} ({{ item.count }})
        </Link>
    </nav>

    <div v-if="listings.data.length" class="flex flex-col gap-3">
        <Box v-for="listing in listings.data" :key="listing.id" :class="{ 'opacity-75': showDeleted }">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <component
                    :is="showDeleted ? 'div' : Link"
                    :href="showDeleted ? undefined : route('listing.show', listing.id)"
                    class="shrink-0"
                >
                    <img
                        v-if="listing.images.length"
                        :src="listing.images[0].card_src"
                        :alt="listing.title"
                        loading="lazy"
                        class="w-full sm:w-32 aspect-[4/3] object-cover rounded-md"
                    />
                    <div
                        v-else
                        class="w-full sm:w-32 aspect-[4/3] rounded-md bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-sm text-gray-400"
                    >
                        No image
                    </div>
                </component>

                <div class="flex-1">
                    <ListingBadges :listing="listing" class="mb-1" />
                    <div class="font-medium">{{ listing.title }}</div>
                    <Price :price="listing.price" :per-month="listing.listing_type === 'rent'" class="text-xl font-bold" />
                    <ListingUtil :listing="listing" class="text-sm" />
                    <ListingAddress :listing="listing" short class="text-sm text-gray-500" />
                    <div class="text-xs text-gray-400">
                        <template v-if="showDeleted">Deleted {{ formatDate(listing.deleted_at) }}</template>
                        <template v-else-if="listing.removed_at">
                            <span class="rounded bg-red-100 px-1.5 py-0.5 font-semibold text-red-800 dark:bg-red-900/40 dark:text-red-300">Taken down</span>
                            {{ listing.removal_reason }}
                        </template>
                        <template v-else-if="!listing.published_at">
                            <span class="rounded bg-accent-100 px-1.5 py-0.5 font-semibold text-accent-800 dark:bg-accent-900/40 dark:text-accent-300">Draft</span>
                            only visible to you
                        </template>
                        <template v-else-if="listing.closed_at">
                            {{ listing.listing_type === 'rent' ? 'Rented' : 'Sold' }} {{ formatDate(listing.closed_at) }}
                        </template>
                        <template v-else>Listed {{ formatDate(listing.published_at) }}</template>
                        <template v-if="listing.favourited_by_count">
                            &middot; Saved by {{ listing.favourited_by_count }} {{ listing.favourited_by_count === 1 ? 'person' : 'people' }}
                        </template>
                    </div>
                </div>

                <div v-if="showDeleted" class="flex flex-wrap gap-4 text-sm">
                    <Link :href="route('listing.restore', listing.id)" method="put" as="button" preserve-scroll>
                        Restore
                    </Link>
                    <button type="button" class="text-red-600 dark:text-red-400" @click="forceDelete(listing)">
                        Delete permanently
                    </button>
                </div>
                <div v-else class="flex flex-wrap gap-4 text-sm">
                    <Link
                        v-if="!listing.published_at && !listing.removed_at"
                        :href="route('listing.publish', listing.id)"
                        method="post"
                        as="button"
                        preserve-scroll
                        class="font-semibold text-brand-600 dark:text-accent-300"
                    >
                        Publish
                    </Link>
                    <Link
                        v-if="listing.published_at && !listing.removed_at"
                        :href="route(listing.closed_at ? 'listing.reopen' : 'listing.close', listing.id)"
                        :method="listing.closed_at ? 'delete' : 'post'"
                        as="button"
                        preserve-scroll
                    >
                        {{ listing.closed_at ? 'Back on the market' : listing.listing_type === 'rent' ? 'Mark as rented' : 'Mark as sold' }}
                    </Link>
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
    <Box v-else-if="showDeleted" class="text-center text-gray-500">
        No deleted listings.
    </Box>
    <Box v-else-if="tab === 'removed'" class="text-center text-gray-500">
        None of your listings are taken down.
    </Box>
    <Box v-else-if="tab === 'drafts'" class="text-center text-gray-500">
        No drafts. Choose "Save as draft" when you create a listing to finish it later.
    </Box>
    <Box v-else-if="tab === 'closed'" class="text-center text-gray-500">
        Nothing sold or rented yet. Use "Mark as sold" on a live listing when you have a deal.
    </Box>
    <Box v-else-if="stats.drafts" class="text-center text-gray-500">
        Nothing is live yet.
        <Link :href="route('dashboard', { tab: 'drafts' })" class="text-brand-600 dark:text-brand-300">Finish and publish your drafts</Link>.
    </Box>
    <Box v-else-if="stats.listings" class="text-center text-gray-500">
        Nothing is live right now.
        <Link :href="route('listing.create')" class="text-brand-600 dark:text-brand-300">Create a new listing</Link>.
    </Box>
    <Box v-else class="text-center text-gray-500">
        You haven't listed any properties yet.
        <Link :href="route('listing.create')" class="text-brand-600 dark:text-brand-300">Create your first listing</Link>.
    </Box>

    <Pagination :links="listings.links" class="mt-6" />
</template>

<script setup>
    import { Head, Link, router } from '@inertiajs/vue3'
    import { computed } from 'vue'
    import ListingAddress from '@/Components/ListingAddress.vue'
    import ListingBadges from '@/Components/ListingBadges.vue'
    import ListingUtil from '@/Components/ListingUtil.vue'
    import Price from '@/Components/Price.vue'
    import Box from '@/Components/UI/Box.vue'
    import Pagination from '@/Components/UI/Pagination.vue'

    const props = defineProps({
        stats: Object,
        // 'live', 'closed' (sold or rented), 'drafts', 'removed' or 'deleted'
        tab: String,
        showDeleted: Boolean,
        // A Laravel paginator of the current user's listings.
        listings: Object,
    })

    const tabs = computed(() => [
        { key: 'live', label: 'Live', count: props.stats.live, href: route('dashboard') },
        { key: 'closed', label: 'Sold / Rented', count: props.stats.closed, href: route('dashboard', { tab: 'closed' }) },
        { key: 'drafts', label: 'Drafts', count: props.stats.drafts, href: route('dashboard', { tab: 'drafts' }) },
        // Only there when an admin has taken something down.
        ...(props.stats.removed || props.tab === 'removed'
            ? [{ key: 'removed', label: 'Taken down', count: props.stats.removed, href: route('dashboard', { tab: 'removed' }) }]
            : []),
        { key: 'deleted', label: 'Deleted', count: props.stats.deleted, href: route('dashboard', { tab: 'deleted' }) },
    ])

    const formatDate = (value) => new Date(value).toLocaleDateString('en-MY', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    })

    // A normal delete can be undone, so it needs no confirmation.
    // This one can't, so ask first.
    const forceDelete = (listing) => {
        if (confirm('Permanently delete this listing and its images? This cannot be undone.')) {
            router.delete(route('listing.force-destroy', listing.id), { preserveScroll: true })
        }
    }
</script>
