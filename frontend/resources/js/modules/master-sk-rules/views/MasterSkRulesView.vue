<script setup>
import { computed, onMounted, ref } from 'vue'
import { useMasterSkRuleStore } from '../stores/masterSkRuleStore'
import AddMasterSkRule from '../components/modal/add-master-sk-rule.vue'
import EditMasterSkRule from '../components/modal/edit-master-sk-rule.vue'
import { useConfirm } from '../../../composables/useConfirm'
import { useToastStore } from '../../../stores/toast'
import { useAuthStore } from '../../../stores/auth'

const masterSkRuleStore = useMasterSkRuleStore()
const auth = useAuthStore()
const canCreate = computed(() => auth.can('master-sk-rules.create'))
const canUpdate = computed(() => auth.can('master-sk-rules.update'))
const canDelete = computed(() => auth.can('master-sk-rules.delete'))

const search = ref('')
const showAddModal = ref(false)
const showEditModal = ref(false)
const selectedRule = ref(null)

function openEdit(item) {
  selectedRule.value = item
  showEditModal.value = true
}

function closeEdit() {
  showEditModal.value = false
  selectedRule.value = null
}

const { confirm } = useConfirm()
const toast = useToastStore()
const deletingId = ref(null)

async function deleteRule(item) {
  if (deletingId.value !== null) return

  const confirmed = await confirm({
    title: 'Delete SK Rule',
    text: `Are you sure you want to delete the rule "${item.name}"?`,
  })

  if (!confirmed) return

  deletingId.value = item.id

  try {
    await masterSkRuleStore.removeMasterSkRule(item.id)
    toast.success('SK rule has been deleted successfully.')
  } catch (err) {
    toast.error(err.response?.data?.message || err.message || 'Failed to delete SK rule.')
  } finally {
    deletingId.value = null
  }
}

const headers = [
  { title: 'Actions', key: 'actions', sortable: false, width: 120 },
  { title: 'Parameter', key: 'name' },
  { title: 'Value', key: 'value' },
]

function formatAmount(value) {
  if (value === null || value === undefined || value === '') return '-'

  const number = Number(value)
  if (isNaN(number)) return '-'

  // Angka bulat tampil tanpa desimal: 6 bukan 6.00
  const options = Number.isInteger(number) ? {} : { minimumFractionDigits: 2, maximumFractionDigits: 2 }

  return number.toLocaleString('en-US', options)
}

onMounted(() => {
  masterSkRuleStore.fetchMasterSkRules()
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
          Add Rule
        </VBtn>
      </div>
    </template>

    <template #search>
      <VTextField
        v-model="search"
        prepend-inner-icon="ri-search-line"
        placeholder="Search rule..."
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
      :items="masterSkRuleStore.masterSkRules"
      :loading="masterSkRuleStore.loading"
      :search="search"
      item-value="id"
      hover
    >
      <template #item.value="{ item }">
        <span class="font-weight-medium">{{ formatAmount(item.value) }}</span> <span class="text-medium-emphasis">{{ item.unit === 'persen' ? '%' : item.unit }}</span>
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
            @click="deleteRule(item)"
          />
        </div>
      </template>
    </VDataTable>
  </BrandCard>

  <AddMasterSkRule
    v-if="showAddModal"
    @close="showAddModal = false"
  />
  <EditMasterSkRule
    v-if="showEditModal"
    :rule="selectedRule"
    @close="closeEdit"
  />
</template>
