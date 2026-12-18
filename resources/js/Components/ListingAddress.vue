<template>
    <!-- Malaysian order: unit, street, postcode + town, state. -->
    <span v-if="short">{{ listing.city }}, {{ stateLabel }}</span>
    <span v-else>
        {{ listing.street_nr }}, {{ listing.street }}, {{ listing.code }} {{ listing.city }}<template v-if="listing.state">, {{ stateLabel }}</template>
    </span>
</template>

<script setup>
    import { computed } from 'vue'
    import { useListingOptions } from '@/Composables/useListingOptions'

    const props = defineProps({
        listing: Object,
        // Only town and state, for cards.
        short: Boolean,
    });

    const { label } = useListingOptions()
    const stateLabel = computed(() => (props.listing.state ? label('states', props.listing.state) : ''))
</script>
