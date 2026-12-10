<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useMasterOtherLimitStore } from '../stores/masterOtherLimitStore'
import AddMasterOtherLimit from '../components/modal/add-master-other-limit.vue'
import EditMasterOtherLimit from '../components/modal/edit-master-other-limit.vue'
import { useConfirm } from '../../../composables/useConfirm'
import { useToastStore } from '../../../stores/toast'
import { useAuthStore } from '../../../stores/auth'

const masterOtherLimitStore = useMasterOtherLimitStore()
const auth = useAuthStore()
const canCreate = computed(() => auth.can('master-other-limit.create'))
const canUpdate = computed(() => auth.can('master-other-limit.update'))
const canDelete = computed(() => auth.can('master-other-limit.delete'))

const search = ref('')
const itemFilter = ref(null)
const showAddModal = ref(false)
const showEditModal = ref(false)
const selectedLimit = ref(null)

function openEdit(item) {
  selectedLimit.value = item
  showEditModal.value = true
}

function closeEdit() {
  showEditModal.value = false
  selectedLimit.value = null
}

const { confirm } = useConfirm()
const toast = useToastStore()
const deletingId = ref(null)

async function deleteLimit(item) {
  if (deletingId.value !== null) return

  const confirmed = await confirm({
    title: 'Delete Master Other Limit',
    text: `Are you sure you want to delete the limit for "${item.item_name}" (${item.region_scope})?`,
  })

  if (!confirmed) return

  deletingId.value = item.id

  try {
    await masterOtherLimitStore.removeMasterOtherLimit(item.id, itemFilter.value)
    toast.success('Master other limit has been deleted successfully.')
  } catch (err) {
    toast.error(err.response?.data?.message || err.message || 'Failed to delete master other limit.')
  } finally {
    deletingId.value = null
  }
}

const headers = [
  { title: 'Actions', key: 'actions', sortable: false, width: 120 },
  { title: 'Item', key: 'item_name' },
  { title: 'Region', key: 'region_scope' },
  { title: 'Currency', key: 'currency' },
  { title: 'Per Day', key: 'per_day' },
  { title: 'Max / Trip', key: 'max_per_trip' },
  { title: 'Basis', key: 'basis' },
  { title: 'Created', key: 'created_at' },
  { title: 'Updated', key: 'updated_at' },
]

const itemCodeOptions = computed(() => {
  const codes = [...new Set(masterOtherLimitStore.masterOtherLimits.map(item => item.item_code))]

  return codes.map(code => ({ title: masterOtherLimitStore.masterOtherLimits.find(item => item.item_code === code)?.item_name || code, value: code }))
})

const basisLabel = {
  fixed_entitlement: 'Fixed Entitlement',
  actual_bill: 'Actual Bill',
  receipt_required: 'Receipt Required',
  manual_estimate: 'Manual Estimate',
}

function formatAmount(value) {
  if (value === null || value === undefined || value === '') return '-'
  
  return Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

// Max / Trip kosong -> tampil kosong, bukan "-"
function formatMaxPerTrip(item) {
  if (item.max_per_trip === null || item.max_per_trip === undefined || item.max_per_trip === '') return ''
  
  return formatAmount(item.max_per_trip)
}

watch(itemFilter, value => {
  masterOtherLimitStore.fetchMasterOtherLimits(value)
})

onMounted(() => {
  masterOtherLimitStore.fetchMasterOtherLimits()
})
</script>

<template>
  <BrandCard>
    <template #action>
      <div
        class="d-flex align-center"
        style="gap: 12px"
      >
        <VBtn
          variant="flat"
          color="primary"
          prepend-icon="ri-add-line"
          :disabled="!canCreate"
          @click="showAddModal = true"
        >
          Add Other Limit
        </VBtn>
        <VSelect
          v-model="itemFilter"
          :items="itemCodeOptions"
          item-title="title"
          item-value="value"
          label="Item"
          placeholder="All Items"
          clearable
          density="comfortable"
          hide-details
          min-width="220"
        />
      </div>
    </template>

    <template #search>
      <VTextField
        v-model="search"
        prepend-inner-icon="ri-search-line"
        placeholder="Search other limit..."
        variant="outlined"
        density="comfortable"
        hide-details
        clearable
        style="min-width: 260px; max-width: 320px"
      />
    </template>

    <VDataTable
      class="text-no-wrap"
      :headers="headers"
      :items="masterOtherLimitStore.masterOtherLimits"
      :loading="masterOtherLimitStore.loading"
      :search="search"
      item-value="id"
      hover
    >
      <template #item.per_day="{ item }">
        {{ formatAmount(item.per_day) }}
      </template>
      <template #item.max_per_trip="{ item }">
        {{ formatMaxPerTrip(item) }}
      </template>
      <template #item.basis="{ item }">
        {{ basisLabel[item.basis] || item.basis }}
      </template>
      <template #item.created_at="{ item }">
        {{ item.created_at || '-' }}
      </template>
      <template #item.updated_at="{ item }">
        {{ item.updated_at || '-' }}
      </template>

      <template #item.actions="{ item }">
        <div class="d-flex align-center ga-1 flex-nowrap">
          <VBtn
            icon="ri-edit-line"
            size="small"
            variant="text"
            color="primary"
            :disabled="!canUpdate"
            @click="openEdit(item)"
          />
          <VBtn
            icon="ri-delete-bin-line"
            size="small"
            variant="text"
            color="error"
            :disabled="!canDelete"
            :loading="deletingId === item.id"
            @click="deleteLimit(item)"
          />
        </div>
      </template>
    </VDataTable>
  </BrandCard>

  <AddMasterOtherLimit
    v-if="showAddModal"
    :item-filter="itemFilter"
    @close="showAddModal = false"
  />
  <EditMasterOtherLimit
    v-if="showEditModal"
    :limit="selectedLimit"
    :item-filter="itemFilter"
    @close="closeEdit"
  />
</template>
