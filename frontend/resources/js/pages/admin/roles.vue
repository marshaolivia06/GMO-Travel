<script setup>
import { computed, onMounted, ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useAppAlert } from '@/composables/useAppAlert'
import { useAuthStore } from '@/modules/identity/stores/authStore'
import { useRoleStore } from '@/modules/identity/stores/roleStore'

definePage({
  meta: {
    permission: 'roles.view',
  },
})

const roleStore = useRoleStore()
const authStore = useAuthStore()
const { roles, catalogue, loading, saving, error, validationErrors } = storeToRefs(roleStore)
const { ask } = useAppAlert()

const canManage = computed(() => authStore.permissions.includes('roles.manage'))
const drawerOpen = ref(false)
const form = ref({ id: null, name: '', permissions: [] })

const headers = [
  { title: 'Role', key: 'name' },
  { title: 'Holders', key: 'users_count', align: 'end' },
  { title: 'Permissions', key: 'permissions', sortable: false },
  { title: 'Action', key: 'actions', sortable: false, align: 'end' },
]

const openDrawer = (role = null) => {
  form.value = role
    ? { id: role.id, name: role.name, permissions: [...role.permissions] }
    : { id: null, name: '', permissions: [] }
  drawerOpen.value = true
}

const openNew = () => openDrawer()

const save = async () => {
  if (await roleStore.save(form.value))
    drawerOpen.value = false
}

const remove = role => ask({
  title: `Delete ${role.name}?`,
  text: 'The role disappears from the list. Accounts never lose a role silently: a role that is still held cannot be deleted.',
  confirmText: 'Delete',
  tone: 'error',
  action: () => roleStore.remove(role.id),
})

onMounted(() => roleStore.load())
</script>

<template>
  <VCard>
    <VCardItem>
      <VCardTitle>Roles ({{ roles.length }})</VCardTitle>
      <template #append>
        <VBtn
          v-if="canManage"
          prepend-icon="bx-plus"
          @click="openNew"
        >
          Add role
        </VBtn>
      </template>
    </VCardItem>

    <VAlert
      v-if="error"
      type="error"
      variant="tonal"
      class="mx-4 mb-4"
    >
      {{ error }}
    </VAlert>

    <VDataTable
      :headers="headers"
      :items="roles"
      :loading="loading"
      item-value="id"
    >
      <template #item.permissions="{ item }">
        <span class="text-medium-emphasis">{{ item.permissions.length }} of {{ catalogue.flatMap(group => group.permissions).length }}</span>
      </template>

      <template #item.actions="{ item }">
        <template v-if="canManage">
          <IconBtn @click="openDrawer(item)">
            <VIcon icon="bx-edit" />
          </IconBtn>
          <IconBtn @click="remove(item)">
            <VIcon icon="bx-trash" />
          </IconBtn>
        </template>
      </template>
    </VDataTable>
  </VCard>

  <VNavigationDrawer
    v-model="drawerOpen"
    temporary
    location="end"
    width="400"
  >
    <VCardItem>
      <VCardTitle>{{ form.id ? 'Edit role' : 'Add role' }}</VCardTitle>
    </VCardItem>

    <VCardText>
      <VForm @submit.prevent="save">
        <AppTextField
          v-model="form.name"
          label="Name"
          class="mb-4"
          :error-messages="validationErrors.name ?? []"
        />

        <div
          v-for="group in catalogue"
          :key="group.key"
          class="mb-4"
        >
          <div class="text-subtitle-2 mb-1">
            {{ group.label }}
          </div>
          <VCheckbox
            v-for="permission in group.permissions"
            :key="permission.name"
            v-model="form.permissions"
            :value="permission.name"
            :label="permission.label"
            density="compact"
            hide-details
          />
        </div>

        <VBtn
          type="submit"
          block
          :loading="saving"
          :disabled="saving || form.name === ''"
        >
          Save
        </VBtn>
      </VForm>
    </VCardText>
  </VNavigationDrawer>
</template>
