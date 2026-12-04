export default [
  {
    title: 'Dashboard',
    to: { name: 'root' },
    icon: { icon: 'bx-home-alt' },
  },
  {
    title: 'Roles',
    to: { name: 'admin-roles' },
    icon: { icon: 'bx-shield-quarter' },
    permission: 'roles.view',
  },
]
