<template>
    <form @submit.prevent="search" class="mb-6 flex flex-wrap items-end gap-3">
        <div>
            <label class="label" for="filter-city">City</label>
            <input id="filter-city" v-model="form.city" type="text" placeholder="Any city" class="input w-40" />
        </div>
        <div>
            <label class="label">Price (RM)</label>
            <div class="flex gap-1">
                <input v-model="form.price_from" type="number" min="0" placeholder="Min" class="input w-28" aria-label="Minimum price" />
                <input v-model="form.price_to" type="number" min="0" placeholder="Max" class="input w-28" aria-label="Maximum price" />
            </div>
        </div>
        <div>
            <label class="label" for="filter-beds">Beds</label>
            <select id="filter-beds" v-model="form.beds" class="input w-24">
                <option value="">Any</option>
                <option v-for="n in 5" :key="n" :value="String(n)">{{ n }}+</option>
            </select>
        </div>
        <div>
            <label class="label" for="filter-baths">Baths</label>
            <select id="filter-baths" v-model="form.baths" class="input w-24">
                <option value="">Any</option>
                <option v-for="n in 5" :key="n" :value="String(n)">{{ n }}+</option>
            </select>
        </div>
        <div>
            <label class="label">Area (m²)</label>
            <div class="flex gap-1">
                <input v-model="form.area_from" type="number" min="0" placeholder="Min" class="input w-24" aria-label="Minimum area" />
                <input v-model="form.area_to" type="number" min="0" placeholder="Max" class="input w-24" aria-label="Maximum area" />
            </div>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary">Search</button>
            <button v-if="hasFilters" type="button" class="p-2 text-sm text-gray-500 dark:text-gray-400" @click="clear">
                Clear
            </button>
        </div>
    </form>
</template>

<script setup>
    import { router } from '@inertiajs/vue3'
    import { computed, reactive } from 'vue'

    const props = defineProps({
        filters: Object,
    })

    const keys = ['city', 'price_from', 'price_to', 'beds', 'baths', 'area_from', 'area_to']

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
