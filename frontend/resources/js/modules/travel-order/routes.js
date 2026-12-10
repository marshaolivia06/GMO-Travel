import TravelOrderView from './views/TravelOrderView.vue'

export const travelOrderRoutes = [
  {
    path: '/travel-order',
    name: 'travel-order',
    component: TravelOrderView,
    meta: {
      title: 'Travel Order',
      requiresAuth: true,
      permission: 'travel-order.view',
    },
  },
]
