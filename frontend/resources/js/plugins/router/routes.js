
import BlankLayout from '../../layouts/blank.vue'
import DefaultLayoutWithVerticalNav from '../../layouts/components/DefaultLayoutWithVerticalNav.vue'
import LoginView from '../../views/LoginView.vue'
import { dashboardRoutes } from '../../modules/dashboard/routes'
import { travelOrderRoutes } from '../../modules/travel-order/routes'
import { groupTripRoutes } from '../../modules/group-trip/routes'
import { travelExpenseReportRoutes } from '../../modules/travel-expense-report/routes'
import { userManagementRoutes } from '../../modules/user-management/routes'
import { masterManagementRoutes } from '../../modules/master-management/routes'
import { masterRegionRoutes } from '../../modules/master-region/routes'
import { masterRateRoutes } from '../../modules/master-rate/routes'
import { masterSkRulesRoutes } from '../../modules/master-sk-rules/routes'
import { masterOtherLimitRoutes } from '../../modules/master-other-limit/routes'
import { authorityMatrixRoutes } from '../../modules/authority-matrix/routes'
import { annualTicketRoutes } from '../../modules/annual-ticket/routes'
import { externalFormRequestRoutes } from '../../modules/external-form-request/routes'
import { masterDependentRoutes } from '../../modules/master-dependent/routes'
import { masterDestinationRoutes } from '../../modules/master-destination/routes'
import { masterEmployeeRoutes } from '../../modules/master-employee/routes'
import { useAuthStore } from '../../stores/auth'
import { firstAccessibleNavPath } from '../../utils/navItems'

const routes = [
  // ─── Blank layout (login) ───────────────────────────────
  {
    path: '/login',
    component: BlankLayout,
    children: [
      { path: '', name: 'login', component: LoginView, meta: { guestOnly: true, title: 'Login' } },
    ],
  },

  // ─── Default layout (app pages) ─────────────────────────
  {
    path: '/',
    component: DefaultLayoutWithVerticalNav,
    meta: { requiresAuth: true },
    children: [
      {
        // Halaman default: arahkan ke menu pertama yang bisa diakses user (bukan 403)
        path: '',
        redirect: { name: 'home' },
      },
      {
        path: 'home',
        name: 'home',
        // Komponen tidak pernah dirender - beforeEnter selalu mengalihkan ke menu yang diizinkan
        component: { render: () => null },
        meta: { requiresAuth: true },
        beforeEnter: async () => {
          const auth = useAuthStore()

          if (!auth.user && auth.token)
            await auth.fetchUser()

          const path = firstAccessibleNavPath(auth)

          return path ? { path } : { name: 'Forbidden' }
        },
      },
      ...dashboardRoutes,
      ...travelOrderRoutes,
      ...groupTripRoutes,
      ...travelExpenseReportRoutes,
      ...userManagementRoutes,
      ...masterManagementRoutes,
      ...masterRegionRoutes,
      ...masterRateRoutes,
      ...masterSkRulesRoutes,
      ...masterOtherLimitRoutes,
      ...masterDependentRoutes,
      ...masterDestinationRoutes,
      ...masterEmployeeRoutes,
      ...authorityMatrixRoutes,
      ...annualTicketRoutes,
      ...externalFormRequestRoutes,
    ],
  },

  // ─── Error pages ────────────────────────────────────────
  {
    path: '/error',
    component: BlankLayout,
    children: [
      { path: '403', name: 'Forbidden', component: () => import('../../views/errors/403.vue'), meta: { title: '403 - Forbidden' } },
      { path: '500', name: 'ServerError', component: () => import('../../views/errors/500.vue'), meta: { title: '500 - Server Error' } },
    ],
  },

  {
    path: '/:pathMatch(.*)*',
    component: BlankLayout,
    children: [
      { path: '', name: 'NotFound', component: () => import('../../views/errors/404.vue'), meta: { title: '404 - Page Not Found' } },
    ],
  },
]

export default routes
