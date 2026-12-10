import Swal from 'sweetalert2'
import { themeConfig } from '@themeConfig'

let busy = false

const themed = options => ({
  buttonsStyling: false,
  confirmButtonText: 'Got it',
  ...options,
  customClass: {
    container: `v-theme--${resolveVuetifyTheme(themeConfig.app.theme)}`,
    popup: 'app-swal',
    title: 'app-swal-title',
    htmlContainer: 'app-swal-text',
    actions: 'app-swal-actions',
    confirmButton: 'app-swal-confirm',
    cancelButton: 'app-swal-cancel',
    ...options.customClass,
  },
})

const whileSpinning = async action => {
  const confirmButton = Swal.getConfirmButton()
  const cancelButton = Swal.getCancelButton()
  const label = confirmButton.innerHTML

  confirmButton.style.minInlineSize = `${confirmButton.offsetWidth}px`
  confirmButton.innerHTML = '<span class="app-swal-spinner"></span>'
  confirmButton.disabled = true

  if (cancelButton)
    cancelButton.disabled = true

  busy = true

  try {
    return await action()
  } finally {
    busy = false
    confirmButton.innerHTML = label
    confirmButton.disabled = false
    confirmButton.style.minInlineSize = ''

    if (cancelButton)
      cancelButton.disabled = false
  }
}

const REASON_CLASSES = { input: 'app-swal-input', inputLabel: 'app-swal-input-label', validationMessage: 'app-swal-validation' }

const hintOn = (confirmButton, hint) => {
  const anchor = document.createElement('span')
  const tip = document.createElement('span')

  anchor.className = 'app-swal-hint-anchor'
  tip.className = 'app-swal-hint'
  tip.id = 'app-swal-hint'
  tip.setAttribute('role', 'tooltip')
  tip.textContent = hint
  confirmButton.replaceWith(anchor)
  anchor.append(confirmButton, tip)
  confirmButton.setAttribute('aria-describedby', tip.id)

  return anchor
}

const gateConfirm = (min, hint) => popup => {
  const input = popup.querySelector('.swal2-textarea')
  const confirmButton = Swal.getConfirmButton()
  const anchor = hintOn(confirmButton, hint)

  const sync = () => {
    const ready = (input?.value ?? '').trim().length >= min

    confirmButton.disabled = !ready
    confirmButton.classList.toggle('app-swal-confirm--blocked', !ready)
    anchor.classList.toggle('app-swal-hint-anchor--blocked', !ready)
  }

  input?.addEventListener('input', sync)
  sync()
}

const reasonInput = ({ label, max = 2000, required = true, min = 1, hint = null, value = '' }) => ({
  input: 'textarea',
  inputValue: value,
  inputLabel: required ? label : `${label} (optional)`,
  inputAttributes: { 'maxlength': String(max), 'aria-label': label },
  ...(required ? { didOpen: gateConfirm(min, hint ?? `${label} is required.`) } : {}),
})

const UNPROCESSABLE = 422

const validationOf = exception => (exception?.response?.status === UNPROCESSABLE
  ? Object.values(exception.response.data?.errors ?? {})[0]?.[0] ?? null
  : null)

const classesFor = (tone, reason) => ({
  ...(tone === 'primary' ? {} : { confirmButton: `app-swal-confirm app-swal-confirm--${tone}` }),
  ...(reason ? REASON_CLASSES : {}),
})

export const useAppAlert = () => {
  const inform = (title, text) => Swal.fire(themed({ icon: 'info', title, text }))

  const succeed = (title, text) => Swal.fire(themed({ icon: 'success', title, text }))

  const fail = (title, text) => Swal.fire(themed({ icon: 'error', title, text }))

  const ask = async ({ title, text, confirmText = 'Confirm', cancelText = 'Cancel', tone = 'primary', action = null, reason = null, returnFocus = true }) => {
    const settle = async input => {
      try {
        return { result: await action(input) }
      } catch (exception) {
        const invalid = reason ? validationOf(exception) : null

        if (invalid === null)
          return { exception }

        Swal.showValidationMessage(invalid)

        return false
      }
    }

    const confirmWith = async input => {
      const outcome = await whileSpinning(() => settle(reason ? input.trim() : undefined))

      if (!returnFocus && outcome && !outcome.exception)
        Swal.update({ returnFocus: false })

      return outcome
    }

    const { isConfirmed, value } = await Swal.fire(themed({
      icon: 'warning',
      title,
      text,
      confirmButtonText: confirmText,
      showCancelButton: true,
      cancelButtonText: cancelText,
      reverseButtons: true,
      allowOutsideClick: () => !busy,
      allowEscapeKey: () => !busy,
      customClass: classesFor(tone, reason),
      ...(reason ? reasonInput(reason) : {}),
      preConfirm: action === null ? undefined : confirmWith,
    }))

    return { confirmed: isConfirmed === true, ...(isConfirmed && value && typeof value === 'object' ? value : {}) }
  }

  return { inform, succeed, fail, ask }
}
