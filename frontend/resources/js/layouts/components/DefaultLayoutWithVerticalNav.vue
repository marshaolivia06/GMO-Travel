<script setup>
import navItems from '@/navigation/vertical'
import { useAuthStore } from '@/modules/identity/stores/authStore'
import { holdsAny } from '@/utils/permissions'
import NavbarThemeSwitcher from '@/layouts/components/NavbarThemeSwitcher.vue'
import UserProfile from '@/layouts/components/UserProfile.vue'
import { VerticalNavLayout } from '@layouts'

const authStore = useAuthStore()

const prune = items => items
  .map(item => item.children ? { ...item, children: prune(item.children) } : item)
  .filter(item => {
    if (item.heading)
      return true

    return item.children ? item.children.length > 0 : holdsAny(authStore.permissions, item.permission)
  })

const allowedNavItems = computed(() => prune(navItems))
</script>

<template>
  <VerticalNavLayout :nav-items="allowedNavItems">
    <template #navbar="{ toggleVerticalOverlayNavActive }">
      <div class="d-flex h-100 align-center">
        <IconBtn
          id="vertical-nav-toggle-btn"
          class="ms-n3 d-lg-none"
          @click="toggleVerticalOverlayNavActive(true)"
        >
          <VIcon
            size="26"
            icon="bx-menu"
          />
        </IconBtn>

        <VSpacer />

        <NavbarThemeSwitcher class="me-1" />
        <UserProfile />
      </div>
    </template>

    <slot />
  </VerticalNavLayout>
</template>
