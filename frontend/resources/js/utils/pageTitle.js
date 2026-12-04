export const APP_NAME = 'ad-laravel'

function humanize(segment) {
  return segment
    .split('-')
    .filter(Boolean)
    .map(word => word.charAt(0).toUpperCase() + word.slice(1))
    .join(' ')
}

export function resolvePageTitle(route) {
  if (typeof route?.meta?.title === 'string' && route.meta.title !== '')
    return route.meta.title

  const name = typeof route?.name === 'string' ? route.name.replace(/^\//, '') : ''

  if (name === '' || name === 'root')
    return 'Dashboard'

  return name
    .split('/')
    .filter(Boolean)
    .map(segment => humanize(segment))
    .join(' ')
}

export function buildDocumentTitle(route) {
  return `${resolvePageTitle(route)} - ${APP_NAME}`
}
