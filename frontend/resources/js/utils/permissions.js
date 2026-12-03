export const holdsAny = (granted, required) => {
  if (typeof required === 'string')
    return granted.includes(required)

  if (Array.isArray(required))
    return required.some(permission => granted.includes(permission))

  return true
}
