<template>
    <header class="border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 w-full">
        <div class="container mx-auto">
            <nav class="p-4 flex items-center justify-between">
                <div class="flex items-center gap-6">
                    <Link :href="route('listing.sale')" aria-label="ProperLy home">
                        <AppLogo class="h-10" />
                    </Link>
                    <Link
                        v-for="link in browseLinks"
                        :key="link.route"
                        :href="route(link.route)"
                        class="text-sm font-medium"
                        :class="{ 'text-brand-600 dark:text-brand-300 underline decoration-accent-400 decoration-2 underline-offset-8': route().current(link.route) }"
                        :aria-current="route().current(link.route) ? 'page' : undefined"
                    >
                        {{ link.label }}
                    </Link>
                </div>
                <div v-if="user" class="flex items-center gap-4">
                    <Link :href="route('dashboard')" class="text-sm font-medium" :class="{ 'text-brand-600 dark:text-brand-300 underline decoration-accent-400 decoration-2 underline-offset-8': route().current('dashboard') }">My listings</Link>
                    <Link :href="route('favourites.index')" class="text-sm font-medium" :class="{ 'text-brand-600 dark:text-brand-300 underline decoration-accent-400 decoration-2 underline-offset-8': route().current('favourites.index') || route().current('searches.index') }">Saved</Link>
                    <Link :href="route('enquiries.index')" class="text-sm font-medium" :class="{ 'text-brand-600 dark:text-brand-300 underline decoration-accent-400 decoration-2 underline-offset-8': route().current('enquiries.index') }">
                        Enquiries
                        <span
                            v-if="unreadEnquiries"
                            class="ml-0.5 rounded-full bg-accent-400 px-1.5 py-0.5 text-xs font-semibold text-brand-950"
                            :aria-label="`${unreadEnquiries} unread`"
                        >{{ unreadEnquiries }}</span>
                    </Link>
                    <Link v-if="user.is_admin" :href="route('admin.listings.index')" class="text-sm font-medium" :class="{ 'text-brand-600 dark:text-brand-300 underline decoration-accent-400 decoration-2 underline-offset-8': route().current('admin.*') }">Admin</Link>
                    <Link :href="route('profile.edit')" class="text-sm text-gray-500 dark:text-gray-400" title="Profile">{{ user.name }}</Link>
                    <Link :href="route('listing.create')" class="btn-primary">+ New Listing</Link>
                    <Link :href="route('logout')" method="post" as="button" class="text-sm text-gray-500 dark:text-gray-400">Log out</Link>
                </div>
                <div v-else class="flex items-center gap-4">
                    <Link :href="route('login')" class="text-sm">Log in</Link>
                    <Link :href="route('register')" class="btn-primary">Register</Link>
                </div>
            </nav>
        </div>
    </header>
    <main class="container mx-auto p-4">
        <FlashMessages />
        <slot>Default</slot>
    </main>
    <footer class="container mx-auto px-4 py-8 text-center text-sm text-gray-400">
        <AppLogo class="h-7" />
        <p class="mt-1">Property listings across Malaysia</p>
        <Link :href="route('contact.create')" class="mt-1 inline-block underline underline-offset-4">Contact us</Link>
    </footer>
</template>

<script setup>
    import { Link, usePage } from '@inertiajs/vue3'
    import { computed } from 'vue'
    import AppLogo from '@/Components/AppLogo.vue'
    import FlashMessages from '@/Components/UI/FlashMessages.vue'
    const page = usePage()
    const user = computed(() => page.props.auth.user)
    const unreadEnquiries = computed(() => page.props.auth.unreadEnquiries)

    // Buying and renting are separate sections of the site.
    const browseLinks = [
        { route: 'listing.sale', label: 'Buy' },
        { route: 'listing.rent', label: 'Rent' },
    ]
</script>
