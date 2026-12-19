<template>
    <div class="flex flex-wrap gap-1.5 text-xs font-medium">
        <span v-if="listing.closed_at" class="rounded-full bg-gray-700 px-2 py-0.5 text-white dark:bg-gray-200 dark:text-gray-900">
            {{ listing.listing_type === 'rent' ? 'Rented' : 'Sold' }}
        </span>
        <span
            v-else
            class="rounded-full px-2 py-0.5"
            :class="listing.listing_type === 'rent'
                ? 'bg-accent-100 text-accent-800 dark:bg-accent-900/40 dark:text-accent-300'
                : 'bg-brand-100 text-brand-800 dark:bg-brand-900/40 dark:text-brand-300'"
        >
            {{ label('types', listing.listing_type) }}
        </span>
        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
            {{ label('propertyTypes', listing.property_type) }}
        </span>
    </div>
</template>

<script setup>
    import { useListingOptions } from '@/Composables/useListingOptions'

    defineProps({
        listing: Object,
    })

    const { label } = useListingOptions()
</script>
