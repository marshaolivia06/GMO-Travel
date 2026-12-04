<script setup>
const props = defineProps({
  at: {
    type: String,
    default: null,
  },
  by: {
    type: String,
    default: null,
  },
})

const stamped = computed(() => props.at ? formatDate(props.at) : null)
</script>

<template>
  <div
    v-if="stamped"
    class="d-flex flex-column"
  >
    <span>{{ stamped }}</span>
    <span class="text-caption text-medium-emphasis">by {{ by ?? 'System' }}</span>
  </div>

  <span
    v-else
    class="text-medium-emphasis"
  >&mdash;</span>
</template>
