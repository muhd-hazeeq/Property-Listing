<template>
    <span>{{ formattedPrice }}<span v-if="perMonth" class="text-[0.6em] font-normal text-gray-500 dark:text-gray-400">&nbsp;/month</span></span>
</template>

<script setup>
  import {computed} from 'vue'
  const props = defineProps({
    price: [Number, String],
    // Rent is shown as a monthly amount.
    perMonth: Boolean,
  })
  const formattedPrice = computed(
    () => Number(props.price).toLocaleString('en-MY', {
      style: 'currency',
      currency: 'MYR',
      maximumFractionDigits: 0,
    }),
  )
</script>
