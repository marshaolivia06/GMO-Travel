<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useMasterOtherLimitStore } from '../../stores/masterOtherLimitStore'
import { useMasterRegionStore } from '../../../master-region/stores/masterRegionStore'
import { useConfirm } from '../../../../composables/useConfirm'
import { useToastStore } from '../../../../stores/toast'

const props = defineProps({
  limit: { type: Object, required: true },
  itemFilter: { type: String, default: null },
})

const emit = defineEmits(['close'])
const { confirm } = useConfirm()
const toast = useToastStore()
const masterOtherLimitStore = useMasterOtherLimitStore()
const masterRegionStore = useMasterRegionStore()

const loading = ref(false)
const generalError = ref('')

const currencyOptions = ['IDR', 'USD', 'SGD', 'EUR']

const basisOptions = [
  { title: 'Fixed Entitlement', value: 'fixed_entitlement' },
  { title: 'Actual Bill', value: 'actual_bill' },
  { title: 'Receipt Required', value: 'receipt_required' },
  { title: 'Manual Estimate', value: 'manual_estimate' },
]

// Scope umum + kode region dari Master Region (DN ikut dari Master Region)
const scopeOptions = computed(() => [
  { title: 'ALL (semua region)', value: 'ALL' },
  { title: 'LN (luar negeri - semua)', value: 'LN' },
  ...masterRegionStore.masterRegions.map(region => ({ title: `${region.code} - ${region.name}`, value: region.code })),
])

const errors = reactive({
  item_code: '', item_name: '', region_scope: '', currency: '', per_day: '', max_per_trip: '', basis: '',
})

const form = reactive({
  item_code: '', item_name: '', region_scope: null, currency: null,
  per_day: '', max_per_trip: '', basis: null, notes: '', effective_date: '', is_active: true,
})

// API bisa mengirim angka sebagai "15000.00"; simpan 2 desimal agar tampil sama seperti di index (25.00)
function toNumberString(value) {
  if (value === null || value === undefined || value === '') return ''
  const number = Number(value)
  
  return isNaN(number) ? '' : number.toFixed(2)
}

// "2026-01-01" atau "2026-01-01T00:00:00.000000Z" -> "2026-01-01"
function toDateInput(value) {
  return value ? String(value).slice(0, 10) : ''
}

function fillForm(limit) {
  if (!limit) return

  Object.assign(form, {
    item_code: limit.item_code ?? '',
    item_name: limit.item_name ?? '',
    region_scope: limit.region_scope ?? null,
    currency: limit.currency ?? null,
    per_day: toNumberString(limit.per_day),
    max_per_trip: toNumberString(limit.max_per_trip),
    basis: limit.basis ?? null,
    notes: limit.notes ?? '',
    effective_date: toDateInput(limit.effective_date),
    is_active: limit.is_active ?? true,
  })
}

watch(() => props.limit, fillForm, { immediate: true })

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

  const raw = String(value).replace(/[^\d.]/g, '')
  if (!raw || raw === '.') return ''

  const [intPart, decPart] = raw.split('.')
  const formattedInt = Number(intPart || 0).toLocaleString('en-US')

  return decPart === undefined ? formattedInt : `${formattedInt}.${decPart}`
}

function handleNumberInput(field, event) {
  form[field] = event.target.value.replace(/[^\d.]/g, '')
}

// Normalisasi ke 2 desimal saat keluar dari input (25 -> 25.00)
function handleNumberBlur(field) {
  if (form[field] === '' || form[field] === null || form[field] === undefined) return

  const number = Number(form[field])
  if (isNaN(number)) return

  form[field] = number.toFixed(2)
}

async function submitLimit() {
  if (loading.value) return

  clearErrors()

  if (!form.item_name) { errors.item_name = 'Item is required.' 

    return }
  if (!form.region_scope) { errors.region_scope = 'Region is required.' 

    return }
  if (!form.basis) { errors.basis = 'Basis is required.' 

    return }
  if (form.per_day !== '' && !form.currency) { errors.currency = 'Currency is required when per day is filled.' 

    return }
  if (form.max_per_trip !== '' && form.per_day === '') { errors.per_day = 'Per day is required when max per trip is filled.' 

    return }

  const confirmed = await confirm({ title: 'Update Other Limit', text: 'Are you sure you want to save changes to this other limit?' })
  if (!confirmed) return

  loading.value = true

  try {
    await masterOtherLimitStore.editMasterOtherLimit(props.limit.id, {
      item_code: form.item_code,
      item_name: form.item_name,
      region_scope: form.region_scope,
      currency: form.per_day !== '' || form.max_per_trip !== '' ? form.currency : null,
      per_day: form.per_day === '' ? null : Number(form.per_day),
      max_per_trip: form.max_per_trip === '' ? null : Number(form.max_per_trip),
      basis: form.basis,
      notes: form.notes || null,
      effective_date: form.effective_date || null,
      is_active: form.is_active,
    }, props.itemFilter)

    toast.success('Other limit has been updated successfully.')
    emit('close')
  } catch (err) {
    handleValidationError(err)
    generalError.value = err.response?.data?.message || err.message || 'Failed to update other limit.'
  } finally {
    loading.value = false
  }
}

function close() {
  if (!loading.value) emit('close')
}

onMounted(() => {
  masterRegionStore.fetchMasterRegions()
})
</script>

<template>
  <VDialog
    model-value
    max-width="820"
    scrollable
    persistent
  >
    <VCard
      rounded="lg"
      class="d-flex flex-column"
      style="max-height: 90vh"
    >
      <div
        class="d-flex align-center justify-space-between px-5 bg-primary rounded-t-lg flex-shrink-0"
        style="height: 60px"
      >
        <span class="text-title-large font-weight-bold text-white">Edit Other Limit</span>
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
        @submit.prevent="submitLimit"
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
            <VCol
              cols="12"
              sm="6"
            >
              <label class="text-body-medium font-weight-600 d-block mb-1">Item</label>
              <VTextField
                v-model="form.item_name"
                placeholder="e.g. Laundry"
                hide-details="auto"
                :disabled="loading"
                :error-messages="errors.item_name ? [errors.item_name] : []"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <label class="text-body-medium font-weight-600 d-block mb-1">Region</label>
              <VSelect
                v-model="form.region_scope"
                :items="scopeOptions"
                placeholder="Select region"
                hide-details="auto"
                :disabled="loading"
                :error-messages="errors.region_scope ? [errors.region_scope] : []"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <label class="text-body-medium font-weight-600 d-block mb-1">Basis</label>
              <VSelect
                v-model="form.basis"
                :items="basisOptions"
                item-title="title"
                item-value="value"
                placeholder="Select basis"
                hide-details="auto"
                :disabled="loading"
                :error-messages="errors.basis ? [errors.basis] : []"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <label class="text-body-medium font-weight-600 d-block mb-1">Currency</label>
              <VSelect
                v-model="form.currency"
                :items="currencyOptions"
                placeholder="Select currency"
                clearable
                hide-details="auto"
                :disabled="loading"
                :error-messages="errors.currency ? [errors.currency] : []"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <label class="text-body-medium font-weight-600 d-block mb-1">Per Day (optional)</label>
              <VTextField
                :model-value="formatNumber(form.per_day)"
                placeholder="0"
                type="text"
                inputmode="decimal"
                hide-details="auto"
                class="text-right-input"
                :disabled="loading"
                :error-messages="errors.per_day ? [errors.per_day] : []"
                @input="e => handleNumberInput('per_day', e)"
                @blur="handleNumberBlur('per_day')"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <label class="text-body-medium font-weight-600 d-block mb-1">Max / Trip (optional)</label>
              <VTextField
                :model-value="formatNumber(form.max_per_trip)"
                placeholder="0"
                type="text"
                inputmode="decimal"
                hide-details="auto"
                class="text-right-input"
                :disabled="loading"
                :error-messages="errors.max_per_trip ? [errors.max_per_trip] : []"
                @input="e => handleNumberInput('max_per_trip', e)"
                @blur="handleNumberBlur('max_per_trip')"
              />
            </VCol>
            <VCol cols="12">
              <label class="text-body-medium font-weight-600 d-block mb-1">Notes (optional)</label>
              <VTextarea
                v-model="form.notes"
                placeholder="Notes"
                rows="3"
                hide-details="auto"
                :disabled="loading"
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
