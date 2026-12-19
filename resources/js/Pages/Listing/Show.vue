<template>
    <Head :title="listing.title" />
    <div
        v-if="listing.removed_at"
        class="mb-4 rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-900 dark:border-red-800 dark:bg-red-900/30 dark:text-red-100"
    >
        <strong>This listing was taken down.</strong> It is not on the site. Reason: {{ listing.removal_reason }}
        <Link v-if="listing.can.update" :href="route('contact.create')" class="underline">Contact us when it's fixed</Link>
    </div>
    <Box v-if="listing.can.moderate" class="mb-4">
        <template #header>Admin</template>
        <ModerationControls :listing="listing" />
    </Box>

    <!-- Owner only: a draft banner with Publish, or Unpublish for a live one. -->
    <div
        v-if="listing.can.update && !listing.removed_at && !listing.published_at"
        class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-md border border-accent-300 bg-accent-50 p-4 text-sm text-accent-900 dark:border-accent-700 dark:bg-accent-900/30 dark:text-accent-100"
    >
        <div>
            <strong>This is a draft.</strong> Only you can see it.
            <span v-if="!listing.images.length">Add some photos before you publish.</span>
        </div>
        <Link :href="route('listing.publish', listing.id)" method="post" as="button" preserve-scroll class="btn-primary">
            Publish
        </Link>
    </div>
    <!-- Sold or rented: everyone sees it; the owner can undo it. -->
    <div
        v-if="listing.closed_at && !listing.removed_at"
        class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-md border border-gray-300 bg-gray-100 p-4 text-sm dark:border-gray-600 dark:bg-gray-800"
    >
        <strong>This property has been {{ closedLabel }}.</strong>
        <Link v-if="listing.can.update" :href="route('listing.reopen', listing.id)" method="delete" as="button" preserve-scroll class="font-medium underline underline-offset-4">
            Put back on the market
        </Link>
        <Link v-else :href="route(listing.listing_type === 'rent' ? 'listing.rent' : 'listing.sale', { state: listing.state })" class="font-medium underline underline-offset-4">
            See what's still available
        </Link>
    </div>
    <div v-if="listing.can.update && listing.published_at && !listing.removed_at" class="mb-2 flex justify-end gap-4 text-sm">
        <Link v-if="!listing.closed_at" :href="route('listing.close', listing.id)" method="post" as="button" preserve-scroll class="font-medium text-brand-600 dark:text-brand-300">
            Mark as {{ closedLabel }}
        </Link>
        <Link :href="route('listing.unpublish', listing.id)" method="delete" as="button" preserve-scroll class="text-gray-500 dark:text-gray-400">
            Unpublish (back to draft)
        </Link>
    </div>

    <div class="mb-4 flex items-start justify-between gap-4">
        <div>
            <ListingBadges :listing="listing" class="mb-2" />
            <h1 class="text-2xl font-bold">{{ listing.title }}</h1>
            <ListingAddress :listing="listing" class="text-gray-500" />
        </div>
        <FavouriteButton :listing="listing" class="shrink-0 border border-gray-200 dark:border-gray-700" />
    </div>
    <!--
        Two columns on wide screens. On phones the column divs disappear
        ("contents"), so all the boxes share one column and the order-*
        classes sort them: photos, price, description, location, contact.
    -->
    <div class="flex flex-col gap-4 md:grid md:grid-cols-12">
        <div class="contents md:col-span-7 md:flex md:flex-col md:gap-4">
        <Box v-if="listing.images.length" class="order-1">
            <a :href="current.src" target="_blank" rel="noopener" title="Open the full-size photo">
                <img
                    :src="current.large_src"
                    :alt="`${listing.title}, photo ${selected + 1} of ${listing.images.length}`"
                    class="w-full aspect-[4/3] object-cover rounded-md bg-gray-100 dark:bg-gray-800"
                />
            </a>
            <div v-if="listing.images.length > 1" class="mt-2 grid grid-cols-5 gap-2">
                <button
                    v-for="(image, index) in listing.images"
                    :key="image.id"
                    type="button"
                    class="rounded-md ring-offset-2 dark:ring-offset-gray-800"
                    :class="index === selected ? 'ring-2 ring-brand-600 dark:ring-accent-400' : 'opacity-70 hover:opacity-100'"
                    :aria-label="`Show photo ${index + 1}`"
                    :aria-current="index === selected"
                    @click="selected = index"
                >
                    <img :src="image.card_src" alt="" loading="lazy" class="w-full aspect-[4/3] object-cover rounded-md" />
                </button>
            </div>
            <Link v-if="listing.can.update" :href="route('listing.image.create', listing.id)" class="mt-2 inline-block text-sm text-brand-600 dark:text-brand-300">
                Manage images
            </Link>
        </Box>
        <Box v-else class="order-1 flex min-h-48 flex-col items-center justify-center gap-2">
            <div class="w-full text-center font-medium text-gray-500">No images</div>
            <Link v-if="listing.can.update" :href="route('listing.image.create', listing.id)" class="text-sm text-brand-600 dark:text-brand-300">
                Add images
            </Link>
        </Box>
        <Box class="order-3">
            <template #header>About this property</template>
            <p v-if="listing.description" class="whitespace-pre-line">{{ listing.description }}</p>
            <p v-else class="text-gray-400">No description yet.</p>
        </Box>
        </div>
        <div class="contents md:col-span-5 md:flex md:flex-col md:gap-4">
            <Box class="order-2">
                <template #header>
                    {{ listing.listing_type === 'rent' ? 'Monthly rent' : 'Asking price' }}
                </template>
                <Price :price="listing.price" :per-month="listing.listing_type === 'rent'" class="text-3xl font-bold" />
                <ListingUtil :listing="listing" class="mt-1 text-lg" />
                <div v-if="pricePerSqft" class="text-sm text-gray-500">
                    RM {{ pricePerSqft }} per sq ft
                </div>
            </Box>

            <Box v-if="listing.latitude !== null" class="order-4">
                <template #header>Location</template>
                <ListingMap :listings="[listing]" :popups="false" class="h-64" />
                <a
                    :href="`https://www.google.com/maps/dir/?api=1&destination=${listing.latitude},${listing.longitude}`"
                    target="_blank"
                    rel="noopener"
                    class="mt-2 inline-block text-sm text-brand-600 dark:text-brand-300"
                >
                    Get directions &nearr;
                </a>
            </Box>
            <EnquiryBox :listing="listing" :enquiries="enquiries" class="order-5" />
        </div>
    </div>
</template>

<script setup>
    import { Head, Link } from '@inertiajs/vue3'
    import { computed, ref } from 'vue'
    import ListingAddress from '@/Components/ListingAddress.vue'
    import EnquiryBox from '@/Components/EnquiryBox.vue'
    import FavouriteButton from '@/Components/FavouriteButton.vue'
    import ListingBadges from '@/Components/ListingBadges.vue'
    import ListingMap from '@/Components/ListingMap.vue'
    import ListingUtil from '@/Components/ListingUtil.vue'
    import ModerationControls from '@/Components/ModerationControls.vue'
    import Price from '@/Components/Price.vue'
    import Box from '../../Components/UI/Box.vue'
    const props = defineProps({
        listing: Object,
        enquiries: Object,
    });

    // Which photo is shown large; starts on the cover (the first photo).
    const selected = ref(0)
    const current = computed(() => props.listing.images[selected.value])

    const closedLabel = computed(() => props.listing.listing_type === 'rent' ? 'rented' : 'sold')

    // Price per square foot is how Malaysian buyers compare sale prices.
    const pricePerSqft = computed(() => props.listing.listing_type === 'sale' && props.listing.area
        ? Math.round(props.listing.price / props.listing.area).toLocaleString('en-MY')
        : null)
</script>