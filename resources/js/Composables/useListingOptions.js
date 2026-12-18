import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

/**
 * The choices for listing fields (sale/rent, property types, states), shared
 * by HandleInertiaRequests from the PHP enums, plus a helper to turn a stored
 * value into its label: label('states', 'kuala_lumpur') -> 'Kuala Lumpur'.
 */
export function useListingOptions() {
    const options = computed(() => usePage().props.listingOptions)

    const label = (kind, value) =>
        options.value[kind].find((option) => option.value === value)?.label ?? value

    return { options, label }
}
