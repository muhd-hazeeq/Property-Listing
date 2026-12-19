<template>
    <!--
        The listing page's contact box. Six cases:
        owner → how many enquiries came in; sold or rented → says so; guest → log in button;
        email not confirmed → a reminder;
        deleted listing → nothing to send; anyone else → the form.
    -->
    <Box id="contact" class="scroll-mt-4">
        <template #header>Contact the owner</template>

        <div v-if="listing.can.update" class="text-sm">
            <p>This is your listing.</p>
            <Link :href="route('enquiries.index')" class="text-brand-600 dark:text-brand-300">
                {{ enquiries.received === 1 ? '1 enquiry' : `${enquiries.received} enquiries` }} received
            </Link>
        </div>

        <p v-else-if="listing.closed_at" class="text-sm text-gray-500 dark:text-gray-400">
            This property has been {{ listing.listing_type === 'rent' ? 'rented' : 'sold' }}, so the owner is no longer taking enquiries.
        </p>

        <div v-else-if="!user" class="flex flex-col gap-2 text-sm">
            <p class="text-gray-500 dark:text-gray-400">Interested? Log in to send the owner a message.</p>
            <Link :href="route('listing.contact', listing.id)" class="btn-primary text-center">Log in to contact the owner</Link>
        </div>

        <div v-else-if="!user.email_verified_at" class="text-sm text-gray-500 dark:text-gray-400">
            Confirm your email to contact the owner: open the link we sent to {{ user.email }}.
        </div>

        <form v-else-if="listing.can.enquire" class="flex flex-col gap-3" @submit.prevent="send">
            <p v-if="enquiries?.lastSentAt" class="text-sm text-gray-500 dark:text-gray-400">
                You sent an enquiry on {{ formatDate(enquiries.lastSentAt) }}. You can send another.
            </p>
            <div>
                <label for="enquiry-message" class="label">Message</label>
                <textarea
                    id="enquiry-message"
                    v-model="form.message"
                    rows="4"
                    maxlength="2000"
                    class="input"
                    required
                />
                <div v-if="form.errors.message" class="input-error">{{ form.errors.message }}</div>
            </div>
            <div>
                <label for="enquiry-phone" class="label">Phone <span class="font-normal text-gray-400">(optional)</span></label>
                <input id="enquiry-phone" v-model="form.phone" type="tel" autocomplete="tel" class="input" placeholder="012-345 6789" />
                <div v-if="form.errors.phone" class="input-error">{{ form.errors.phone }}</div>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                The owner will see your name and reply to {{ user.email }}.
            </p>
            <button type="submit" class="btn-primary disabled:opacity-50" :disabled="form.processing">
                Send enquiry
            </button>
        </form>

        <p v-else class="text-sm text-gray-500 dark:text-gray-400">This listing is no longer available.</p>
    </Box>
</template>

<script setup>
    import { Link, useForm, usePage } from '@inertiajs/vue3'
    import { computed } from 'vue'
    import Box from '@/Components/UI/Box.vue'

    const props = defineProps({
        listing: Object,
        enquiries: Object,
    })

    const user = computed(() => usePage().props.auth.user)

    // A ready-made first message the person can edit.
    const form = useForm({
        message: props.listing.listing_type === 'rent'
            ? `Hi, is "${props.listing.title}" still available to rent? I'd like to arrange a viewing.`
            : `Hi, is "${props.listing.title}" still for sale? I'd like to arrange a viewing.`,
        phone: '',
    })

    const send = () => form.post(route('listing.enquiry.store', props.listing.id), {
        preserveScroll: true,
        onSuccess: () => form.reset('phone'),
    })

    const formatDate = (value) => new Date(value).toLocaleDateString('en-MY', { day: 'numeric', month: 'short', year: 'numeric' })
</script>
