<template>
    <div v-if="visible.length" class="mb-4 flex flex-col gap-2">
        <div
            v-for="message in visible"
            :key="message.type"
            :role="message.type === 'error' ? 'alert' : 'status'"
            class="flex items-start justify-between gap-4 border rounded-md shadow-sm p-2"
            :class="styles[message.type]"
        >
            <span>{{ message.text }}</span>
            <button type="button" class="px-1 opacity-60 hover:opacity-100" aria-label="Dismiss" @click="dismissed.add(message.type)">
                &times;
            </button>
        </div>
    </div>
</template>

<script setup>
    import { usePage } from '@inertiajs/vue3'
    import { computed, reactive, watch } from 'vue'

    const page = usePage()

    const styles = {
        success: 'border-green-200 dark:border-green-800 bg-green-50 dark:bg-green-900',
        error: 'border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900 text-red-800 dark:text-red-200',
    }

    // Messages the user closed. Every Inertia visit sends a fresh "flash"
    // object, so the set is cleared and new messages show up again.
    const dismissed = reactive(new Set())
    watch(() => page.props.flash, () => dismissed.clear())

    const visible = computed(() => ['error', 'success']
        .filter((type) => page.props.flash[type] && !dismissed.has(type))
        .map((type) => ({ type, text: page.props.flash[type] })))
</script>
