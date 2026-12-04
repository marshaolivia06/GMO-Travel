<script setup>
import { useAuthStore } from '@/modules/identity/stores/authStore'

const authStore = useAuthStore()
</script>

<template>
  <VCard>
    <VCardItem>
      <VCardTitle>Welcome, {{ authStore.user?.name }}</VCardTitle>
      <VCardSubtitle>ad-laravel</VCardSubtitle>
    </VCardItem>
    <VCardText>
      Start building your modules here. The Roles page shows the full pattern: service, store, page and test.
    </VCardText>
  </VCard>
</template>
