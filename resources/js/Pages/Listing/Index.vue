<template>
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <Box v-for="listing in listings" :key="listing.id">
            <div>
                <Link :href="route('listing.show', listing.id)">
                    <img
                        v-if="listing.images.length"
                        :src="listing.images[0].src"
                        alt=""
                        class="mb-2 w-full aspect-[4/3] object-cover rounded-md"
                    />
                    <Price :price="listing.price" class="text-2xl font-bold" />
                    <ListingUtil :listing="listing" class="text-lg" />
                    <ListingAddress :listing="listing" class="text-gray-500" />
                </Link>
            </div>
            <div v-if="listing.can.update" class="flex gap-4">
                <Link :href="route('listing.edit', listing.id)">
                    Edit
                </Link>
                <Link :href="route('listing.image.create', listing.id)">
                    Images ({{ listing.images.length }})
                </Link>
            </div>
            <div v-if="listing.can.delete">
                <Link :href="route('listing.destroy', listing.id)" method="delete" as="button">
                    Delete
                </Link>
            </div>
        </Box>
    </div>
</template>

<script setup>
    import { Link } from '@inertiajs/vue3'
    import ListingAddress from '../../Components/ListingAddress.vue'
    import Box from '@/Components/UI/Box.vue'
    import ListingUtil from '@/Components/ListingUtil.vue'
    import Price from '@/Components/Price.vue'
    defineProps({
        listings: Array
    })
</script>
