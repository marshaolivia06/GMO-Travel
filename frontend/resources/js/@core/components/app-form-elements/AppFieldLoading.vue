<script setup>
defineProps({
  active: { type: Boolean, default: false },
  text: { type: String, required: true },
})
</script>

<template>
  <VExpandTransition>
    <div
      v-if="active"
      class="d-flex align-center gap-x-2 text-body-2 text-medium-emphasis mt-2"
      role="status"
    >
      <VProgressCircular
        indeterminate
        size="16"
        width="2"
      />
      {{ text }}
    </div>
  </VExpandTransition>
</template>
