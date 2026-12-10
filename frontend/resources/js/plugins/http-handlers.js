import { useAuthStore } from '../stores/auth'
import { useToastStore } from '../stores/toast'
import { provideHttpDeps } from './axios'
import { router } from './router'

/**
 * Menyambungkan response interceptor di plugins/axios.js dengan auth store,
 * toast store, dan router.
 *
 * Wiring dilakukan di sini (bukan di axios.js) supaya axios.js tetap leaf -
 * lihat komentar di plugins/axios.js. Store di-pass sebagai factory function,
 * bukan instance, karena `useAuthStore()` baru boleh dipanggil setelah Pinia
 * aktif - dan itu selalu terjadi saat request berlangsung, bukan saat boot.
 */
export default function (_app) {
  provideHttpDeps({
    auth: useAuthStore,
    toast: useToastStore,
    router,
  })
}
