<template>
    <div class="border border-gray-200 dark:border-gray-800 rounded-md p-4 shadow-sm bg-white dark:bg-gray-900 dark:text-gray-300">
      <div v-if="$slots.header" class="mb-2 text-gray-500 font-medium">
        <slot name="header" />
      </div>
      <slot />
    </div>
</template>
