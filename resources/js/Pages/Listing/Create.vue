<template>
    <Head title="New listing" />
    <h1 class="mb-4 text-2xl font-bold">List your property</h1>
    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
        Not ready yet? Save it as a draft: only you can see it until you publish it.
    </p>
    <ListingForm :form="form" submit-label="Publish listing" draft-label="Save as draft" @submit="save(true)" @draft="save(false)" />
</template>

<script setup>
  import { Head, useForm } from '@inertiajs/vue3'
  import ListingForm from '@/Components/ListingForm.vue'

  const form = useForm({
    listing_type: 'sale',
    property_type: '',
    title: '',
    description: '',
    beds: null,
    baths: null,
    area: null,
    street_nr: '',
    street: '',
    code: '',
    city: '',
    state: '',
    price: null,
    latitude: null,
    longitude: null,
  })
  // transform() adds "publish" to what is sent, without making it a form field.
  const save = (publish) => form
    .transform((data) => ({ ...data, publish }))
    .post(route('listing.store'))
</script>
