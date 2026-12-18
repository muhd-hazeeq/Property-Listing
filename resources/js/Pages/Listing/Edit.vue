<template>
    <Head title="Edit listing" />
    <h1 class="mb-4 text-2xl font-bold">Edit listing</h1>
    <ListingForm :form="form" submit-label="Save changes" @submit="update" />
</template>

<script setup>
  import { Head, useForm } from '@inertiajs/vue3'
  import ListingForm from '@/Components/ListingForm.vue'

  const props = defineProps({
    listing: Object
  });
  const form = useForm({
    listing_type: props.listing.listing_type,
    property_type: props.listing.property_type,
    title: props.listing.title ?? '',
    description: props.listing.description ?? '',
    beds: props.listing.beds,
    baths: props.listing.baths,
    area: props.listing.area,
    street_nr: props.listing.street_nr,
    street: props.listing.street,
    code: props.listing.code,
    city: props.listing.city,
    // Older listings may not have a state yet.
    state: props.listing.state ?? '',
    price: props.listing.price,
    latitude: props.listing.latitude,
    longitude: props.listing.longitude,
  })
  const update = () => form.put(route('listing.update', props.listing.id))
</script>
