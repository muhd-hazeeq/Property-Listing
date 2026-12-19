<template>
    <div class="flex flex-col gap-4">
        <div>
            <Link :href="route('listing.show', listing.id)" class="text-sm text-gray-500 dark:text-gray-400">
                &larr; Back to listing
            </Link>
        </div>

        <Box>
            <template #header>
                Upload images
            </template>
            <form @submit.prevent="upload" class="flex flex-col gap-3">
                <input
                    ref="fileInput"
                    type="file"
                    multiple
                    accept="image/jpeg,image/png,image/webp"
                    class="input"
                    @input="form.images = Array.from($event.target.files)"
                />
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    JPG, PNG or WebP, up to 5 MB each, 10 at a time.
                    Hidden details such as where a photo was taken are removed.
                </p>

                <div v-for="error in imageErrors" :key="error" class="input-error">
                    {{ error }}
                </div>

                <progress v-if="form.progress" :value="form.progress.percentage" max="100" class="w-full">
                    {{ form.progress.percentage }}%
                </progress>

                <div class="flex items-center gap-4">
                    <button type="submit" class="btn-primary disabled:opacity-50" :disabled="!form.images.length || form.processing">
                        Upload
                    </button>
                    <span v-if="form.images.length" class="text-sm text-gray-500 dark:text-gray-400">
                        {{ form.images.length }} file(s) selected
                    </span>
                </div>
            </form>
        </Box>

        <Box>
            <template #header>
                Photos ({{ photos.length }})
            </template>
            <p v-if="photos.length > 1" class="text-sm text-gray-500 dark:text-gray-400">
                The first photo is the cover, shown on listing cards. Use the arrows to change the order.
            </p>
            <ol v-if="photos.length" class="mt-2 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                <li v-for="(image, index) in photos" :key="image.id" class="flex flex-col gap-2">
                    <div class="relative">
                        <img :src="image.card_src" :alt="`Photo ${index + 1}`" class="w-full aspect-[4/3] object-cover rounded-md" />
                        <span
                            v-if="index === 0"
                            class="absolute left-2 top-2 rounded bg-accent-400 px-2 py-0.5 text-xs font-semibold text-brand-950"
                        >
                            Cover
                        </span>
                    </div>
                    <div class="flex items-center gap-1 text-sm">
                        <button
                            type="button"
                            class="rounded border border-gray-300 px-2 disabled:opacity-30 dark:border-gray-600"
                            :disabled="index === 0 || saving"
                            :aria-label="`Move photo ${index + 1} earlier`"
                            @click="move(index, index - 1)"
                        >&larr;</button>
                        <button
                            type="button"
                            class="rounded border border-gray-300 px-2 disabled:opacity-30 dark:border-gray-600"
                            :disabled="index === photos.length - 1 || saving"
                            :aria-label="`Move photo ${index + 1} later`"
                            @click="move(index, index + 1)"
                        >&rarr;</button>
                        <button
                            v-if="index > 0"
                            type="button"
                            class="ml-1 text-brand-600 disabled:opacity-50 dark:text-brand-300"
                            :disabled="saving"
                            @click="move(index, 0)"
                        >Make cover</button>
                        <Link
                            :href="route('listing.image.destroy', [listing.id, image.id])"
                            method="delete"
                            as="button"
                            preserve-scroll
                            class="ml-auto text-red-600 dark:text-red-400"
                        >
                            Delete
                        </Link>
                    </div>
                </li>
            </ol>
            <div v-else class="mt-2 text-gray-500">No photos yet.</div>
        </Box>
    </div>
</template>

<script setup>
    import { Link, router, useForm } from '@inertiajs/vue3'
    import { computed, ref, watch } from 'vue'
    import Box from '@/Components/UI/Box.vue'

    const props = defineProps({
        listing: Object,
    })

    // A local copy of the photo list, so a move shows instantly; it's
    // replaced by the server's list whenever the page props change.
    const photos = ref([...props.listing.images])
    watch(() => props.listing.images, (images) => { photos.value = [...images] })

    const saving = ref(false)

    // Move one photo to a new place and save the whole order.
    const move = (from, to) => {
        const previous = [...photos.value]
        const [photo] = photos.value.splice(from, 1)
        photos.value.splice(to, 0, photo)

        router.put(
            route('listing.image.reorder', props.listing.id),
            { order: photos.value.map((image) => image.id) },
            {
                preserveScroll: true,
                onStart: () => { saving.value = true },
                onFinish: () => { saving.value = false },
                // If saving failed, put the photos back as they were.
                onError: () => { photos.value = previous },
            },
        )
    }

    const fileInput = ref(null)
    const form = useForm({
        images: [],
    })

    // Laravel reports errors per file ("images.0", "images.1", ...) plus
    // "images" for the whole list, so collect all of them.
    const imageErrors = computed(() =>
        Object.entries(form.errors)
            .filter(([key]) => key === 'images' || key.startsWith('images.'))
            .map(([, message]) => message),
    )

    // Inertia sends the request as multipart/form-data because it contains
    // files, which is what Laravel needs to receive uploads.
    const upload = () => form.post(route('listing.image.store', props.listing.id), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset()
            fileInput.value.value = ''
        },
    })
</script>
