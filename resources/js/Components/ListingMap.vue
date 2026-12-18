<template>
    <div ref="mapElement" class="w-full rounded-md" />
</template>

<script setup>
    import { router } from '@inertiajs/vue3'
    import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
    import { createMap, L, MALAYSIA_BOUNDS } from '@/map'

    /**
     * A read-only map of one or more listings, each a pin with a pop-up.
     * listings: [{ id, title, price, listing_type, latitude, longitude }]
     */
    const props = defineProps({
        listings: Array,
        // On the listing page the pin is the point; no pop-up needed.
        popups: { type: Boolean, default: true },
    })

    const mapElement = ref(null)
    let map = null
    let pins = null

    const formatPrice = (listing) => 'RM ' + Number(listing.price).toLocaleString('en-MY') + (listing.listing_type === 'rent' ? '/month' : '')

    // Built from DOM nodes with textContent, not an HTML string, so a
    // listing title can never inject HTML into the page.
    const popupFor = (listing) => {
        const link = document.createElement('a')
        link.href = route('listing.show', listing.id)
        link.className = 'block'
        link.addEventListener('click', (event) => {
            event.preventDefault()
            router.visit(link.href)
        })

        const price = document.createElement('strong')
        price.textContent = formatPrice(listing)
        const title = document.createElement('span')
        title.className = 'block'
        title.textContent = listing.title

        link.append(price, title)

        return link
    }

    const draw = () => {
        pins?.remove()
        pins = L.featureGroup(props.listings.map((listing) => {
            const marker = L.marker([listing.latitude, listing.longitude], { title: listing.title })
            return props.popups ? marker.bindPopup(() => popupFor(listing)) : marker
        })).addTo(map)

        if (props.listings.length === 1) {
            map.setView([props.listings[0].latitude, props.listings[0].longitude], 15)
        } else if (props.listings.length > 1) {
            // Extra room at the top: a pin's image stands above its point.
            map.fitBounds(pins.getBounds(), { paddingTopLeft: [30, 50], paddingBottomRight: [30, 20], maxZoom: 15 })
        } else {
            map.fitBounds(MALAYSIA_BOUNDS)
        }
    }

    onMounted(() => {
        map = createMap(mapElement.value)
        draw()
    })

    // New filters on the Buy/Rent map: redraw the pins.
    watch(() => props.listings, () => map && draw())

    onBeforeUnmount(() => map?.remove())
</script>
