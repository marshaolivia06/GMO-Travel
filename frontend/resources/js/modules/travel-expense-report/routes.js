import TravelExpenseReportView from './views/TravelExpenseView.vue'

export const travelExpenseReportRoutes = [
  {
    path: '/travel-expense-report',
    name: 'travel-expense-report',
    component: TravelExpenseReportView,
    meta: {
      title: 'Travel Expense Report',
      requiresAuth: true,
      permission: 'travel-expense-report.view',
    },
  },
]

