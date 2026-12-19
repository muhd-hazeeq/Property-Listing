<template>
    <!-- Shared top of the admin pages: sections, search and status tabs. -->
    <div>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-baseline gap-5">
                <h1 class="text-2xl font-bold">Admin</h1>
                <Link
                    v-for="section in sections"
                    :key="section.route"
                    :href="route(section.route)"
                    class="text-sm font-medium"
                    :class="{ 'text-brand-600 dark:text-brand-300 underline decoration-accent-400 decoration-2 underline-offset-8': section.route === current }"
                    :aria-current="section.route === current ? 'page' : undefined"
                >
                    {{ section.label }}
                </Link>
            </div>
            <form class="flex w-full gap-2 sm:w-auto" @submit.prevent="search">
                <input v-model="q" type="search" maxlength="100" :placeholder="placeholder" :aria-label="placeholder" class="input min-w-0 sm:w-64" />
                <button type="submit" class="btn-primary">Search</button>
            </form>
        </div>

        <nav class="mb-4 flex gap-4 border-b border-gray-200 text-sm dark:border-gray-700" aria-label="Status">
            <Link
                v-for="tab in tabs"
                :key="tab.key"
                :href="route(current, { ...filters, status: tab.key })"
                class="-mb-px border-b-2 pb-2"
                :class="status === tab.key ? 'border-accent-400 text-brand-600 dark:text-brand-300' : 'border-transparent text-gray-500'"
                :aria-current="status === tab.key ? 'page' : undefined"
            >
                {{ tab.label }} ({{ tab.count }})
            </Link>
        </nav>
    </div>
</template>

<script setup>
    import { Link, router } from '@inertiajs/vue3'
    import { ref } from 'vue'

    const props = defineProps({
        // The route name of this section, e.g. 'admin.listings.index'.
        current: String,
        placeholder: String,
        filters: Object,
        status: String,
        tabs: Array,
    })

    const sections = [
        { route: 'admin.listings.index', label: 'Listings' },
        { route: 'admin.users.index', label: 'Users' },
    ]

    const q = ref(props.filters.q ?? '')
    const search = () => router.get(route(props.current, {
        ...props.filters,
        q: q.value || undefined,
        status: props.status,
    }))
</script>
