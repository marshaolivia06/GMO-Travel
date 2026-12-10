<script setup>
import { reactive, ref, watch } from 'vue'
import { useMasterSkRuleStore } from '../../stores/masterSkRuleStore'
import { useConfirm } from '../../../../composables/useConfirm'
import { useToastStore } from '../../../../stores/toast'

const props = defineProps({
  rule: { type: Object, required: true },
})

const emit = defineEmits(['close'])
const { confirm } = useConfirm()
const toast = useToastStore()
const masterSkRuleStore = useMasterSkRuleStore()

const loading = ref(false)
const generalError = ref('')

const errors = reactive({
  name: '', value: '',
})

const form = reactive({
  name: '', value: '',
})

function fillForm(parameter) {
  if (!parameter) return

  form.name = parameter.name ?? ''
  form.value = parameter.value ?? ''
}

watch(() => props.rule, fillForm, { immediate: true })

function clearErrors() {
  errors.name = ''
  errors.value = ''
  generalError.value = ''
}

function handleValidationError(err) {
  const validationErrors = err?.response?.data?.errors
  if (!validationErrors) return

  errors.name = validationErrors.name?.[0] || ''
  errors.value = validationErrors.value?.[0] || ''
}

function formatNumber(value) {
  if (value === '' || value === null || value === undefined) return ''

  const number = String(value).replace(/[^\d.]/g, '')
  if (!number) return ''

  return number
}

function handleNumberInput(event) {
  form.value = event.target.value.replace(/[^\d.]/g, '')
}

async function submitParameter() {
  if (loading.value) return

  clearErrors()

  if (!form.name) { errors.name = 'Parameter is required.' 

    return }
  if (form.value === '' || form.value === null) { errors.value = 'Value is required.' 

    return }

  const confirmed = await confirm({ title: 'Update Rule', text: `Are you sure you want to save changes to "${props.rule.name}"?` })
  if (!confirmed) return

  loading.value = true

  try {
    await masterSkRuleStore.editMasterSkRule(props.rule.id, {
      key: props.rule.key,
      name: form.name,
      value: Number(form.value),
      unit: props.rule.unit,
      description: props.rule.description,
      is_active: props.rule.is_active,
    })

    toast.success('Rule has been updated successfully.')
    emit('close')
  } catch (err) {
    handleValidationError(err)
    generalError.value = err.response?.data?.message || err.message || 'Failed to update rule.'
  } finally {
    loading.value = false
  }
}

function close() {
  if (!loading.value) emit('close')
}
</script>

<template>
  <VDialog
    model-value
    max-width="520"
    scrollable
    persistent
  >
    <VCard
      rounded="lg"
      class="d-flex flex-column"
    >
      <div
        class="d-flex align-center justify-space-between px-5 bg-primary rounded-t-lg flex-shrink-0"
        style="height: 60px"
      >
        <span class="text-title-large font-weight-bold text-white">Edit Rule</span>
        <VBtn
          icon="ri-close-line"
          variant="text"
          color="white"
          density="comfortable"
          @click="close"
        />
      </div>

      <VForm
        class="d-flex flex-column"
        style="min-height: 0; flex: 1 1 auto"
        @submit.prevent="submitParameter"
      >
        <VCardText
          class="pa-5"
          style="overflow-y: auto; flex: 1 1 auto"
        >
          <VAlert
            v-if="generalError"
            type="error"
            class="mb-4"
          >
            {{ generalError }}
          </VAlert>

          <VRow dense>
            <VCol cols="12">
              <label class="text-body-medium font-weight-600 d-block mb-1">Parameter</label>
              <VTextField
                v-model="form.name"
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                :disabled="loading"
                :error-messages="errors.name ? [errors.name] : []"
              />
            </VCol>
            <VCol cols="12">
              <label class="text-body-medium font-weight-600 d-block mb-1">Value</label>
              <VTextField
                :model-value="formatNumber(form.value)"
                placeholder="0"
                type="text"
                inputmode="decimal"
                hide-details="auto"
                class="text-right-input"
                :disabled="loading"
                :error-messages="errors.value ? [errors.value] : []"
                @input="handleNumberInput"
              >
                <template #append-inner>
                  <span class="text-medium-emphasis">{{ props.rule.unit === 'persen' ? '%' : props.rule.unit }}</span>
                </template>
              </VTextField>
            </VCol>
          </VRow>
        </VCardText>

        <VDivider class="flex-shrink-0" />
        <VCardActions class="pa-5 flex-shrink-0">
          <VSpacer />
          <VBtn
            variant="tonal"
            :disabled="loading"
            @click="close"
          >
            Close
          </VBtn>
          <VBtn
            type="submit"
            color="primary"
            variant="flat"
            :loading="loading"
          >
            Save
          </VBtn>
        </VCardActions>
      </VForm>
    </VCard>
  </VDialog>
</template>

<style scoped>
.text-right-input :deep(input) {
  text-align: right;
}
</style>
