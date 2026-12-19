<template>
    <!-- Shared look of the Privacy and Terms pages. -->
    <Head :title="title" />
    <article class="mx-auto max-w-2xl">
        <h1 class="mb-1 text-2xl font-bold">{{ title }}</h1>
        <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">Last updated {{ updated }}</p>
        <section v-for="section in sections" :key="section.heading" class="mb-6">
            <h2 class="mb-2 text-lg font-semibold">{{ section.heading }}</h2>
            <p v-if="section.text">{{ section.text }}</p>
            <ul v-if="section.points" class="ml-5 list-disc space-y-1">
                <li v-for="point in section.points" :key="point">{{ point }}</li>
            </ul>
        </section>
        <p>
            Questions, or want your data corrected or removed?
            <Link :href="route('contact.create')" class="text-brand-600 underline underline-offset-4 dark:text-brand-300">Contact us</Link>.
        </p>
    </article>
</template>

<script setup>
    import { Head, Link } from '@inertiajs/vue3'

    defineProps({
        title: String,
        updated: String,
        // [{ heading, text?, points?: [] }]
        sections: Array,
    })
</script>
