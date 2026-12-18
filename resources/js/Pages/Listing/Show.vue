<template>
    <div class="flex flex-col-reverse md:grid md:grid-cols-12 gap-4">
        <Box v-if="listing.images.length" class="md:col-span-7">
            <div class="grid grid-cols-2 gap-2">
                <img
                    v-for="image in listing.images"
                    :key="image.id"
                    :src="image.src"
                    alt=""
                    class="w-full aspect-[4/3] object-cover rounded-md"
                />
            </div>
            <Link v-if="listing.can.update" :href="route('listing.image.create', listing.id)" class="mt-2 inline-block text-sm text-indigo-600 dark:text-indigo-300">
                Manage images
            </Link>
        </Box>
        <Box v-else class="md:col-span-7 flex flex-col items-center justify-center gap-2">
            <div class="w-full text-center font-medium text-gray-500">No images</div>
            <Link v-if="listing.can.update" :href="route('listing.image.create', listing.id)" class="text-sm text-indigo-600 dark:text-indigo-300">
                Add images
            </Link>
        </Box>
        <div class="md:col-span-5 flex flex-col gap-4">
            <Box>
                <template #header>
                    Basic info
                </template>
                <Price :price="listing.price" class="text-2xl font-bold" />
                <ListingUtil :listing="listing" class="text-lg" />
                <ListingAddress :listing="listing" class="text-gray-500" />
            </Box>

            <Box>
                <template #header>
                    Offer
                </template>
                    Make an offer
            </Box>
        </div>
    </div>
</template>

<script setup>
    import { Link } from '@inertiajs/vue3'
    import ListingAddress from '@/Components/ListingAddress.vue'
    import ListingUtil from '@/Components/ListingUtil.vue'
    import Price from '@/Components/Price.vue'
    import Box from '../../Components/UI/Box.vue'
    defineProps({
        listing: Object
    });
</script>