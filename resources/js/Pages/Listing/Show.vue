<template>
    <Head :title="listing.title" />
    <div class="mb-4">
        <ListingBadges :listing="listing" class="mb-2" />
        <h1 class="text-2xl font-bold">{{ listing.title }}</h1>
        <ListingAddress :listing="listing" class="text-gray-500" />
    </div>
    <div class="flex flex-col-reverse md:grid md:grid-cols-12 gap-4">
        <div class="md:col-span-7 flex flex-col gap-4">
        <Box v-if="listing.images.length">
            <div class="grid grid-cols-2 gap-2">
                <img
                    v-for="image in listing.images"
                    :key="image.id"
                    :src="image.src"
                    alt=""
                    class="w-full aspect-[4/3] object-cover rounded-md"
                />
            </div>
            <Link v-if="listing.can.update" :href="route('listing.image.create', listing.id)" class="mt-2 inline-block text-sm text-brand-600 dark:text-brand-300">
                Manage images
            </Link>
        </Box>
        <Box v-else class="flex min-h-48 flex-col items-center justify-center gap-2">
            <div class="w-full text-center font-medium text-gray-500">No images</div>
            <Link v-if="listing.can.update" :href="route('listing.image.create', listing.id)" class="text-sm text-brand-600 dark:text-brand-300">
                Add images
            </Link>
        </Box>
        <Box>
            <template #header>About this property</template>
            <p v-if="listing.description" class="whitespace-pre-line">{{ listing.description }}</p>
            <p v-else class="text-gray-400">No description yet.</p>
        </Box>
        </div>
        <div class="md:col-span-5 flex flex-col gap-4">
            <Box>
                <template #header>
                    {{ listing.listing_type === 'rent' ? 'Monthly rent' : 'Asking price' }}
                </template>
                <Price :price="listing.price" :per-month="listing.listing_type === 'rent'" class="text-3xl font-bold" />
                <ListingUtil :listing="listing" class="mt-1 text-lg" />
                <div v-if="pricePerSqft" class="text-sm text-gray-500">
                    RM {{ pricePerSqft }} per sq ft
                </div>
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
    import { Head, Link } from '@inertiajs/vue3'
    import { computed } from 'vue'
    import ListingAddress from '@/Components/ListingAddress.vue'
    import ListingBadges from '@/Components/ListingBadges.vue'
    import ListingUtil from '@/Components/ListingUtil.vue'
    import Price from '@/Components/Price.vue'
    import Box from '../../Components/UI/Box.vue'
    const props = defineProps({
        listing: Object
    });

    // Price per square foot is how Malaysian buyers compare sale prices.
    const pricePerSqft = computed(() => props.listing.listing_type === 'sale' && props.listing.area
        ? Math.round(props.listing.price / props.listing.area).toLocaleString('en-MY')
        : null)
</script>