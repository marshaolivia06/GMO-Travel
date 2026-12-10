<script setup>
import { ref, watch } from 'vue'
import GroupTripOrderForm from './GroupTripOrderForm.vue'
import IndividualTripForm from './IndividualTripForm.vue'

const props = defineProps({
  modelValue: Boolean,
  type: String,
  loading: Boolean,
  initialData: Object,
  group: { type: Object, default: null },
  viewOnly: Boolean,
  canDecideAdvance: Boolean,
})

const emit = defineEmits(['update:modelValue', 'back', 'summary-back', 'close', 'submit', 'approve', 'reject'])

const activeForm = ref(null)

const isSummary = ref(false)

watch(() => props.modelValue, value => {
  if (value) isSummary.value = false
})
</script>

<template>
  <VDialog
    :model-value="modelValue"
    max-width="1200"
    scrollable
    @update:model-value="emit('update:modelValue', $event)"
  >
    <VCard rounded="lg">
      <VCardTitle class="d-flex align-center justify-space-between pa-5">
        <div class="d-flex align-center ga-3">
          <VBtn
            v-if="!viewOnly"
            icon="ri-arrow-left-line"
            variant="tonal"
            color="primary"
            size="small"
            :disabled="loading"
            @click="isSummary ? activeForm?.handleSummaryBack() : emit('back')"
          />
          <div class="text-h6 font-weight-bold">
            {{ isSummary ? 'Summary Travel Order' : 'Create Travel Order' }}
          </div>
        </div>
        <VBtn
          icon="ri-close-line"
          variant="text"
          @click="emit('close')"
        />
      </VCardTitle>
      <VDivider />

      <VCardText class="pa-6">
        <IndividualTripForm
          v-if="type === 'individual'"
          ref="activeForm"
          :loading="loading"
          :initial-data="initialData"
          :view-only="viewOnly"
          :can-decide-advance="canDecideAdvance"
          @cancel="emit('close')"
          @submit="emit('submit', $event)"
          @summary-change="isSummary = $event"
          @approve="emit('approve')"
          @reject="emit('reject')"
        />
        <GroupTripOrderForm
          v-else-if="type === 'group'"
          ref="activeForm"
          :loading="loading"
          :initial-data="initialData"
          :group="group"
          :view-only="viewOnly"
          :can-decide-advance="canDecideAdvance"
          @cancel="emit('close')"
          @submit="emit('submit', $event)"
          @summary-change="isSummary = $event"
          @approve="emit('approve')"
          @reject="emit('reject')"
        />
      </VCardText>
    </VCard>
  </VDialog>
</template>