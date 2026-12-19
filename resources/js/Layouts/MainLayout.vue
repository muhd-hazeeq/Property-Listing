<template>
    <header class="border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 w-full">
        <div class="container mx-auto">
            <nav class="p-4" aria-label="Main">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-5 sm:gap-6">
                        <Link :href="route('listing.sale')" aria-label="ProperLy home" class="shrink-0">
                            <AppLogo class="h-9 sm:h-10" />
                        </Link>
                        <Link
                            v-for="link in browseLinks"
                            :key="link.route"
                            :href="route(link.route)"
                            class="py-1 text-sm font-medium"
                            :class="{ [activeClass]: isActive(link) }"
                            :aria-current="isActive(link) ? 'page' : undefined"
                        >
                            {{ link.label }}
                        </Link>
                    </div>

                    <!-- Wide screens: everything in one row. -->
                    <div v-if="user" class="hidden items-center gap-4 lg:flex">
                        <Link
                            v-for="link in accountLinks"
                            :key="link.route"
                            :href="route(link.route)"
                            class="text-sm font-medium"
                            :class="{ [activeClass]: isActive(link) }"
                            :aria-current="isActive(link) ? 'page' : undefined"
                        >
                            {{ link.label }}
                            <span v-if="link.badge" :class="badgeClass" :aria-label="`${link.badge} unread`">{{ link.badge }}</span>
                        </Link>
                        <Link :href="route('profile.edit')" class="max-w-40 truncate text-sm text-gray-500 dark:text-gray-400" title="Profile">{{ user.name }}</Link>
                        <Link :href="route('listing.create')" class="btn-primary">+ New Listing</Link>
                        <Link :href="route('logout')" method="post" as="button" class="text-sm text-gray-500 dark:text-gray-400">Log out</Link>
                    </div>
                    <div v-else class="hidden items-center gap-4 sm:flex">
                        <Link :href="route('login')" class="text-sm">Log in</Link>
                        <Link :href="route('register')" class="btn-primary">Register</Link>
                    </div>

                    <!-- Phones and tablets: the rest goes behind this button. -->
                    <button
                        type="button"
                        class="relative -mr-2 rounded-md p-2.5"
                        :class="user ? 'lg:hidden' : 'sm:hidden'"
                        :aria-expanded="menuOpen"
                        aria-controls="phone-menu"
                        :aria-label="menuOpen ? 'Close menu' : 'Open menu'"
                        @click="menuOpen = !menuOpen"
                    >
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path :d="menuOpen ? 'M6 6l12 12M18 6L6 18' : 'M4 6h16M4 12h16M4 18h16'" />
                        </svg>
                        <span v-if="user && unreadEnquiries && !menuOpen" class="absolute right-1.5 top-1.5 h-2.5 w-2.5 rounded-full bg-accent-400">
                            <span class="sr-only">Unread enquiries</span>
                        </span>
                    </button>
                </div>

                <div
                    v-show="menuOpen"
                    id="phone-menu"
                    class="mt-3 flex flex-col border-t border-gray-200 pt-2 dark:border-gray-700"
                    :class="user ? 'lg:hidden' : 'sm:hidden'"
                >
                    <template v-if="user">
                        <Link
                            v-for="link in accountLinks"
                            :key="link.route"
                            :href="route(link.route)"
                            class="py-3 font-medium"
                            :class="{ 'text-brand-600 dark:text-brand-300': isActive(link) }"
                            :aria-current="isActive(link) ? 'page' : undefined"
                        >
                            {{ link.label }}
                            <span v-if="link.badge" :class="badgeClass" :aria-label="`${link.badge} unread`">{{ link.badge }}</span>
                        </Link>
                        <Link :href="route('profile.edit')" class="truncate py-3">Profile ({{ user.name }})</Link>
                        <Link :href="route('logout')" method="post" as="button" class="py-3 text-left text-gray-500 dark:text-gray-400">Log out</Link>
                        <!-- My listings has its own button on small screens. -->
                        <Link v-if="!route().current('dashboard')" :href="route('listing.create')" class="btn-primary mt-2 text-center">+ New Listing</Link>
                    </template>
                    <template v-else>
                        <Link :href="route('login')" class="py-3 font-medium">Log in</Link>
                        <Link :href="route('register')" class="btn-primary mt-2 text-center">Register</Link>
                    </template>
                </div>
            </nav>
        </div>
    </header>
    <main class="container mx-auto p-4">
        <FlashMessages />
        <VerifyEmailBanner />
        <slot>Default</slot>
    </main>
    <footer class="container mx-auto px-4 py-8 text-center text-sm text-gray-400">
        <AppLogo class="h-7" />
        <p class="mt-1">Property listings across Malaysia</p>
        <div class="mt-1 flex justify-center gap-4">
            <Link :href="route('contact.create')" class="py-1 underline underline-offset-4">Contact us</Link>
            <Link :href="route('privacy')" class="py-1 underline underline-offset-4">Privacy</Link>
            <Link :href="route('terms')" class="py-1 underline underline-offset-4">Terms</Link>
        </div>
    </footer>
</template>

<script setup>
    import VerifyEmailBanner from '@/Components/VerifyEmailBanner.vue'
    import { Link, router, usePage } from '@inertiajs/vue3'
    import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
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

    // Shown in the row on wide screens and in the menu on phones.
    // "active" lists the routes that highlight the link, if not just its own.
    const accountLinks = computed(() => [
        { route: 'dashboard', label: 'My listings' },
        { route: 'favourites.index', label: 'Saved', active: ['favourites.index', 'searches.index'] },
        { route: 'enquiries.index', label: 'Enquiries', badge: unreadEnquiries.value },
        ...(user.value?.is_admin ? [{ route: 'admin.listings.index', label: 'Admin', active: ['admin.*'] }] : []),
    ])
    const isActive = (link) => (link.active ?? [link.route]).some((name) => route().current(name))

    const activeClass = 'text-brand-600 dark:text-brand-300 underline decoration-accent-400 decoration-2 underline-offset-8'
    const badgeClass = 'ml-0.5 rounded-full bg-accent-400 px-1.5 py-0.5 text-xs font-semibold text-brand-950'

    // This layout stays mounted between pages, so the menu has to be closed
    // after each visit.
    const menuOpen = ref(false)
    const closeOnEscape = (event) => {
        if (event.key === 'Escape') menuOpen.value = false
    }
    const stopListening = router.on('navigate', () => { menuOpen.value = false })
    onMounted(() => document.addEventListener('keydown', closeOnEscape))
    onBeforeUnmount(() => {
        stopListening()
        document.removeEventListener('keydown', closeOnEscape)
    })
</script>
