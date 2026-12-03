<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/modules/identity/stores/authStore'

const authStore = useAuthStore()
const router = useRouter()

const displayName = computed(() => authStore.user?.name ?? 'Signed out')
const initials = computed(() => displayName.value.slice(0, 1).toUpperCase())

const signOut = async () => {
  await authStore.signOut()
  await router.replace('/login')
}
</script>

<template>
  <VAvatar
    class="cursor-pointer"
    color="primary"
    variant="tonal"
    size="38"
  >
    <span class="text-body-1 font-weight-medium">{{ initials }}</span>

    <VMenu
      activator="parent"
      width="230"
      location="bottom end"
      offset="14px"
    >
      <VList>
        <VListItem>
          <VListItemTitle class="font-weight-semibold">
            {{ displayName }}
          </VListItemTitle>
          <VListItemSubtitle>{{ authStore.user?.roles?.join(', ') }}</VListItemSubtitle>
        </VListItem>

        <VDivider class="my-2" />

        <VListItem @click="signOut">
          <template #prepend>
            <VIcon
              class="me-2"
              icon="bx-log-out"
              size="22"
            />
          </template>

          <VListItemTitle>Logout</VListItemTitle>
        </VListItem>
      </VList>
    </VMenu>
  </VAvatar>
</template>
