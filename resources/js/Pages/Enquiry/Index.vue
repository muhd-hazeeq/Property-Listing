<template>
    <Head title="Enquiries" />
    <h1 class="mb-1 text-2xl font-bold">Enquiries</h1>
    <p class="mb-4 text-gray-500 dark:text-gray-400">
        Messages from people interested in your listings. Reply by email.
    </p>

    <div v-if="enquiries.data.length" class="flex flex-col gap-4">
        <Box
            v-for="enquiry in enquiries.data"
            :key="enquiry.id"
            :class="{ 'border-l-4 border-l-accent-400': !enquiry.read_at }"
        >
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <div class="font-medium">
                        {{ enquiry.sender.name }}
                        <span v-if="!enquiry.read_at" class="ml-1 rounded bg-accent-100 px-1.5 py-0.5 text-xs font-semibold text-accent-800 dark:bg-accent-900/40 dark:text-accent-300">New</span>
                    </div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        about
                        <Link v-if="!enquiry.listing.deleted_at" :href="route('listing.show', enquiry.listing.id)" class="text-brand-600 dark:text-brand-300">{{ enquiry.listing.title }}</Link>
                        <span v-else>{{ enquiry.listing.title }} (deleted)</span>
                        &middot; {{ formatDate(enquiry.created_at) }}
                    </div>
                </div>
                <Link
                    :href="route('enquiries.update', enquiry.id)"
                    method="patch"
                    :data="{ read: !enquiry.read_at }"
                    as="button"
                    preserve-scroll
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Mark as {{ enquiry.read_at ? 'unread' : 'read' }}
                </Link>
            </div>

            <p class="mt-3 whitespace-pre-line">{{ enquiry.message }}</p>

            <div class="mt-3 flex flex-wrap items-center gap-4 text-sm">
                <a :href="replyLink(enquiry)" class="btn-primary" @click="markRead(enquiry)">Reply by email</a>
                <span class="text-gray-500 dark:text-gray-400">{{ enquiry.sender.email }}</span>
                <a v-if="enquiry.phone" :href="`tel:${enquiry.phone.replace(/[ -]/g, '')}`" class="text-brand-600 dark:text-brand-300">{{ enquiry.phone }}</a>
            </div>
        </Box>
        <Pagination :links="enquiries.links" />
    </div>
    <Box v-else class="text-center text-gray-500">
        No enquiries yet. When someone contacts you about a listing, it shows up here and you get an email.
    </Box>
</template>

<script setup>
    import { Head, Link, router } from '@inertiajs/vue3'
    import Box from '@/Components/UI/Box.vue'
    import Pagination from '@/Components/UI/Pagination.vue'

    defineProps({
        enquiries: Object,
    })

    // Opens the person's email app with the address and subject filled in.
    const replyLink = (enquiry) =>
        `mailto:${enquiry.sender.email}?subject=${encodeURIComponent(`Re: ${enquiry.listing.title}`)}`

    // Replying counts as reading it.
    const markRead = (enquiry) => {
        if (!enquiry.read_at) {
            router.patch(route('enquiries.update', enquiry.id), { read: true }, { preserveScroll: true })
        }
    }

    const formatDate = (value) => new Date(value).toLocaleDateString('en-MY', { day: 'numeric', month: 'short', year: 'numeric' })
</script>
