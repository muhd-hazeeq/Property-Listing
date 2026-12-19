<template>
    <!-- Saves the filters in the URL, not ones typed but not yet applied. -->
    <Link v-if="!user" :href="route('searches.sign-in', { listingType, ...filters })" :class="linkClass">
        Log in to save this search
    </Link>
    <Link v-else-if="saved" :href="route('searches.index')" :class="linkClass">
        Search saved. Manage alerts
    </Link>
    <button v-else type="button" :class="linkClass" :disabled="saving" @click="save">
        Save this search and email me new matches
    </button>
</template>

<script setup>
    import { Link, router, usePage } from '@inertiajs/vue3'
    import { computed, ref } from 'vue'

    const props = defineProps({
        filters: Object,
        listingType: String,
        saved: Boolean,
    })

    const user = computed(() => usePage().props.auth.user)
    const saving = ref(false)
    const linkClass = 'text-sm font-medium text-brand-600 underline underline-offset-4 disabled:opacity-50 dark:text-brand-300'

    const save = () => router.post(route('searches.store'), {
        listing_type: props.listingType,
        filters: props.filters,
    }, {
        preserveScroll: true,
        onStart: () => { saving.value = true },
        onFinish: () => { saving.value = false },
    })
</script>
