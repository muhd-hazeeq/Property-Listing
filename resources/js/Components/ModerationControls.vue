<template>
    <!-- Admin only: take a listing down with a reason, or put it back. -->
    <div class="text-sm">
        <Link
            v-if="listing.removed_at"
            :href="route('admin.listings.takedown.destroy', listing.id)"
            method="delete"
            as="button"
            preserve-scroll
            class="font-medium text-brand-600 dark:text-brand-300"
        >
            Put back on the site
        </Link>
        <button v-else-if="!open" type="button" class="text-red-600 dark:text-red-400" @click="open = true">
            Take down
        </button>
        <form v-else class="flex flex-col gap-2" @submit.prevent="takeDown">
            <label :for="`reason-${listing.id}`" class="label">Reason (the owner will see this)</label>
            <textarea :id="`reason-${listing.id}`" v-model="form.reason" rows="2" maxlength="500" class="input" required />
            <div v-if="form.errors.reason" class="input-error">{{ form.errors.reason }}</div>
            <div class="flex gap-4">
                <button type="submit" class="font-medium text-red-600 dark:text-red-400" :disabled="form.processing">Take down</button>
                <button type="button" class="text-gray-500 dark:text-gray-400" @click="open = false">Cancel</button>
            </div>
        </form>
    </div>
</template>

<script setup>
    import { Link, useForm } from '@inertiajs/vue3'
    import { ref } from 'vue'

    const props = defineProps({
        listing: Object,
    })

    const open = ref(false)
    const form = useForm({ reason: '' })

    const takeDown = () => form.post(route('admin.listings.takedown.store', props.listing.id), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false
            form.reset()
        },
    })
</script>
