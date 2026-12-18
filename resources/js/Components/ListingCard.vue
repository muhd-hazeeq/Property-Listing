<template>
    <!-- One listing in a grid: the Buy/Rent pages and the Saved page. -->
    <Box class="flex flex-col">
        <div class="relative">
            <Link :href="route('listing.show', listing.id)" tabindex="-1">
                <img
                    v-if="listing.images.length"
                    :src="listing.images[0].card_src"
                    :alt="listing.title"
                    loading="lazy"
                    class="mb-2 w-full aspect-[4/3] object-cover rounded-md"
                />
                <div
                    v-else
                    class="mb-2 w-full aspect-[4/3] rounded-md bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-gray-400"
                >
                    No image
                </div>
            </Link>
            <FavouriteButton :listing="listing" class="absolute right-2 top-2" />
        </div>
        <Link :href="route('listing.show', listing.id)" class="flex-1">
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
</template>

<script setup>
    import { Link } from '@inertiajs/vue3'
    import FavouriteButton from '@/Components/FavouriteButton.vue'
    import ListingAddress from '@/Components/ListingAddress.vue'
    import ListingBadges from '@/Components/ListingBadges.vue'
    import ListingUtil from '@/Components/ListingUtil.vue'
    import Price from '@/Components/Price.vue'
    import Box from '@/Components/UI/Box.vue'

    defineProps({
        listing: Object,
    })
</script>
