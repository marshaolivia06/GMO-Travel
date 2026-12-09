const TOKEN_COOKIE = 'auth_token'
const TOKEN_MAX_AGE_SECONDS = 60 * 60 * 24 * 7

export function getStoredToken() {
  const match = document.cookie.match(new RegExp(`(?:^|; )${TOKEN_COOKIE}=([^;]*)`))

  return match ? decodeURIComponent(match[1]) : null
}

export function storeToken(token) {
  const secure = window.location.protocol === 'https:' ? '; secure' : ''

  document.cookie = `${TOKEN_COOKIE}=${encodeURIComponent(token)}; path=/; max-age=${TOKEN_MAX_AGE_SECONDS}; samesite=lax${secure}`
}

export function clearStoredToken() {
  document.cookie = `${TOKEN_COOKIE}=; path=/; max-age=0; samesite=lax`
}
