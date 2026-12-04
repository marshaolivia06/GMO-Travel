import { setupLayouts } from 'virtual:meta-layouts'
import { createRouter, createWebHistory } from 'vue-router/auto'
import { useAuthStore } from '@/modules/identity/stores/authStore'
import { buildDocumentTitle } from '@/utils/pageTitle'
import { holdsAny } from '@/utils/permissions'

function recursiveLayouts(route) {
  if (route.children) {
    for (let i = 0; i < route.children.length; i++)
      route.children[i] = recursiveLayouts(route.children[i])

    return route
  }

  return setupLayouts([route])[0]
}

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  scrollBehavior(to) {
    if (to.hash)
      return { el: to.hash, behavior: 'smooth', top: 60 }

    return { top: 0 }
  },
  extendRoutes: pages => [
    ...[...pages].map(route => recursiveLayouts(route)),
  ],
})

router.beforeEach(async to => {
  const authStore = useAuthStore()
  const isPublic = to.meta.public === true

  await authStore.resolveSession()

  if (!authStore.isAuthenticated && !isPublic)
    return { path: '/login', query: { redirect: to.fullPath } }

  if (authStore.isAuthenticated && to.path === '/login')
    return { path: '/' }

  if (!holdsAny(authStore.permissions, to.meta.permission))
    return { path: '/' }

  return true
})

router.afterEach(to => {
  document.title = buildDocumentTitle(to)
})

export { router }
export default function (app) {
  app.use(router)
}
