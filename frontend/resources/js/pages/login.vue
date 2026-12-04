<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { storeToRefs } from 'pinia'
import authV1BottomShape from '@images/svg/auth-v1-bottom-shape.svg?raw'
import authV1TopShape from '@images/svg/auth-v1-top-shape.svg?raw'
import { VNodeRenderer } from '@layouts/components/VNodeRenderer'
import { themeConfig } from '@themeConfig'
import { useAuthStore } from '@/modules/identity/stores/authStore'

definePage({
  meta: {
    layout: 'blank',
    public: true,
  },
})

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const { loading, error, validationErrors } = storeToRefs(authStore)

const form = ref({
  identifier: '',
  password: '',
})

const isPasswordVisible = ref(false)

const identifierErrors = computed(() => validationErrors.value.identifier ?? [])
const passwordErrors = computed(() => validationErrors.value.password ?? [])

const onSubmit = async () => {
  const signedIn = await authStore.signIn({
    identifier: form.value.identifier,
    password: form.value.password,
  })

  if (signedIn)
    await router.replace(typeof route.query.redirect === 'string' ? route.query.redirect : '/')
}
</script>

<template>
  <div class="auth-wrapper d-flex align-center justify-center pa-4">
    <div class="position-relative my-sm-16">
      <VNodeRenderer
        :nodes="h('div', { innerHTML: authV1TopShape })"
        class="text-primary auth-v1-top-shape d-none d-sm-block"
      />

      <VNodeRenderer
        :nodes="h('div', { innerHTML: authV1BottomShape })"
        class="text-primary auth-v1-bottom-shape d-none d-sm-block"
      />

      <VCard
        class="auth-card"
        max-width="460"
        :class="$vuetify.display.smAndUp ? 'pa-6' : 'pa-0'"
      >
        <VCardItem class="justify-center">
          <VCardTitle>
            <RouterLink to="/">
              <div class="app-logo">
                <VNodeRenderer :nodes="themeConfig.app.logo" />
                <AppBrand />
              </div>
            </RouterLink>
          </VCardTitle>
        </VCardItem>

        <VCardText>
          <h4 class="text-h4 mb-1">
            Welcome to ad-laravel
          </h4>
          <p class="mb-0">
            Sign in with your Active Directory account
          </p>
        </VCardText>

        <VCardText>
          <VAlert
            v-if="error"
            closable
            type="error"
            variant="tonal"
            class="mb-4"
            @click:close="authStore.resetFeedback()"
          >
            {{ error }}
          </VAlert>

          <VForm @submit.prevent="onSubmit">
            <VRow>
              <VCol cols="12">
                <AppTextField
                  v-model="form.identifier"
                  autofocus
                  label="Email or username"
                  autocomplete="username"
                  :error-messages="identifierErrors"
                />
              </VCol>

              <VCol cols="12">
                <AppTextField
                  v-model="form.password"
                  label="Password"
                  autocomplete="current-password"
                  :type="isPasswordVisible ? 'text' : 'password'"
                  :append-inner-icon="isPasswordVisible ? 'bx-hide' : 'bx-show'"
                  :error-messages="passwordErrors"
                  @click:append-inner="isPasswordVisible = !isPasswordVisible"
                />

                <div class="my-6" />

                <VBtn
                  block
                  type="submit"
                  :loading="loading"
                  :disabled="loading"
                >
                  Login
                </VBtn>
              </VCol>
            </VRow>
          </VForm>
        </VCardText>
      </VCard>
    </div>
  </div>
</template>

<style lang="scss">
@use "@core-scss/template/pages/page-auth";
</style>
