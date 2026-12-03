import { useAuthStore } from '../stores/auth'

export function canSeeAnnualTicket(auth = useAuthStore()) {
  return auth.hasRole('Admin')
    || auth.can('annual-ticket.eligible')
    || auth.can('annual-ticket.approve')
}
