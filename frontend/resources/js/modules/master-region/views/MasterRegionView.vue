<script setup>
import { computed, onMounted, ref } from 'vue'
import { useMasterRegionStore } from '../stores/masterRegionStore'
import { useConfirm } from '../../../composables/useConfirm'
import { useToastStore } from '../../../stores/toast'
import { useAuthStore } from '../../../stores/auth'
import AddMasterRegion from '../components/modal/add-master-region.vue'
import EditMasterRegion from '../components/modal/edit-master-region.vue'

const masterRegionStore = useMasterRegionStore()
const { confirm } = useConfirm()
const toast = useToastStore()
const auth = useAuthStore()
const canCreate = computed(() => auth.can('master-region.create'))
const canUpdate = computed(() => auth.can('master-region.update'))
const canDelete = computed(() => auth.can('master-region.delete'))

const showAddMasterRegionModal = ref(false)
const showEditMasterRegionModal = ref(false)
const selectedMasterRegion = ref(null)

function openEditMasterRegion(item) {
  selectedMasterRegion.value = item
  showEditMasterRegionModal.value = true
}

async function deleteMasterRegion(item) {
  const confirmed = await confirm({
    title: 'Delete Master Region',
    text: `Are you sure you want to delete ${item.code} - ${item.name}?`,
  })

  if (!confirmed) return

  try {
    await masterRegionStore.removeMasterRegion(item.id)
    toast.success('Master region has been deleted successfully.')
  } catch (err) {
    toast.error(err.response?.data?.message || err.message || 'Failed to delete master region.')
  }
} 

const search = ref('')

const headers = [
  { title: 'Actions', key: 'actions', sortable: false, width: 120 },
  { title: 'ID', key: 'id', width: 80 },
  { title: 'Code', key: 'code', width: 120 },
  { title: 'Region', key: 'name' },
  { title: 'Coverage', key: 'coverage' },
  { title: 'Currency', key: 'currency', width: 110 },
  { title: 'Travel Area', key: 'travel_area_label' },
  { title: 'No Daily Allowance', key: 'destinations', sortable: false },
  { title: 'Created', key: 'created_at' },
  { title: 'Updated', key: 'updated_at' },
]

onMounted(() => {
  masterRegionStore.fetchMasterRegions()
})
</script>

<template>
  <BrandCard>
    <template #action>
      <VBtn
        variant="flat"
        color="primary"
        prepend-icon="ri-add-line"
        :disabled="!canCreate"
        @click="showAddMasterRegionModal = true"
      >
        Add Master Region
      </VBtn>
    </template>

    <template #search>
      <VTextField
        v-model="search"
        prepend-inner-icon="ri-search-line"
        placeholder="Search master region..."
        variant="outlined"
        density="comfortable"
        hide-details
        clearable
        style="min-width: 260px; max-width: 320px"
      />
    </template>

    <VDataTable
      :headers="headers"
      :items="masterRegionStore.masterRegions"
      :loading="masterRegionStore.loading"
      :search="search"
      item-value="id"
      hover
    >
      <template #item.travel_area_label="{ item }">
        {{ item.travel_area_label || '-' }}
      </template>

      <template #item.destinations="{ item }">
        {{ item.destinations?.length ? item.destinations.join(', ') : '-' }}
      </template>
      <template #item.actions="{ item }">
        <div class="d-flex align-center ga-1 flex-nowrap">
          <VBtn
            icon="ri-edit-line"
            size="small"
            variant="text"
            color="primary"
            :disabled="!canUpdate"
            @click="openEditMasterRegion(item)"
          />
          <VBtn
            icon="ri-delete-bin-line"
            size="small"
            variant="text"
            color="error"
            :disabled="!canDelete"
            @click="deleteMasterRegion(item)"
          />
        </div>
      </template>
    </VDataTable>
  </BrandCard>
  <AddMasterRegion
    v-if="showAddMasterRegionModal"
    @close="showAddMasterRegionModal = false"
  />
  <EditMasterRegion
    v-if="showEditMasterRegionModal && selectedMasterRegion"
    :item="selectedMasterRegion"
    @close="showEditMasterRegionModal = false"
  />
</template>