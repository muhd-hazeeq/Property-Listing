<template>
    <Head title="New listing" />
    <h1 class="mb-4 text-2xl font-bold">List your property</h1>
    <ListingForm :form="form" submit-label="Publish listing" @submit="create" />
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
  })
  const create = () => form.post(route('listing.store'))
</script>
