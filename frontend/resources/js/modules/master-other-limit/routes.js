export const masterOtherLimitRoutes = [
  {
    path: '/master-other-limit',
    name: 'master-other-limit',
    component: () => import('./views/MasterOtherLimitView.vue'),
    meta: {
      title: 'Master Other Limit',
      requiresAuth: true,
      permission: 'master-other-limit.view',
    },
  },
]
