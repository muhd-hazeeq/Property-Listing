<template>
    <Head title="Admin: users" />
    <AdminHeader
        current="admin.users.index"
        placeholder="Search name or email"
        :filters="filters"
        :status="status"
        :tabs="[
            { key: 'all', label: 'All', count: counts.all },
            { key: 'suspended', label: 'Suspended', count: counts.suspended },
        ]"
    />

    <div v-if="users.data.length" class="flex flex-col gap-3">
        <Box v-for="user in users.data" :key="user.id">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="font-medium">
                        {{ user.name }}
                        <span v-if="user.is_admin" class="ml-1 rounded bg-accent-100 px-1.5 py-0.5 text-xs font-semibold text-accent-800 dark:bg-accent-900/40 dark:text-accent-300">Admin</span>
                        <span v-if="user.suspended_at" class="ml-1 rounded bg-red-100 px-1.5 py-0.5 text-xs font-semibold text-red-800 dark:bg-red-900/40 dark:text-red-300">Suspended</span>
                    </div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ user.email }} &middot; joined {{ formatDate(user.created_at) }}</div>
                </div>
                <div class="flex items-center gap-4 text-sm">
                    <Link :href="route('admin.listings.index', { owner: user.id })" class="text-brand-600 dark:text-brand-300">
                        {{ user.live_count }} {{ user.live_count === 1 ? 'listing' : 'listings' }}
                    </Link>
                    <template v-if="!user.is_admin">
                        <button v-if="user.suspended_at" type="button" @click="unsuspend(user)">Lift suspension</button>
                        <button v-else type="button" class="text-red-600 dark:text-red-400" @click="suspend(user)">Suspend</button>
                    </template>
                </div>
            </div>
        </Box>
    </div>
    <Box v-else class="text-center text-gray-500">No users here.</Box>

    <Pagination :links="users.links" class="mt-6" />
</template>

<script setup>
    import { Head, Link, router } from '@inertiajs/vue3'
    import AdminHeader from '@/Components/AdminHeader.vue'
    import Box from '@/Components/UI/Box.vue'
    import Pagination from '@/Components/UI/Pagination.vue'

    defineProps({
        users: Object,
        filters: Object,
        // 'all' or 'suspended'
        status: String,
        counts: Object,
    })

    const formatDate = (value) => new Date(value).toLocaleDateString('en-MY', { day: 'numeric', month: 'short', year: 'numeric' })

    const suspend = (user) => {
        if (confirm(`Suspend ${user.name}? They will be logged out and their listings hidden.`)) {
            router.post(route('admin.users.suspension.store', user.id), {}, { preserveScroll: true })
        }
    }
    const unsuspend = (user) => router.delete(route('admin.users.suspension.destroy', user.id), { preserveScroll: true })
</script>
