export const masterSkRulesRoutes = [
  {
    path: '/master-sk-rules',
    name: 'master-sk-rules',
    component: () => import('./views/MasterSkRulesView.vue'),
    meta: {
      title: 'Master SK Rules',
      requiresAuth: true,
      permission: 'master-sk-rules.view',
    },
  },
]
