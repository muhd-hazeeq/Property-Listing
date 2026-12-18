<template>
    <div>
      <span class="font-bold">{{ listing.beds }}</span> bed <span class="text-gray-400">&middot; </span>
      <span class="font-bold">{{ listing.baths }}</span> bath <span class="text-gray-400">&middot; </span>
      <span class="font-bold">{{ Number(listing.area).toLocaleString('en-MY') }}</span> sq ft
    </div>
</template>

<script setup>
  defineProps({
    listing: Object,
  })
</script>
