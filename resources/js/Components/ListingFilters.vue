<template>
    <form @submit.prevent="search" class="mb-6 flex flex-col gap-3">
        <div class="flex gap-2">
            <input
                v-model="form.q"
                type="search"
                maxlength="100"
                placeholder="Search by area, street, postcode or keyword, e.g. bangsar condo"
                class="input flex-1"
                aria-label="Keyword search"
            />
            <button type="submit" class="btn-primary px-5">Search</button>
        </div>

        <!-- On phones the filters would fill the screen before any results,
             so they wait behind this button. -->
        <button
            type="button"
            class="flex items-center justify-between rounded-md border border-gray-300 p-2 font-medium dark:border-gray-600 sm:hidden"
            :aria-expanded="filtersOpen"
            aria-controls="listing-filters"
            @click="filtersOpen = !filtersOpen"
        >
            Filters{{ activeFilters ? ` (${activeFilters})` : '' }}
            <span aria-hidden="true">{{ filtersOpen ? '−' : '+' }}</span>
        </button>

        <div id="listing-filters" class="grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap" :class="filtersOpen ? 'grid' : 'hidden'">
            <div>
                <label class="label" for="filter-city">Town / city</label>
                <input id="filter-city" v-model="form.city" type="text" placeholder="Any town" class="input sm:w-40" />
            </div>
            <div>
                <label class="label" for="filter-state">State</label>
                <select id="filter-state" v-model="form.state" class="input sm:w-44">
                    <option value="">All states</option>
                    <option v-for="state in options.states" :key="state.value" :value="state.value">{{ state.label }}</option>
                </select>
            </div>
            <div>
                <label class="label" for="filter-property-type">Property type</label>
                <select id="filter-property-type" v-model="form.property_type" class="input sm:w-44">
                    <option value="">All types</option>
                    <option v-for="type in options.propertyTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
                </select>
            </div>
            <div class="col-span-2">
                <label class="label">{{ listingType === 'rent' ? 'Rent / month (RM)' : 'Price (RM)' }}</label>
                <div class="flex gap-1">
                    <input v-model="form.price_from" type="number" min="0" placeholder="Min" class="input sm:w-28" aria-label="Minimum price" />
                    <input v-model="form.price_to" type="number" min="0" placeholder="Max" class="input sm:w-28" aria-label="Maximum price" />
                </div>
            </div>
            <div>
                <label class="label" for="filter-beds">Bedrooms</label>
                <select id="filter-beds" v-model="form.beds" class="input sm:w-24">
                    <option value="">Any</option>
                    <option v-for="n in 5" :key="n" :value="String(n)">{{ n }}+</option>
                </select>
            </div>
            <div>
                <label class="label" for="filter-baths">Bathrooms</label>
                <select id="filter-baths" v-model="form.baths" class="input sm:w-24">
                    <option value="">Any</option>
                    <option v-for="n in 5" :key="n" :value="String(n)">{{ n }}+</option>
                </select>
            </div>
            <div class="col-span-2">
                <label class="label">Built-up (sq ft)</label>
                <div class="flex gap-1">
                    <input v-model="form.area_from" type="number" min="0" placeholder="Min" class="input sm:w-24" aria-label="Minimum built-up area" />
                    <input v-model="form.area_to" type="number" min="0" placeholder="Max" class="input sm:w-24" aria-label="Maximum built-up area" />
                </div>
            </div>
            <div class="col-span-2 flex gap-2">
                <button type="submit" class="rounded-md border border-brand-600 p-2 font-medium text-brand-700 dark:border-brand-300 dark:text-brand-300">Apply filters</button>
                <button v-if="hasFilters" type="button" class="p-2 text-sm text-gray-500 dark:text-gray-400" @click="clear">
                    Clear all
                </button>
            </div>
        </div>

        <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ total }} {{ total === 1 ? 'listing' : 'listings' }} found
            </p>
            <!-- Changing the order searches straight away. -->
            <label class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                Sort by
                <select v-model="form.sort" class="input w-auto py-1.5" @change="search">
                    <option v-for="option in sortOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                </select>
            </label>
        </div>
    </form>
</template>

<script setup>
    import { router } from '@inertiajs/vue3'
    import { computed, reactive, ref } from 'vue'
    import { useListingOptions } from '@/Composables/useListingOptions'

    const props = defineProps({
        filters: Object,
        // 'sale' or 'rent': which page (/buy or /rent) the filters search.
        listingType: String,
        // Number of matching listings, shown next to the sort menu.
        total: Number,
        // 'grid' or 'map': kept when the filters change.
        view: String,
    })

    const { options } = useListingOptions()

    // The values must match Listing::SORTS in PHP. '' is the default,
    // newest first, and is left out of the URL.
    const sortOptions = [
        { value: '', label: 'Newest' },
        { value: 'price_asc', label: props.listingType === 'rent' ? 'Rent: low to high' : 'Price: low to high' },
        { value: 'price_desc', label: props.listingType === 'rent' ? 'Rent: high to low' : 'Price: high to low' },
        { value: 'area_desc', label: 'Largest first' },
    ]

    const keys = ['q', 'sort', 'property_type', 'state', 'city', 'price_from', 'price_to', 'beds', 'baths', 'area_from', 'area_to']

    // Start from whatever is in the URL, so a shared or refreshed link
    // shows the same search.
    const form = reactive(Object.fromEntries(keys.map((key) => [key, props.filters[key] ?? ''])))

    const hasFilters = computed(() => keys.some((key) => props.filters[key]))

    // Phones only: whether the filter fields are shown, and how many of
    // them are set (the search box and sorting are always visible).
    const filtersOpen = ref(false)
    const activeFilters = computed(() => keys.filter((key) => !['q', 'sort'].includes(key) && props.filters[key]).length)

    const visit = (query) => {
        filtersOpen.value = false

        router.get(route(props.listingType === 'rent' ? 'listing.rent' : 'listing.sale'), {
            ...query,
            ...(props.view === 'map' ? { view: 'map' } : {}),
        }, {
            // Keep the form's state and the scroll position; only the
            // listings and the URL change.
            preserveState: true,
            preserveScroll: true,
        })
    }

    // Drop empty fields so the URL stays short (?beds=2 instead of ?city=&beds=2&...).
    // Leaving out "page" sends the user back to page 1 for a new search.
    const search = () => visit(
        Object.fromEntries(Object.entries(form).filter(([, value]) => value !== '' && value !== null)),
    )

    const clear = () => {
        keys.forEach((key) => { form[key] = '' })
        visit({})
    }
</script>
