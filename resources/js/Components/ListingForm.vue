<template>
    <!--
        Shared by Create and Edit. The page owns the Inertia form (useForm) and
        decides where it is sent; this component only renders the fields.
    -->
    <form class="flex flex-col gap-6" @submit.prevent="$emit('submit')">
        <Box>
            <template #header>The basics</template>
            <div class="grid grid-cols-6 gap-4">
                <fieldset class="col-span-6 sm:col-span-3">
                    <legend class="label">Listing type</legend>
                    <div class="flex gap-2">
                        <label
                            v-for="type in options.types"
                            :key="type.value"
                            class="flex-1 cursor-pointer rounded-md border p-2 text-center font-medium"
                            :class="form.listing_type === type.value
                                ? 'border-brand-600 bg-brand-50 text-brand-700 dark:border-accent-400 dark:bg-accent-400/10 dark:text-accent-300'
                                : 'border-gray-300 text-gray-500 dark:border-gray-600'"
                        >
                            <input v-model="form.listing_type" type="radio" :value="type.value" class="sr-only" />
                            {{ type.label }}
                        </label>
                    </div>
                    <div v-if="form.errors.listing_type" class="input-error">{{ form.errors.listing_type }}</div>
                </fieldset>

                <div class="col-span-6 sm:col-span-3">
                    <label class="label" for="property_type">Property type</label>
                    <select id="property_type" v-model="form.property_type" class="input">
                        <option value="" disabled>Choose a type</option>
                        <option v-for="type in options.propertyTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
                    </select>
                    <div v-if="form.errors.property_type" class="input-error">{{ form.errors.property_type }}</div>
                </div>

                <div class="col-span-6">
                    <label class="label" for="title">Title</label>
                    <input id="title" v-model="form.title" type="text" maxlength="120" class="input" placeholder="e.g. Renovated 3-bedroom terrace near LRT, Puchong" />
                    <div v-if="form.errors.title" class="input-error">{{ form.errors.title }}</div>
                </div>

                <div class="col-span-6">
                    <label class="label" for="description">Description <span class="font-normal text-gray-400">(optional)</span></label>
                    <textarea id="description" v-model="form.description" rows="5" maxlength="5000" class="input" placeholder="Condition, furnishing, tenure, nearby amenities..." />
                    <div v-if="form.errors.description" class="input-error">{{ form.errors.description }}</div>
                </div>
            </div>
        </Box>

        <Box>
            <template #header>Size</template>
            <div class="grid grid-cols-6 gap-4">
                <div class="col-span-3 sm:col-span-2">
                    <label class="label" for="beds">Bedrooms</label>
                    <input id="beds" v-model.number="form.beds" type="number" min="0" class="input" />
                    <div v-if="form.errors.beds" class="input-error">{{ form.errors.beds }}</div>
                </div>
                <div class="col-span-3 sm:col-span-2">
                    <label class="label" for="baths">Bathrooms</label>
                    <input id="baths" v-model.number="form.baths" type="number" min="0" class="input" />
                    <div v-if="form.errors.baths" class="input-error">{{ form.errors.baths }}</div>
                </div>
                <div class="col-span-6 sm:col-span-2">
                    <label class="label" for="area">Built-up (sq ft)</label>
                    <input id="area" v-model.number="form.area" type="number" min="0" class="input" />
                    <div v-if="form.errors.area" class="input-error">{{ form.errors.area }}</div>
                </div>
            </div>
        </Box>

        <Box>
            <template #header>Location</template>
            <div class="grid grid-cols-6 gap-4">
                <div class="col-span-6 sm:col-span-2">
                    <label class="label" for="street_nr">Unit / house no.</label>
                    <input id="street_nr" v-model="form.street_nr" type="text" class="input" placeholder="e.g. B-12-3 or 27A" />
                    <div v-if="form.errors.street_nr" class="input-error">{{ form.errors.street_nr }}</div>
                </div>
                <div class="col-span-6 sm:col-span-4">
                    <label class="label" for="street">Street</label>
                    <input id="street" v-model="form.street" type="text" class="input" placeholder="e.g. Jalan Telawi 3" />
                    <div v-if="form.errors.street" class="input-error">{{ form.errors.street }}</div>
                </div>
                <div class="col-span-2">
                    <label class="label" for="code">Postcode</label>
                    <input id="code" v-model="form.code" type="text" inputmode="numeric" maxlength="5" class="input" placeholder="50450" />
                    <div v-if="form.errors.code" class="input-error">{{ form.errors.code }}</div>
                </div>
                <div class="col-span-4">
                    <label class="label" for="city">Town / city</label>
                    <input id="city" v-model="form.city" type="text" class="input" placeholder="e.g. Petaling Jaya" />
                    <div v-if="form.errors.city" class="input-error">{{ form.errors.city }}</div>
                </div>
                <div class="col-span-6 sm:col-span-3">
                    <label class="label" for="state">State</label>
                    <select id="state" v-model="form.state" class="input">
                        <option value="" disabled>Choose a state</option>
                        <option v-for="state in options.states" :key="state.value" :value="state.value">{{ state.label }}</option>
                    </select>
                    <div v-if="form.errors.state" class="input-error">{{ form.errors.state }}</div>
                </div>
                <div class="col-span-6">
                    <span class="label">Map pin</span>
                    <MapPicker :form="form" />
                    <div v-if="form.errors.latitude || form.errors.longitude" class="input-error">
                        {{ form.errors.latitude || form.errors.longitude }}
                    </div>
                </div>
            </div>
        </Box>

        <Box>
            <template #header>Price</template>
            <label class="label" for="price">{{ form.listing_type === 'rent' ? 'Monthly rent (RM)' : 'Asking price (RM)' }}</label>
            <input id="price" v-model.number="form.price" type="number" min="0" class="input sm:w-1/2" />
            <div v-if="form.errors.price" class="input-error">{{ form.errors.price }}</div>
        </Box>

        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="btn-primary" :disabled="form.processing">{{ submitLabel }}</button>
            <!-- Only on the create page, which passes draft-label. -->
            <button
                v-if="draftLabel"
                type="button"
                class="rounded-md border border-brand-600 p-2 font-medium text-brand-700 disabled:opacity-50 dark:border-brand-300 dark:text-brand-300"
                :disabled="form.processing"
                @click="$emit('draft')"
            >
                {{ draftLabel }}
            </button>
        </div>
    </form>
</template>

<script setup>
    import MapPicker from '@/Components/MapPicker.vue'
    import Box from '@/Components/UI/Box.vue'
    import { useListingOptions } from '@/Composables/useListingOptions'

    defineProps({
        // An Inertia useForm() object, created by the page.
        form: Object,
        submitLabel: String,
        draftLabel: String,
    })

    defineEmits(['submit', 'draft'])

    const { options } = useListingOptions()
</script>
