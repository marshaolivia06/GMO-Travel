<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useConfirm } from '../../../composables/useConfirm'
import { useToastStore } from '../../../stores/toast'
import { useAuthStore } from '../../../stores/auth'
import { useCategoryStore } from '../stores/categoryStore'
import { useDepartmentStore } from '../stores/departmentStore'
import { useSectionStore } from '../stores/sectionStore'

import AddCategory from '../components/modal/category/add-category.vue'
import EditCategory from '../components/modal/category/edit-category.vue'
import AddDepartment from '../components/modal/department/add-department.vue'
import EditDepartment from '../components/modal/department/edit-department.vue'
import AddSection from '../components/modal/section/add-section.vue'
import EditSection from '../components/modal/section/edit-section.vue'

const route = useRoute()
const router = useRouter()
const { confirm } = useConfirm()
const toast = useToastStore()
const auth = useAuthStore()
const canCreate = computed(() => auth.can('master-management.create'))
const canUpdate = computed(() => auth.can('master-management.update'))
const canDelete = computed(() => auth.can('master-management.delete'))

const categoryStore = useCategoryStore()
const departmentStore = useDepartmentStore()
const sectionStore = useSectionStore()

const tabs = ['departments', 'sections', 'categories']
const activeTab = ref(tabs.includes(route.query.tab) ? route.query.tab : 'departments')

function changeTab(tab) {
  activeTab.value = tab
  router.replace({ query: { ...route.query, tab } })
}

function formatDate(date) {
  if (!date) return '-'

  return new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'Asia/Jakarta',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date(date))
}

function errorMessage(err, fallback) {
  return err.response?.data?.message || err.message || fallback
}

const categoryHeaders = [
  { title: 'Actions', key: 'actions', sortable: false, width: 120 },
  { title: 'ID', key: 'id', width: 80 },
  { title: 'Name', key: 'name' },
  { title: 'Created', key: 'created_at' },
  { title: 'Updated', key: 'updated_at' },
]

const showCategoryModal = ref(false)
const showEditCategoryModal = ref(false)
const selectedCategory = ref(null)

function openEditCategory(category) {
  selectedCategory.value = category
  showEditCategoryModal.value = true
}

function closeEditCategory() {
  showEditCategoryModal.value = false
  selectedCategory.value = null
}

async function deleteSelectedCategory(category) {
  const confirmed = await confirm({
    title: 'Are You Sure',
    text: `Are you sure you want to delete this category?`,
    color: 'error',
  })

  if (!confirmed) return

  try {
    await categoryStore.removeCategory(category.id)
    toast.success('Category deleted successfully.')
  } catch (err) {
    toast.error(errorMessage(err, 'Failed to delete category.'))
  }
}

const departmentHeaders = [
  { title: 'Actions', key: 'actions', sortable: false, width: 100 },
  { title: 'ID', key: 'id', width: 80 },
  { title: 'Name', key: 'name' },
  { title: 'Category', key: 'category' },
  { title: 'Dept Head', key: 'dept_head' },
  { title: 'Dept Admin', key: 'dept_admin' },
  { title: 'Division Head', key: 'division_head' },
  { title: 'Created', key: 'created_at' },
  { title: 'Updated', key: 'updated_at' },
]

const departmentSearch = ref('')
const showDepartmentModal = ref(false)
const showEditDepartmentModal = ref(false)
const selectedDepartment = ref(null)

function openEditDepartment(department) {
  selectedDepartment.value = department
  showEditDepartmentModal.value = true
}

function closeEditDepartment() {
  showEditDepartmentModal.value = false
  selectedDepartment.value = null
}

async function deleteSelectedDepartment(department) {
  const confirmed = await confirm({
    title: 'Are You Sure',
    text: `Are you sure you want to delete this department?`,
    color: 'error',
  })

  if (!confirmed) return

  try {
    await departmentStore.removeDepartment(department.id)
    toast.success('Department deleted successfully.')
  } catch (err) {
    toast.error(errorMessage(err, 'Failed to delete department.'))
  }
}

const sectionHeaders = [
  { title: 'Actions', key: 'actions', sortable: false, width: 100 },
  { title: 'ID', key: 'id', width: 80 },
  { title: 'Name', key: 'name' },
  { title: 'Sect Head', key: 'section_head' },
  { title: 'Supervisor', key: 'supervisor' },
  { title: 'Staff', key: 'staff' },
  { title: 'Department', key: 'department' },
  { title: 'Area', key: 'area' },
  { title: 'Created', key: 'created_at' },
  { title: 'Updated', key: 'updated_at' },
]

const sectionSearch = ref('')
const showSectionModal = ref(false)
const showEditSectionModal = ref(false)
const selectedSection = ref(null)

function openEditSection(section) {
  selectedSection.value = section
  showEditSectionModal.value = true
}

function closeEditSection() {
  showEditSectionModal.value = false
  selectedSection.value = null
}

async function deleteSelectedSection(section) {
  const confirmed = await confirm({
    title: 'Are You Sure',
    text: `Are you sure you want to delete this section?`,
    color: 'error',
  })

  if (!confirmed) return

  try {
    await sectionStore.removeSection(section.id)
    toast.success('Section deleted successfully.')
  } catch (err) {
    toast.error(errorMessage(err, 'Failed to delete section.'))
  }
}

onMounted(() => {
  departmentStore.fetchDepartments()
  departmentStore.fetchOptions()
  sectionStore.fetchSections()
  sectionStore.fetchOptions()
})
</script>

<template>
  <BrandCard>
    <template #action>
      <VBtn
        v-if="activeTab === 'departments'"
        variant="flat"
        color="primary"
        prepend-icon="ri-add-line"
        :disabled="!canCreate"
        @click="showDepartmentModal = true"
      >
        Add Department
      </VBtn>
      <VBtn
        v-if="activeTab === 'sections'"
        variant="flat"
        color="primary"
        prepend-icon="ri-add-line"
        :disabled="!canCreate"
        @click="showSectionModal = true"
      >
        Add Section
      </VBtn>
      <VBtn
        v-if="activeTab === 'categories'"
        variant="flat"
        color="primary"
        prepend-icon="ri-add-line"
        :disabled="!canCreate"
        @click="showCategoryModal = true"
      >
        Add Category
      </VBtn>
    </template>

    <template #search>
      <VTextField
        v-if="activeTab === 'departments'"
        v-model="departmentSearch"
        prepend-inner-icon="ri-search-line"
        placeholder="Search departments..."
        clearable
        hide-details
        variant="outlined"
        density="comfortable"
        style="min-width: 260px; max-width: 320px"
      />
      <VTextField
        v-if="activeTab === 'sections'"
        v-model="sectionSearch"
        prepend-inner-icon="ri-search-line"
        placeholder="Search sections..."
        clearable
        hide-details
        variant="outlined"
        density="comfortable"
        style="min-width: 260px; max-width: 320px"
      />
      <VTextField
        v-if="activeTab === 'categories'"
        v-model="categoryStore.search"
        prepend-inner-icon="ri-search-line"
        placeholder="Search categories..."
        clearable
        hide-details
        variant="outlined"
        density="comfortable"
        style="min-width: 260px; max-width: 320px"
        @update:model-value="categoryStore.fetchCategories(1)"
      />
    </template>

    <VTabs
      :model-value="activeTab"
      color="primary"
      class="px-2"
      @update:model-value="changeTab"
    >
      <VTab
        value="departments"
        prepend-icon="ri-building-4-line"
      >
        Departments
      </VTab>
      <VTab
        value="sections"
        prepend-icon="ri-git-branch-line"
      >
        Sections
      </VTab>
      <VTab
        value="categories"
        prepend-icon="ri-price-tag-3-line"
      >
        Categories
      </VTab>
    </VTabs>

    <VDivider />

    <VWindow :model-value="activeTab">
      <VWindowItem value="departments">
        <VAlert
          v-if="departmentStore.error"
          type="error"
          variant="tonal"
          class="ma-4"
        >
          {{ departmentStore.error }}
        </VAlert>

        <VDataTable
          class="table-spacious"
          :headers="departmentHeaders"
          :items="departmentStore.departments"
          :loading="departmentStore.loading"
          :search="departmentSearch"
          item-value="id"
          density="default"
          hover
        >
          <template #item.category="{ item }">
            {{ item.category?.name || '-' }}
          </template>
          <template #item.dept_head="{ item }">
            {{ item.dept_head?.name || '-' }}
          </template>
          <template #item.dept_admin="{ item }">
            {{ item.dept_admin?.name || '-' }}
          </template>
          <template #item.division_head="{ item }">
            {{ item.division_head?.division_name || '-' }}
          </template>
          <template #item.created_at="{ item }">
            {{ formatDate(item.created_at) }}
          </template>
          <template #item.updated_at="{ item }">
            {{ formatDate(item.updated_at) }}
          </template>

          <template #item.actions="{ item }">
            <div class="d-flex align-center ga-1 flex-nowrap">
              <VBtn
                icon="ri-edit-line"
                size="small"
                variant="text"
                color="primary"
                :disabled="!canUpdate"
                @click="openEditDepartment(item)"
              />
              <VBtn
                icon="ri-delete-bin-line"
                size="small"
                variant="text"
                color="error"
                :disabled="!canDelete"
                @click="deleteSelectedDepartment(item)"
              />
            </div>
          </template>
        </VDataTable>
      </VWindowItem>

      <VWindowItem value="sections">
        <VAlert
          v-if="sectionStore.error"
          type="error"
          variant="tonal"
          class="ma-4"
        >
          {{ sectionStore.error }}
        </VAlert>

        <VDataTable
          class="table-spacious"
          :headers="sectionHeaders"
          :items="sectionStore.sections"
          :loading="sectionStore.loading"
          :search="sectionSearch"
          item-value="id"
          density="default"
          hover
        >
          <template #item.section_head="{ item }">
            {{ item.section_head?.name || item.sectionHead?.name || '-' }}
          </template>
          <template #item.supervisor="{ item }">
            {{ item.supervisor?.name || '-' }}
          </template>
          <template #item.staff="{ item }">
            <div
              v-if="item.staff?.length"
              class="d-flex flex-wrap align-center ga-1"
              style="max-width: 320px"
            >
              <VChip
                v-for="member in item.staff.slice(0, 3)"
                :key="member.id"
                size="small"
                color="grey"
                variant="tonal"
              >
                {{ member.user?.name || '-' }}
              </VChip>
              <VChip
                v-if="item.staff.length > 3"
                size="small"
                color="grey"
                variant="tonal"
              >
                +{{ item.staff.length - 3 }}
              </VChip>
            </div>
            <span v-else>-</span>
          </template>
          <template #item.department="{ item }">
            {{ item.department?.name || '-' }}
          </template>
          <template #item.area="{ item }">
            {{ item.area || '-' }}
          </template>
          <template #item.created_at="{ item }">
            {{ formatDate(item.created_at) }}
          </template>
          <template #item.updated_at="{ item }">
            {{ formatDate(item.updated_at) }}
          </template>

          <template #item.actions="{ item }">
            <div class="d-flex align-center ga-1 flex-nowrap">
              <VBtn
                icon="ri-edit-line"
                size="small"
                variant="text"
                color="primary"
                :disabled="!canUpdate"
                @click="openEditSection(item)"
              />
              <VBtn
                icon="ri-delete-bin-line"
                size="small"
                variant="text"
                color="error"
                :disabled="!canDelete"
                @click="deleteSelectedSection(item)"
              />
            </div>
          </template>
        </VDataTable>
      </VWindowItem>

      <VWindowItem value="categories">
        <VAlert
          v-if="categoryStore.error"
          type="error"
          variant="tonal"
          class="ma-4"
        >
          {{ categoryStore.error }}
        </VAlert>

        <VDataTableServer
          v-model:items-per-page="categoryStore.perPage"
          class="table-spacious"
          :headers="categoryHeaders"
          :items="categoryStore.categories"
          :items-length="categoryStore.total"
          :loading="categoryStore.loading"
          item-value="id"
          density="default"
          hover
          @update:options="opts => categoryStore.fetchCategories(opts.page)"
        >
          <template #item.created_at="{ item }">
            {{ formatDate(item.created_at) }}
          </template>
          <template #item.updated_at="{ item }">
            {{ formatDate(item.updated_at) }}
          </template>

          <template #item.actions="{ item }">
            <div class="d-flex align-center ga-1 flex-nowrap">
              <VBtn
                icon="ri-edit-line"
                size="small"
                variant="text"
                color="primary"
                :disabled="!canUpdate"
                @click="openEditCategory(item)"
              />
              <VBtn
                icon="ri-delete-bin-line"
                size="small"
                variant="text"
                color="error"
                :disabled="!canDelete"
                @click="deleteSelectedCategory(item)"
              />
            </div>
          </template>
        </VDataTableServer>
      </VWindowItem>
    </VWindow>
  </BrandCard>

  <AddCategory
    v-if="showCategoryModal"
    @close="showCategoryModal = false"
  />
  <EditCategory
    v-if="showEditCategoryModal && selectedCategory"
    :category="selectedCategory"
    @close="closeEditCategory"
  />

  <AddDepartment
    v-if="showDepartmentModal"
    @close="showDepartmentModal = false"
  />
  <EditDepartment
    v-if="showEditDepartmentModal && selectedDepartment"
    :department="selectedDepartment"
    @close="closeEditDepartment"
  />

  <AddSection
    v-if="showSectionModal"
    @close="showSectionModal = false"
  />
  <EditSection
    v-if="showEditSectionModal && selectedSection"
    :section="selectedSection"
    @close="closeEditSection"
  />
</template>
