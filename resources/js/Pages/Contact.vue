<template>
    <Head title="Contact us" />
    <div class="mx-auto max-w-xl">
        <h1 class="mb-1 text-2xl font-bold">Contact us</h1>
        <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
            Questions about your account or a listing that was taken down? Send us a message and we'll reply by email.
            To ask about a property, use the form on its page instead: that goes straight to the owner.
        </p>

        <Box>
            <form class="flex flex-col gap-4" @submit.prevent="send">
                <div>
                    <label for="contact-name" class="label">Name</label>
                    <input id="contact-name" v-model="form.name" type="text" maxlength="255" autocomplete="name" class="input" required />
                    <div v-if="form.errors.name" class="input-error">{{ form.errors.name }}</div>
                </div>
                <div>
                    <label for="contact-email" class="label">Email</label>
                    <input id="contact-email" v-model="form.email" type="email" maxlength="255" autocomplete="email" class="input" required />
                    <div v-if="form.errors.email" class="input-error">{{ form.errors.email }}</div>
                </div>
                <div>
                    <label for="contact-message" class="label">Message</label>
                    <textarea id="contact-message" v-model="form.message" rows="6" minlength="10" maxlength="2000" class="input" required />
                    <div v-if="form.errors.message" class="input-error">{{ form.errors.message }}</div>
                </div>
                <div>
                    <button type="submit" class="btn-primary disabled:opacity-50" :disabled="form.processing">Send message</button>
                </div>
            </form>
        </Box>
    </div>
</template>

<script setup>
    import { Head, useForm, usePage } from '@inertiajs/vue3'
    import Box from '@/Components/UI/Box.vue'

    // Filled in for logged-in users, who can still change it.
    const user = usePage().props.auth.user

    const form = useForm({
        name: user?.name ?? '',
        email: user?.email ?? '',
        message: '',
    })

    const send = () => form.post(route('contact.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset('message'),
    })
</script>
