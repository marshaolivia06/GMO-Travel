<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { createMasterEmployee } from '../../services/masterEmployeeService'
import { useConfirm } from '../../../../composables/useConfirm'
import { useToastStore } from '../../../../stores/toast'

const props = defineProps({
  userOptions: { type: Array, default: () => [] },
})

const emit = defineEmits(['close'])
const { confirm } = useConfirm()
const toast = useToastStore()

const loading = ref(false)
const generalError = ref('')

const errors = reactive({ user: '', grade: '', dateOfJoin: '' })

const form = reactive({
  userId: null,
  grade: null,
  pointOfHire: '',
  hireRegion: null,
  dateOfJoin: '',
  officeLocation: '',
  bankName: '',
  bankAccountNumber: '',
  annualTicketEligible: false,
})

const userItems = computed(() => props.userOptions.map(user => ({ ...user, title: user.name })))

const officeLocations = ['Batam', 'Jakarta', 'Singapore']

function normalizeDate(value) {
  if (!value) return ''
  const text = String(value)
  if (/^\d{4}-\d{2}-\d{2}$/.test(text)) return text
  const date = new Date(text)
  
  return isNaN(date.getTime()) ? '' : `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}

function clearErrors() {
  Object.keys(errors).forEach(key => { errors[key] = '' })
  generalError.value = ''
}

// Error date of join hilang segera setelah field terisi atau entitlement dimatikan
watch(() => [form.annualTicketEligible, form.dateOfJoin], () => {
  if (errors.dateOfJoin && (form.dateOfJoin || !form.annualTicketEligible)) errors.dateOfJoin = ''
})

function validate() {
  clearErrors()
  let valid = true
  if (!form.userId) { errors.user = 'Select an employee.'; valid = false }
  if (form.grade !== null && form.grade !== '' && (Number(form.grade) < 1 || Number(form.grade) > 255 || isNaN(Number(form.grade)))) { errors.grade = 'Grade must be between 1 and 255.'; valid = false }
  if (form.annualTicketEligible && !form.dateOfJoin) { errors.dateOfJoin = 'Date of join is required for Annual Ticket entitlement.'; valid = false }
  if (form.dateOfJoin && !normalizeDate(form.dateOfJoin)) { errors.dateOfJoin = 'Invalid date.'; valid = false }
  
  return valid
}

async function submitAddEmployee() {
  if (loading.value || !validate()) return

  const confirmed = await confirm({ title: 'Add Employee', text: 'Are you sure you want to add this employee?' })
  if (!confirmed) return

  loading.value = true

  try {
    await createMasterEmployee({
      user_id: form.userId,
      grade: form.grade === '' ? null : form.grade,
      point_of_hire: form.pointOfHire || null,
      hire_region: form.hireRegion || null,
      date_of_join: form.dateOfJoin || null,
      office_location: form.officeLocation || null,
      bank_name: form.bankName || null,
      bank_account_number: form.bankAccountNumber || null,
      annual_ticket_eligible: form.annualTicketEligible === true,
    })

    toast.success('Employee has been added successfully.')
    emit('close')
  } catch (err) {
    generalError.value = err.response?.data?.message || err.message || 'Failed to add employee.'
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
        <span class="text-title-large font-weight-bold text-white">Add Employee</span>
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
        @submit.prevent="submitAddEmployee"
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
              <label class="text-body-medium font-weight-600 d-block mb-1">Employee</label>
              <VAutocomplete
                v-model="form.userId"
                :items="userItems"
                item-title="title"
                item-value="id"
                placeholder="Select employee"
                hide-details="auto"
                :disabled="loading"
                :error-messages="errors.user ? [errors.user] : []"
              />
            </VCol>
            <VCol cols="12">
              <label class="text-body-medium font-weight-600 d-block mb-1">Grade</label>
              <VTextField
                v-model.number="form.grade"
                type="number"
                placeholder="Enter grade"
                hide-details="auto"
                :disabled="loading"
                :error-messages="errors.grade ? [errors.grade] : []"
              />
            </VCol>
            <VCol cols="12">
              <label class="text-body-medium font-weight-600 d-block mb-1">Point of Hire</label>
              <VTextField
                v-model="form.pointOfHire"
                placeholder="Enter city name"
                hide-details="auto"
                :disabled="loading"
              />
              <div class="d-flex align-center ga-6">
                <VCheckbox
                  :model-value="form.hireRegion === 'singapore'"
                  label="Singapore"
                  hide-details
                  density="comfortable"
                  :disabled="loading"
                  @update:model-value="value => (form.hireRegion = value ? 'singapore' : null)"
                />
                <VCheckbox
                  :model-value="form.hireRegion === 'overseas'"
                  label="Overseas"
                  hide-details
                  density="comfortable"
                  :disabled="loading"
                  @update:model-value="value => (form.hireRegion = value ? 'overseas' : null)"
                />
                <span class="text-caption text-medium-emphasis">Leave blank if Domestic</span>
              </div>
            </VCol>
            <VCol cols="12">
              <label class="text-body-medium font-weight-600 d-block mb-1">Date of Join</label>
              <VTextField
                v-model="form.dateOfJoin"
                type="date"
                hide-details="auto"
                :disabled="loading"
                :error-messages="errors.dateOfJoin ? [errors.dateOfJoin] : []"
              />
            </VCol>
            <VCol cols="12">
              <label class="text-body-medium font-weight-600 d-block mb-1">Office Location</label>
              <VSelect
                v-model="form.officeLocation"
                :items="officeLocations"
                placeholder="Select office location"
                hide-details="auto"
                clearable
                :disabled="loading"
              />
            </VCol>
            <VCol cols="12">
              <label class="text-body-medium font-weight-600 d-block mb-1">Bank Name</label>
              <VTextField
                v-model="form.bankName"
                placeholder="Enter bank name"
                hide-details="auto"
                :disabled="loading"
              />
            </VCol>
            <VCol cols="12">
              <label class="text-body-medium font-weight-600 d-block mb-1">Account Number</label>
              <VTextField
                v-model="form.bankAccountNumber"
                placeholder="Enter account number"
                hide-details="auto"
                :disabled="loading"
              />
            </VCol>
            <VCol cols="12">
              <VCheckbox
                v-model="form.annualTicketEligible"
                density="comfortable"
                hide-details
                :disabled="loading"
              >
                <template #label>
                  Entitled to Annual Ticket
                </template>
              </VCheckbox>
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
