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

        <div class="flex flex-wrap items-center justify-between gap-3">
        <!-- Buy / Rent / All: changing it searches straight away. -->
        <div class="flex gap-1 rounded-lg bg-gray-200/70 p-1 dark:bg-gray-800" role="group" aria-label="Listing type">
            <button
                v-for="tab in typeTabs"
                :key="tab.value"
                type="button"
                class="rounded-md px-4 py-1.5 text-sm font-medium"
                :class="form.type === tab.value
                    ? 'bg-white text-brand-700 shadow-sm dark:bg-gray-900 dark:text-brand-300'
                    : 'text-gray-600 dark:text-gray-400'"
                :aria-pressed="form.type === tab.value"
                @click="form.type = tab.value; search()"
            >
                {{ tab.label }}
            </button>
        </div>

        <!-- Changing the order searches straight away too. -->
        <label class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
            Sort by
            <select v-model="form.sort" class="input w-auto py-1.5" @change="search">
                <option v-for="option in sortOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
            </select>
        </label>
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="label" for="filter-city">Town / city</label>
                <input id="filter-city" v-model="form.city" type="text" placeholder="Any town" class="input w-40" />
            </div>
            <div>
                <label class="label" for="filter-state">State</label>
                <select id="filter-state" v-model="form.state" class="input w-44">
                    <option value="">All states</option>
                    <option v-for="state in options.states" :key="state.value" :value="state.value">{{ state.label }}</option>
                </select>
            </div>
            <div>
                <label class="label" for="filter-property-type">Property type</label>
                <select id="filter-property-type" v-model="form.property_type" class="input w-44">
                    <option value="">All types</option>
                    <option v-for="type in options.propertyTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
                </select>
            </div>
            <div>
                <label class="label">{{ form.type === 'rent' ? 'Rent / month (RM)' : 'Price (RM)' }}</label>
                <div class="flex gap-1">
                    <input v-model="form.price_from" type="number" min="0" placeholder="Min" class="input w-28" aria-label="Minimum price" />
                    <input v-model="form.price_to" type="number" min="0" placeholder="Max" class="input w-28" aria-label="Maximum price" />
                </div>
            </div>
            <div>
                <label class="label" for="filter-beds">Bedrooms</label>
                <select id="filter-beds" v-model="form.beds" class="input w-24">
                    <option value="">Any</option>
                    <option v-for="n in 5" :key="n" :value="String(n)">{{ n }}+</option>
                </select>
            </div>
            <div>
                <label class="label" for="filter-baths">Bathrooms</label>
                <select id="filter-baths" v-model="form.baths" class="input w-24">
                    <option value="">Any</option>
                    <option v-for="n in 5" :key="n" :value="String(n)">{{ n }}+</option>
                </select>
            </div>
            <div>
                <label class="label">Built-up (sq ft)</label>
                <div class="flex gap-1">
                    <input v-model="form.area_from" type="number" min="0" placeholder="Min" class="input w-24" aria-label="Minimum built-up area" />
                    <input v-model="form.area_to" type="number" min="0" placeholder="Max" class="input w-24" aria-label="Maximum built-up area" />
                </div>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="rounded-md border border-brand-600 p-2 font-medium text-brand-700 dark:text-brand-300">Apply filters</button>
                <button v-if="hasFilters" type="button" class="p-2 text-sm text-gray-500 dark:text-gray-400" @click="clear">
                    Clear all
                </button>
            </div>
        </div>
    </form>
</template>

<script setup>
    import { router } from '@inertiajs/vue3'
    import { computed, reactive } from 'vue'
    import { useListingOptions } from '@/Composables/useListingOptions'

    const props = defineProps({
        filters: Object,
    })

    const { options } = useListingOptions()

    const typeTabs = [
        { value: '', label: 'All' },
        { value: 'sale', label: 'Buy' },
        { value: 'rent', label: 'Rent' },
    ]

    // The values must match Listing::SORTS in PHP. '' is the default,
    // newest first, and is left out of the URL.
    const sortOptions = [
        { value: '', label: 'Newest' },
        { value: 'price_asc', label: 'Price: low to high' },
        { value: 'price_desc', label: 'Price: high to low' },
        { value: 'area_desc', label: 'Largest first' },
    ]

    const keys = ['q', 'sort', 'type', 'property_type', 'state', 'city', 'price_from', 'price_to', 'beds', 'baths', 'area_from', 'area_to']

    // Start from whatever is in the URL, so a shared or refreshed link
    // shows the same search.
    const form = reactive(Object.fromEntries(keys.map((key) => [key, props.filters[key] ?? ''])))

    const hasFilters = computed(() => keys.some((key) => props.filters[key]))

    const visit = (query) => router.get(route('listing.index'), query, {
        // Keep the form's state and the scroll position; only the
        // listings and the URL change.
        preserveState: true,
        preserveScroll: true,
    })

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
