<script setup>
import { ref } from 'vue'
import { useConfirm } from '../../../../../composables/useConfirm'
import { useToastStore } from '../../../../../stores/toast'
import { createPermission } from '../../../services/permissionService'

const emit = defineEmits(['close', 'created'])
const { confirm } = useConfirm()
const toast = useToastStore()

const availableActions = [
  {
    value: 'view',
    label: 'View',
  },
  {
    value: 'create',
    label: 'Create',
  },
  {
    value: 'update',
    label: 'Update',
  },
  {
    value: 'delete',
    label: 'Delete',
  },
  {
    value: 'approve',
    label: 'Approve',
  },
]

const form = ref({
  module: '',
  actions: [
    'view',
    'create',
    'update',
    'delete',
    'approve',
  ],
})

const loading = ref(false)
const moduleError = ref('')
const actionsError = ref('')

function handleClose() {
  if (!loading.value) {
    emit('close')
  }
}

async function handleSubmit() {
  if (loading.value) return

  moduleError.value = ''
  actionsError.value = ''

  form.value.module = form.value.module.trim()

  if (!form.value.module) {
    moduleError.value = 'Module is required.'
    
    return
  }

  const moduleParts = String(form.value.module).split(/[ -]/)

  if (!moduleParts.every(part => part && /^[A-Z0-9]+$/.test(part))) {
    moduleError.value = 'Module may only contain letters, numbers, spaces, or "-" (no dots). Select actions with the checkboxes.'
    
    return
  }

  if (!form.value.actions.length) {
    actionsError.value = 'Please select at least one action.'
    
    return
  }

  const confirmed = await confirm({
    title: 'Add Permission',
    text: 'Are you sure you want to add this permission?',
  })

  if (!confirmed) return

  loading.value = true

  try {
    const moduleName = form.value.module
      .toLowerCase()
      .replace(/\s+/g, '-')

    for (const action of form.value.actions) {
      await createPermission({
        module: form.value.module,
        name: `${moduleName}.${action}`,
      })
    }

    toast.success('Permission has been added successfully.')

    emit('created')
    emit('close')
  } catch (err) {
    moduleError.value =
      err?.response?.data?.message ||
      err?.message ||
      'Failed to add permission.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <VDialog
    model-value
    max-width="480"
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
        <span class="text-title-large font-weight-bold text-white">Add Permission</span>
        <VBtn
          icon="ri-close-line"
          variant="text"
          color="white"
          density="comfortable"
          @click="handleClose"
        />
      </div>

      <VForm
        class="d-flex flex-column"
        style="min-height: 0; flex: 1 1 auto"
        @submit.prevent="handleSubmit"
      >
        <VCardText
          class="pa-5"
          style="overflow-y: auto; flex: 1 1 auto"
        >
          <div class="mb-4">
            <label class="text-body-medium font-weight-600 d-block mb-1">Module</label>
            <VTextField
              v-model="form.module"
              placeholder="Example: User Management"
              density="compact"
              :disabled="loading"
              :error-messages="moduleError ? [moduleError] : []"
              hide-details="auto"
            />
          </div>
          <div class="mb-2">
            <div class="text-subtitle-2 font-weight-semibold">
              Actions
            </div>

            <div class="text-caption text-medium-emphasis">
              Select actions for this module.
            </div>
          </div>

          <VRow
            class="mt-0"
            no-gutters
          >
            <VCol
              v-for="action in availableActions"
              :key="action.value"
              cols="4"
              class="py-1"
            >
              <div class="d-flex align-center ga-2">
                <input
                  v-model="form.actions"
                  type="checkbox"
                  :value="action.value"
                  :disabled="loading"
                  class="flex-shrink-0"
                >

                <span class="text-body-2">
                  {{ action.label }}
                </span>
              </div>
            </VCol>
          </VRow>
          <div
            v-if="actionsError"
            class="text-error text-caption mt-1"
          >
            {{ actionsError }}
          </div>
        </VCardText>

        <VDivider class="flex-shrink-0" />
        <VCardActions class="pa-5 flex-shrink-0">
          <VSpacer />
          <VBtn
            variant="tonal"
            :disabled="loading"
            @click="handleClose"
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
