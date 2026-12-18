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
                Current images ({{ listing.images.length }})
            </template>
            <div v-if="listing.images.length" class="mt-2 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                <div v-for="image in listing.images" :key="image.id" class="flex flex-col gap-2">
                    <img :src="image.src" alt="" class="w-full aspect-[4/3] object-cover rounded-md" />
                    <Link
                        :href="route('listing.image.destroy', [listing.id, image.id])"
                        method="delete"
                        as="button"
                        preserve-scroll
                        class="text-sm text-red-600 dark:text-red-400 self-start"
                    >
                        Delete
                    </Link>
                </div>
            </div>
            <div v-else class="mt-2 text-gray-500">No images yet.</div>
        </Box>
    </div>
</template>

<script setup>
    import { Link, useForm } from '@inertiajs/vue3'
    import { computed, ref } from 'vue'
    import Box from '@/Components/UI/Box.vue'

    const props = defineProps({
        listing: Object,
    })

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
