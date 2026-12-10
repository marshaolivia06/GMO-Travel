<script setup>
import { ref, watch } from 'vue'

const props = defineProps({
  modelValue: Boolean,
  meta: { type: Object, required: true },
})

const emit = defineEmits(['update:modelValue', 'submit'])
const text = ref('')
const evidence = ref(null)
const error = ref('')
const fileError = ref('')
const isCancellation = () => props.meta.action === 'cancelled'
const requiresEvidence = () => props.meta.requireEvidence === true

watch(() => props.modelValue, open => {
  if (open) {
    text.value = ''
    evidence.value = null
    error.value = ''
    fileError.value = ''
  }
})

function setEvidenceFile(event) {
  evidence.value = event.target.files?.[0] ?? null
  fileError.value = ''
}

function submit() {
  const remark = text.value.trim()
  const action = props.meta.action

  if (action !== 'approved' && !remark) {
    error.value = 'Please fill in this field.'
    
    return
  }

  if (requiresEvidence() && !evidence.value) {
    fileError.value = 'Please upload supporting evidence.'
    
    return
  }

  emit('submit', {
    text: remark,
    evidence: requiresEvidence() ? evidence.value : null,
  })
}
</script>

<template>
  <VDialog
    :model-value="modelValue"
    max-width="440"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <VCard rounded="lg">
      <VCardTitle class="px-3 py-3 text-subtitle-1 font-weight-bold">
        {{ meta.title }}
      </VCardTitle>
      <VDivider />
      <VCardText class="px-5 py-4">
        <div class="text-body-2 text-medium-emphasis mb-2 d-flex align-center ga-1">
          <span>{{ meta.label || 'Remark' }}</span>
          <VTooltip
            v-if="meta.info"
            location="top"
            max-width="280"
          >
            <template #activator="{ props: tooltipProps }">
              <VIcon
                v-bind="tooltipProps"
                icon="ri-information-line"
                size="14"
                class="cursor-pointer"
              />
            </template>
            <span>{{ meta.info }}</span>
          </VTooltip>
        </div>
        <VTextarea
          v-model="text"
          :placeholder="meta.placeholder || 'Enter remark'"
          variant="outlined"
          rows="3"
          auto-grow
          :error-messages="error"
          @update:model-value="error = ''"
        />
        <template v-if="requiresEvidence()">
          <div class="text-caption font-weight-medium mb-1 mt-0">
            Upload Evidence <span class="text-error" />
          </div>
          <div
            class="d-flex align-center w-100"
            style="background:rgb(var(--v-theme-surface));border:1px solid rgba(var(--v-border-color),var(--v-border-opacity));border-radius:8px;padding:8px 10px;min-height:48px"
          >
            <input
              type="file"
              accept=".pdf,.jpg,.jpeg,.png"
              class="w-100"
              style="font-size:13px;border:0;background:transparent;outline:none"
              @change="setEvidenceFile"
            >
          </div>
          <div
            v-if="fileError"
            class="text-caption text-error mt-1"
          >
            {{ fileError }}
          </div>
        </template>
      </VCardText>
      <VCardActions class="px-5 pb-3 pt-0 justify-end ga-2">
        <VBtn
          variant="tonal"
          color="secondary"
          @click="emit('update:modelValue', false)"
        >
          Cancel
        </VBtn>
        <VBtn
          variant="flat"
          :color="meta.color"
          @click="submit"
        >
          {{ meta.button }}
        </VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>