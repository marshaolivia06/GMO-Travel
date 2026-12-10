<script setup>
import { reactive, ref } from 'vue'
import { useMasterSkRuleStore } from '../../stores/masterSkRuleStore'
import { useConfirm } from '../../../../composables/useConfirm'
import { useToastStore } from '../../../../stores/toast'

const emit = defineEmits(['close'])
const { confirm } = useConfirm()
const toast = useToastStore()
const masterSkRuleStore = useMasterSkRuleStore()

const loading = ref(false)
const generalError = ref('')

const unitOptions = ['hari', 'persen', 'jam', 'IDR', 'kali']

const errors = reactive({
  name: '', value: '', unit: '',
})

const form = reactive({
  name: '', value: '', unit: null,
})

// "Maks hari biaya harian" -> "maks_hari_biaya_harian"
function slugify(name) {
  let slug = name
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '_')

  while (slug.startsWith('_'))
    slug = slug.slice(1)

  while (slug.endsWith('_'))
    slug = slug.slice(0, -1)

  return slug
}

function clearErrors() {
  Object.keys(errors).forEach(k => { errors[k] = '' })
  generalError.value = ''
}

function handleValidationError(err) {
  const validationErrors = err?.response?.data?.errors
  if (!validationErrors) return

  Object.keys(errors).forEach(k => { errors[k] = validationErrors[k]?.[0] || '' })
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

  if (!form.name) { errors.name = 'Rule is required.' 

    return }
  if (form.value === '' || form.value === null) { errors.value = 'Value is required.' 

    return }
  if (!form.unit) { errors.unit = 'Unit is required.' 

    return }

  const confirmed = await confirm({ title: 'Add Rule', text: 'Are you sure you want to add this rule?' })
  if (!confirmed) return

  loading.value = true

  try {
    await masterSkRuleStore.addMasterSkRule({
      key: slugify(form.name),
      name: form.name,
      value: Number(form.value),
      unit: form.unit,
      description: null,
      is_active: true,
    })

    toast.success('Rule has been added successfully.')
    emit('close')
  } catch (err) {
    handleValidationError(err)
    generalError.value = err.response?.data?.message || err.message || 'Failed to create rule.'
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
        <span class="text-title-large font-weight-bold text-white">Add Rule</span>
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
                placeholder="e.g. Maks hari biaya harian"
                hide-details="auto"
                :disabled="loading"
                :error-messages="errors.name ? [errors.name] : []"
              />
            </VCol>
            <VCol
              cols="12"
              sm="8"
            >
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
              />
            </VCol>
            <VCol
              cols="12"
              sm="4"
            >
              <label class="text-body-medium font-weight-600 d-block mb-1">Unit</label>
              <VSelect
                v-model="form.unit"
                :items="unitOptions"
                placeholder="Unit"
                hide-details="auto"
                :disabled="loading"
                :error-messages="errors.unit ? [errors.unit] : []"
              />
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
            Add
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
