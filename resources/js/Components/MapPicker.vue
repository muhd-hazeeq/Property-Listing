<template>
    <!-- The listing form's map: click to drop a pin, drag it to adjust. -->
    <div>
        <div ref="mapElement" class="h-72 w-full rounded-md border border-gray-300 dark:border-gray-700" />
        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-sm text-gray-500 dark:text-gray-400">
            <span v-if="hasPin">Pin placed. Drag it to adjust.</span>
            <span v-else>Click the map where the property is. Optional, but it helps people find it.</span>
            <button v-if="hasPin" type="button" class="text-red-600 dark:text-red-400" @click="removePin">Remove pin</button>
        </div>
    </div>
</template>

<script setup>
    import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
    import { createMap, L, MALAYSIA_BOUNDS } from '@/map'
    import { useListingOptions } from '@/Composables/useListingOptions'

    // The page's useForm() object; the picker sets form.latitude/longitude.
    const props = defineProps({
        form: Object,
    })

    const { options } = useListingOptions()
    const mapElement = ref(null)
    let map = null
    let marker = null

    const hasPin = computed(() => props.form.latitude !== null && props.form.latitude !== '' && props.form.latitude !== undefined)

    // 5 decimal places is about 1 metre.
    const round = (value) => Math.round(value * 100000) / 100000

    const setPin = (latlng) => {
        props.form.latitude = round(latlng.lat)
        props.form.longitude = round(latlng.lng)

        if (marker) {
            marker.setLatLng(latlng)
        } else {
            marker = L.marker(latlng, { draggable: true, title: 'Property location' }).addTo(map)
            marker.on('dragend', () => setPin(marker.getLatLng()))
        }
    }

    const removePin = () => {
        props.form.latitude = null
        props.form.longitude = null
        marker?.remove()
        marker = null
    }

    // Before a pin is placed, follow the state chosen in the form.
    const centreOnState = () => {
        const centre = options.value.states.find((state) => state.value === props.form.state)?.centre
        if (centre) {
            map.setView(centre, 11)
        } else {
            map.fitBounds(MALAYSIA_BOUNDS)
        }
    }

    onMounted(() => {
        map = createMap(mapElement.value)

        if (hasPin.value) {
            const pin = [props.form.latitude, props.form.longitude]
            map.setView(pin, 15)
            setPin(L.latLng(pin))
        } else {
            centreOnState()
        }

        map.on('click', (event) => setPin(event.latlng))
    })

    watch(() => props.form.state, () => {
        if (!hasPin.value) {
            centreOnState()
        }
    })

    onBeforeUnmount(() => map?.remove())
</script>
