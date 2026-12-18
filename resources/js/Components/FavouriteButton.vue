<template>
    <!--
        The heart. Hidden on your own listings. Guests get a link that asks
        them to log in first; everyone else a toggle button.
    -->
    <Link
        v-if="!user"
        :href="route('listing.sign-in', listing.id)"
        :class="buttonClass"
        title="Log in to save this listing"
        aria-label="Log in to save this listing"
    >
        <HeartIcon :filled="false" />
    </Link>
    <button
        v-else-if="listing.can.favourite"
        type="button"
        :class="buttonClass"
        :aria-pressed="saved"
        :aria-label="saved ? 'Remove from saved' : 'Save listing'"
        :title="saved ? 'Remove from saved' : 'Save listing'"
        @click.prevent="toggle"
    >
        <HeartIcon :filled="saved" />
    </button>
</template>

<script setup>
    import { Link, router, usePage } from '@inertiajs/vue3'
    import { computed, h, ref, watch } from 'vue'

    const props = defineProps({
        listing: Object,
    })

    const user = computed(() => usePage().props.auth.user)

    // Shown straight away on click ("optimistic"); the server's answer
    // replaces it when the page props come back.
    const saved = ref(Boolean(props.listing.is_favourite))
    watch(() => props.listing.is_favourite, (value) => { saved.value = Boolean(value) })

    const toggle = () => {
        const wasSaved = saved.value
        saved.value = !wasSaved

        router.visit(route(wasSaved ? 'listing.favourite.destroy' : 'listing.favourite.store', props.listing.id), {
            method: wasSaved ? 'delete' : 'post',
            preserveScroll: true,
            // If it failed, show the old state again.
            onError: () => { saved.value = wasSaved },
        })
    }

    const buttonClass = 'inline-flex h-9 w-9 items-center justify-center rounded-full bg-white/90 shadow hover:bg-white dark:bg-gray-900/90 dark:hover:bg-gray-900'

    // A small inline component for the heart outline / filled heart.
    const HeartIcon = (iconProps) => h('svg', {
        viewBox: '0 0 24 24',
        class: ['h-5 w-5', iconProps.filled ? 'fill-red-500 stroke-red-500' : 'fill-none stroke-gray-700 dark:stroke-gray-200'],
        'stroke-width': 2,
        'aria-hidden': 'true',
    }, [
        h('path', {
            'stroke-linecap': 'round',
            'stroke-linejoin': 'round',
            d: 'M12 21s-7.5-4.6-9.6-9.2C1 8.6 2.9 5 6.4 5c2 0 3.6 1.1 4.6 2.6h2C14 6.1 15.6 5 17.6 5c3.5 0 5.4 3.6 4 6.8C19.5 16.4 12 21 12 21z',
        }),
    ])
    HeartIcon.props = ['filled']
</script>
