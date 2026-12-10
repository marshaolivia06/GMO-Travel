<script setup>
import { ref, computed, watch } from 'vue'
import { useAuthStore } from '../../../../stores/auth'
import { useToastStore } from '../../../../stores/toast'
import { getMasterRateLimits, getTravelOrder } from '../../../travel-order/services/travelOrderService'
import { createTravelOrderExpenseReport, getPayForOthersRates, getTerConfig } from '../../services/travelExpenseReportService'
import ExpenseEntryDialog from './ExpenseEntryDialog.vue'
import TravelExpenseSummary from './TravelExpenseSummary.vue'

const props = defineProps({ modelValue: { type: Boolean, default: false }, item: { type: Object, default: null } })
const emit = defineEmits(['update:modelValue', 'submitted'])
const authStore = useAuthStore()
const toast = useToastStore()
const selectedDay = ref(null)

const tripTypeLabels = { group: 'Group Trip', individual: 'Individual Trip', annual_ticket: 'Annual Ticket' }
const normalize = value => String(value ?? '').trim().toLowerCase().replaceAll(' ', '_')
const tripTypeLabel = type => tripTypeLabels[normalize(type)] ?? type ?? '-'

const tripTypeColor = type => {
  const key = normalize(type)
  
  if (key === 'group')
    return 'info'

  if (key === 'annual_ticket')
    return 'success'

  return 'primary'
}

const toDate = value => {
  if (!value) return null
  const parsed = new Date(value)
  if (Number.isNaN(parsed.getTime())) return null
  parsed.setHours(0, 0, 0, 0)
  
  return parsed
}

const formatShort = date => date.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })
const shortTime = value => (value ? String(value).slice(0, 5) : null)
const formatLong = date => date.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' })

const info = computed(() => {
  const to = props.item
  if (!to) return null
  const start = toDate(to.departure_date)
  const end = toDate(to.return_date)
  const sameMonth = start && end && start.getMonth() === end.getMonth() && start.getFullYear() === end.getFullYear()
  let period = '-'

  if (start && end)
    period = sameMonth ? `${start.toLocaleDateString('en-GB', { day: '2-digit' })}–${end.toLocaleDateString('en-GB', { day: '2-digit' })} ${start.toLocaleDateString('en-GB', { month: 'short', year: 'numeric' })}` : `${formatShort(start)} – ${formatShort(end)}`
  const etd = shortTime(to.etd)
  const eta = shortTime(to.eta)
  
  return {
    expense_report_id: null,
    travel_order: to.to_number,
    employee: authStore.user?.name ?? null,
    trip_type: to.trip_type,
    travel_region: to.travel_region,
    purpose: to.purpose,
    route: to.travel_from && to.travel_to ? `${to.travel_from} - ${to.travel_to}` : null,
    period,
    etd,
    eta,
    schedule: etd || eta ? `ETD ${etd ?? '-'} - ETA ${eta ?? '-'}` : null,
  }
})

const fields = computed(() => {
  const data = info.value ?? {}
  
  return [
    { label: 'EXPENSE REPORT ID', value: data.expense_report_id },
    { label: 'TRAVEL ORDER', value: data.travel_order },
    { label: 'EMPLOYEE', value: data.employee },
    { label: 'TRIP TYPE', value: data.trip_type, type: 'trip_type' },
    { label: 'TRAVEL REGION', value: data.travel_region },
    { label: 'PURPOSE', value: data.purpose },
    { label: 'ROUTE', value: data.route },
    { label: 'PERIOD', value: data.period },
    { label: 'EFFECTIVE SCHEDULE', value: data.schedule },
  ]
})

const days = computed(() => {
  const start = toDate(props.item?.departure_date)
  const end = toDate(props.item?.return_date)
  if (!start || !end || end < start) return []
  const total = Math.round((end - start) / 86400000) + 1
  
  return Array.from({ length: total }, (_, index) => {
    const date = new Date(start)

    date.setDate(start.getDate() + index)

    let type = 'Stay'

    if (index === 0)
      type = 'Departure'
    else if (index === total - 1)
      type = 'Return'
    let time = null

    if (index === 0)
      time = info.value?.etd
    else if (index === total - 1)
      time = info.value?.eta
    
    return { key: index + 1, type, title: `Day ${index + 1} · ${type}`, subtitle: time ? `${formatLong(date)} · Effective ${time}` : formatLong(date), date: formatLong(date), iso: isoDate(date), effective: time }
  })
})

const close = () => emit('update:modelValue', false)
const expenseEntryOpen = ref(false)
const activeDay = ref(null)

const onSelectDay = day => {
  selectedDay.value = day.key
  activeDay.value = day
  expenseEntryOpen.value = true
}

const onViewSummary = () => { summaryOpen.value = true }
const expenses = ref({})
const isLastDay = computed(() => activeDay.value?.key === days.value.length)
const dayStatus = day => expenses.value[day.key]?.status ?? null
const allSaved = computed(() => days.value.length > 0 && days.value.every(day => dayStatus(day) === 'saved'))
const sumMeals = item => Object.values(item.meals ?? {}).reduce((sum, meal) => sum + (Number(meal.amount) || 0), 0)

const usedElsewhere = computed(() => {
  const others = Object.values(expenses.value).filter(item => item.day !== activeDay.value?.key)
  
  return { meals: others.reduce((sum, item) => sum + sumMeals(item), 0), pocket_money: others.reduce((sum, item) => sum + (Number(item.pocket_money?.amount) || 0), 0) }
})

const summaryOpen = ref(false)
const num = value => Number(value) || 0
const fileName = attachment => (Array.isArray(attachment) ? attachment[0] : attachment)?.name ?? null
const claimed = item => !!item && !item.paid_by_others && num(item.amount) > 0
const showOf = item => claimed(item) || item?.payment_mode === 'paid_by_other'

const toItem = (title, item, extra = {}) => {
  const payFor = Array.isArray(item.pay_for) ? item.pay_for : []
  
  return { title, amount: num(item.amount), currency: item.currency, manualReview: String(item?.currency ?? 'IDR') !== (entitlements.value?.currency ?? 'IDR'), note: item.description, attachment: fileName(item.attachment) ?? item.existing_attachment_name ?? '', file: Array.isArray(item.attachment) ? (item.attachment[0] ?? null) : (item.attachment ?? null), attachmentUrl: item.attachment_url ?? item.existing_attachment_url ?? null, paymentMode: item.payment_mode ?? 'myself', notClaimedByMe: item.payment_mode === 'paid_by_other', paidByName: item.paid_by_name ?? '', payForCount: payFor.length, eligible: item.payment_mode === 'paid_by_other' ? 0 : (payForEligibleOf(item, extra?.category) ?? undefined), ...extra }
}

// Urutan kategori per hari - sama seperti view detail setelah submit (TerClaimDetailModal)
const DAY_ITEM_ORDER = ['Breakfast', 'Lunch', 'Dinner', 'Pocket Money', 'Ticket', 'Accommodation', 'Laundry', 'Personal Telephone', 'Office Telephone', 'Tips', 'Transport', 'Other']

// Baris entitlement tetap yang tidak diinput user tetap tampil per hari (actual 0, eligible sesuai entitlement)
// agar Expense by Day sebelum submit sama seperti view setelah submit.
// different countries -> eligible manual review (null), sama seperti aturan payload submit
const virtualDayItem = (title, eligible, differentCountries = false) => ({ title, amount: 0, currency: entitlements.value?.currency ?? 'IDR', manualReview: differentCountries, note: '', attachment: '', file: null, attachmentUrl: null, paymentMode: 'myself', notClaimedByMe: false, paidByName: '', payForCount: 0, eligible: differentCountries ? null : eligible })

const summaryDays = computed(() => days.value.map(day => {
  const entry = expenses.value[day.key]
  if (!entry) return null

  const items = [
    ...['breakfast', 'lunch', 'dinner'].filter(key => showOf(entry.meals?.[key])).map(key => toItem(key[0].toUpperCase() + key.slice(1), entry.meals[key], { category: key })),
    showOf(entry.pocket_money) && toItem('Pocket Money', entry.pocket_money, { category: 'pocket_money' }),
    showOf(entry.ticket) && toItem('Ticket', entry.ticket),
    showOf(entry.accommodation) && toItem('Accommodation', entry.accommodation, { note: accommodationNoteOf(entry.accommodation) }),
    showOf(entry.laundry) && toItem('Laundry', entry.laundry),
    showOf(entry.telephone) && toItem('Personal Telephone', entry.telephone, { category: 'telephone' }),
    showOf(entry.office_telephone) && toItem('Office Telephone', entry.office_telephone),
    showOf(entry.tips) && toItem('Tips', entry.tips),
    ...(entry.transports ?? []).filter(item => showOf(item)).map(item => toItem('Transport', item)),
    ...(entry.others ?? []).filter(item => showOf(item)).map(item => toItem('Other', item)),
  ].filter(Boolean)

  // Entitlement tetap per hari: breakfast (kecuali hari Stay / Return >= 09:00), lunch, dinner,
  // pocket money & personal telephone - hanya bila belum diinput user
  const existing = new Set(items.map(item => item.title))
  const manualFixed = !!entry.different_countries
  const breakfastExcluded = day.type === 'Stay' || (day.type === 'Return' && day.effective && Number(String(day.effective).split(':')[0]) >= 9)
  const virtual = []
  if (!mealAtCost() && mealPerMealValue.value != null) {
    if (!breakfastExcluded && !existing.has('Breakfast')) virtual.push(virtualDayItem('Breakfast', mealPerMealValue.value, manualFixed))
    if (!existing.has('Lunch')) virtual.push(virtualDayItem('Lunch', mealPerMealValue.value, manualFixed))
    if (!existing.has('Dinner')) virtual.push(virtualDayItem('Dinner', mealPerMealValue.value, manualFixed))
  }
  if ((pocketDailyValue.value ?? 0) > 0 && !existing.has('Pocket Money')) virtual.push(virtualDayItem('Pocket Money', pocketDailyValue.value, manualFixed))
  if (!existing.has('Personal Telephone')) virtual.push(virtualDayItem('Personal Telephone', telephoneBudget.value, manualFixed))

  items.push(...virtual)
  items.sort((a, b) => DAY_ITEM_ORDER.indexOf(a.title) - DAY_ITEM_ORDER.indexOf(b.title))
  
  return { key: day.key, title: `Day ${day.key}`, date: day.date, effective: day.effective, type: day.type, items }
}).filter(Boolean))

const closeEntry = () => { expenseEntryOpen.value = false; selectedDay.value = null }

const onSelectDayFromEntry = ({ target, payload, hasData }) => {
  if (hasData) expenses.value[payload.day] = { ...payload, status: 'draft' }
  const targetDay = days.value.find(day => day.key === target)
  if (targetDay) onSelectDay(targetDay)
}

const onSaveExpense = payload => {
  expenses.value[payload.day] = { ...payload, status: 'saved' }

  const next = days.value.find(day => day.key === payload.day + 1)
  if (next) onSelectDay(next)
  else { closeEntry(); summaryOpen.value = true }
}

const submitting = ref(false)
const isoDate = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
const fileOf = attachment => (Array.isArray(attachment) ? attachment[0] : attachment) ?? null
const expenseIncluded = item => claimed(item) || item?.payment_mode === 'paid_by_other'

const mealPerMealValue = computed(() => { const value = entitlements.value?.meal_limit_per_meal 

  return value == null ? null : Number(value) })

const pocketBudgetValue = computed(() => { const value = entitlements.value?.pocket_money_limit 

  return value == null ? null : Number(value) })

const pocketDailyValue = computed(() => { const value = entitlements.value?.daily_allowance 

  return value == null ? null : Number(value) })

const isFixedCategory = category => ['breakfast', 'lunch', 'dinner', 'pocket_money', 'telephone'].includes(category)

// Eligible per item mengikuti tampilan UI: fixed basis dari entitlement, receipt-based dari eligible estimate;
// paid by other = null (tidak diklaim) dan currency beda tujuan = null (manual OC review)
const eligibleOfExpense = (item, category) => {
  if (item?.payment_mode === 'paid_by_other') return null
  if (String(item?.currency ?? 'IDR') !== (entitlements.value?.currency ?? 'IDR')) return null
  if (item?.payment_mode === 'pay_for_others' && isFixedCategory(category)) return null
  if (['breakfast', 'lunch', 'dinner'].includes(category)) { if (category === 'dinner' && item?.dinner_type === 'Dinner at Hotel') { const value = terConfig.value?.hotel_dinner?.per_day 

    return value == null || String(item?.currency ?? 'IDR') !== (terConfig.value?.hotel_dinner?.currency ?? 'IDR') ? null : Number(value) } 

  return mealAtCost() ? null : mealPerMealValue.value }
  if (category === 'pocket_money') return pocketDailyValue.value
  if (category === 'telephone') return telephoneBudget.value
  
  return num(item?.eligible_estimate) || null
}

const mealAtCost = () => entitlements.value?.meal_basis === 'at_cost' && mealPerMealValue.value == null

// Catatan akomodasi di summary: hotel = nama + tipe kamar; friend house = host + alamat + relasi
const accommodationNoteOf = item => (item?.stay_type === 'friend_house'
  ? [item.hotel_name && `Host: ${item.hotel_name}`, item.room_type && `Address: ${item.room_type}`, item.hotel_standard && `Relationship: ${item.hotel_standard}`].filter(Boolean).join(' · ')
  : [item?.hotel_name, item?.room_type].filter(Boolean).join(' · ')) || item?.description || ''

const toExpense = (dayKey, category, item, extra = {}, files = []) => {
  const file = fileOf(item?.attachment)
  const key = `${dayKey}-${category}${extra.item_index ? `-${extra.item_index}` : ''}`

  const expense = {
    category,
    item_index: extra.item_index ?? 1,
    kind: extra.kind ?? null,
    description: item.description ?? null,
    currency: item.currency ?? 'IDR',
    actual_amount: num(item.amount),
    eligible_amount: eligibleOfExpense(item, category),
    manual_review: String(item?.currency ?? 'IDR') !== (entitlements.value?.currency ?? 'IDR'),
    payment_mode: item.payment_mode ?? 'myself',
    paid_by: item.paid_by ?? null,
    paid_for: Array.isArray(item.pay_for) ? item.pay_for : [],
    dinner_type: item.dinner_type ?? null,
    justification: item.justification ?? null,
    hotel_name: item.hotel_name ?? null,
    room_type: item.room_type ?? null,
    hotel_standard: item.hotel_standard ?? null,
    attachment_key: file ? key : null,
    existing_attachment_path: item.existing_attachment_path ?? null,
    existing_attachment_name: item.existing_attachment_name ?? null,
    existing_attachment_url: item.existing_attachment_url ?? null,
  }

  if (expense.attachment_key && file) files.push({ key, file })
  
  return expense
}

const buildDayExpenses = (dayKey, entry, files, day = null) => {
  const list = []

  const push = (category, item, extra = {}) => { if (expenseIncluded(item)) list.push(toExpense(dayKey, category, item, extra, files)) }

  ;['breakfast', 'lunch', 'dinner'].forEach(meal => push(meal, entry.meals?.[meal], { dinner_type: meal === 'dinner' ? entry.meals?.[meal]?.dinner_type ?? null : null, justification: meal === 'dinner' ? entry.meals?.[meal]?.justification ?? null : null }))
  push('pocket_money', entry.pocket_money)
  push('ticket', entry.ticket, { kind: [entry.ticket?.ticket_type, entry.ticket?.ticket_class].filter(Boolean).join(' - ') || null })
  push('accommodation', entry.accommodation, { kind: entry.accommodation?.stay_type === 'friend_house' ? 'friend_house' : null })
  push('laundry', entry.laundry)
  push('telephone', entry.telephone)
  push('office_telephone', entry.office_telephone)
  push('tips', entry.tips)
  ;(entry.transports ?? []).forEach((item, index) => push('transport', item, { item_index: index + 1, kind: item.kind === 'perjalanan' || item.kind === 'others' ? 'travel' : item.kind ?? 'travel' }))
  ;(entry.others ?? []).forEach((item, index) => push('other', item, { item_index: index + 1 }))

  // Entitlement tetap per hari tetap direkam walaupun tidak diklaim (eligible akumulasi per hari di summary)
  const virtualFixed = (category, eligible) => {
    if (eligible == null || list.some(expense => expense.category === category)) return
    list.push({ category, item_index: 1, kind: null, description: null, currency: entitlements.value?.currency ?? 'IDR', actual_amount: 0, eligible_amount: entry.different_countries ? null : eligible, manual_review: !!entry.different_countries, payment_mode: 'myself', paid_by: null, paid_for: [], dinner_type: null, justification: null, hotel_name: null, room_type: null, hotel_standard: null, attachment_key: null })
  }

  if (!mealAtCost() && mealPerMealValue.value != null) {
    // SK: breakfast tidak eligible saat hari Stay (disediakan hotel) & Return dengan jam >= 09:00
    const breakfastExcluded = !!day && (day.type === 'Stay' || (day.type === 'Return' && day.effective && Number(String(day.effective).split(':')[0]) >= 9))
    if (!breakfastExcluded) virtualFixed('breakfast', mealPerMealValue.value)
    virtualFixed('lunch', mealPerMealValue.value)
    virtualFixed('dinner', mealPerMealValue.value)
  }
  if ((pocketDailyValue.value ?? 0) > 0) virtualFixed('pocket_money', pocketDailyValue.value)
  virtualFixed('telephone', telephoneBudget.value)
  
  return list
}

const buildTerPayload = files => days.value.map(day => {
  const entry = expenses.value[day.key]
  if (!entry) return null
  const dayExpenses = buildDayExpenses(day.key, entry, files, day)
  if (!dayExpenses.length) return null
  
  return { day_number: day.key, date: day.iso, type: String(day.type ?? 'stay').toLowerCase(), effective_time: day.effective ?? null, different_countries: !!entry.different_countries, expenses: dayExpenses }
}).filter(Boolean)

// Draft & submit memakai payload yang sama - draft boleh hanya sebagian hari yang terisi.
// Setelah draft/submit, semua modal ditutup dan kembali ke index
const saveTer = async action => {
  if (submitting.value) return
  submitting.value = true
  try {
    const files = []
    const payloadDays = buildTerPayload(files)
    if (!payloadDays.length) {
      toast.error(action === 'draft' ? 'No expense has been filled in yet.' : 'No expense has been claimed yet.')
      
      return
    }
    await createTravelOrderExpenseReport(travelOrderId.value, action, payloadDays, files)
    if (action === 'draft') savedAsDraft.value = true
    toast.success(action === 'draft' ? 'Travel Expense Report draft has been saved successfully.' : 'Travel Expense Report has been submitted successfully.')
    summaryOpen.value = false
    close()
    emit('submitted')
  } catch (err) {
    toast.error(err.response?.data?.message || err.response?.data?.error || (action === 'draft' ? 'Failed to save the draft.' : 'Failed to submit the Travel Expense Report.'))
  } finally {
    submitting.value = false
  }
}

const onSubmitExpense = () => saveTer('submit')


// Tombol Draft di dialog hari: simpan progres ke backend, tutup semua modal, kembali ke index
const onSaveDraft = payload => {
  expenses.value[payload.day] = { ...payload, status: 'draft' }
  closeEntry()
  saveTer('draft')
}

// Resume draft: hidupkan kembali rincian yang tersimpan ke state per hari
const hydrateDraft = () => {
  const ter = props.item?.ter
  if (!ter || (!ter.days?.length && !ter.expenses?.length)) return

  const byDay = {}

  ;(ter.days ?? []).forEach(day => {
    byDay[day.day_number] = { day: day.day_number, status: 'saved', different_countries: !!day.different_countries, meals: {}, pocket_money: null, ticket: null, accommodation: null, laundry: null, tips: null, telephone: null, office_telephone: null, transports: [], others: [] }
  })
  ;(ter.expenses ?? []).forEach(row => {
    const entry = byDay[row.day_number]
    if (!entry) return

    const item = {
      currency: row.currency ?? 'IDR',
      amount: row.actual_amount != null && Number(row.actual_amount) > 0 ? String(row.actual_amount) : '',
      description: row.description ?? '',
      paid_by_others: false,
      attachment: null,
      existing_attachment_path: row.attachment_path ?? null,
      existing_attachment_name: row.attachment_name ?? null,
      existing_attachment_url: row.attachment_url ?? null,
      payment_mode: row.payment_mode ?? 'myself',
      paid_by: row.paid_by ?? null,
      paid_by_name: row.payer?.name ?? '',
      pay_for: Array.isArray(row.paid_for) ? row.paid_for : [],
      eligible_estimate: row.eligible_amount != null ? String(row.eligible_amount) : '',
    }

    if (['breakfast', 'lunch', 'dinner'].includes(row.category)) {
      if (row.category === 'dinner') { item.dinner_type = row.dinner_type ?? 'Regular Dinner'; item.justification = row.justification ?? '' }
      entry.meals[row.category] = item
    } else if (row.category === 'pocket_money') entry.pocket_money = item
    else if (row.category === 'ticket') { item.ticket_type = row.kind ?? ''; entry.ticket = item }
    else if (row.category === 'accommodation') { item.stay_type = row.kind === 'friend_house' ? 'friend_house' : 'hotel'; item.hotel_name = row.hotel_name ?? ''; item.room_type = row.room_type ?? ''; item.hotel_standard = row.hotel_standard ?? ''; entry.accommodation = item }
    else if (row.category === 'laundry') entry.laundry = item
    else if (row.category === 'tips') entry.tips = item
    else if (row.category === 'telephone') entry.telephone = item
    else if (row.category === 'office_telephone') entry.office_telephone = item
    else if (row.category === 'transport') entry.transports.push({ ...item, kind: row.kind === 'others' ? 'travel' : (row.kind ?? 'travel') })
    else if (row.category === 'other') entry.others.push(item)
  })
  Object.entries(byDay).forEach(([key, entry]) => { expenses.value[key] = entry })
}

const entitlements = ref(null)
const terConfig = ref(null)

const loadEntitlements = async () => {
  entitlements.value = null

  const item = props.item
  if (!item?.region_id || !item?.departure_date || !item?.return_date) return
  try {
    const response = await getMasterRateLimits({ region_id: item.region_id, destination: item.travel_to, departure_date: item.departure_date, return_date: item.return_date })

    entitlements.value = response?.data ?? response ?? null
  } catch { entitlements.value = null }
}

// Aturan TER dari master (fallback hardcoded dipakai hanya bila master belum terisi)
const loadTerConfig = async () => {
  terConfig.value = null

  const item = props.item
  if (!item?.region_id) return
  try {
    const response = await getTerConfig({ region_id: item.region_id })

    terConfig.value = response?.data ?? response ?? null
  } catch { terConfig.value = null }
}

const telephoneBudget = computed(() => Number(terConfig.value?.personal_phone?.per_day ?? 15000))

const isGroupTrip = computed(() => normalize(props.item?.trip_type) === 'group')

// Untuk resume draft: item.id adalah id TER, bukan id Travel Order
const travelOrderId = computed(() => props.item?.travel_order_id ?? props.item?.id)

// Chip status di kartu info: New (claim baru) / Draft (sudah ada draft) / Revision Required
const savedAsDraft = ref(false)

const statusChip = computed(() => {
  const status = normalize(props.item?.ter?.status)
  if (status === 'revision_required') return { text: 'Revision Required', color: 'info' }
  if (status === 'draft' || savedAsDraft.value) return { text: 'Draft', color: 'secondary' }
  
  return { text: 'New', color: 'warning' }
})

const group = ref(null)

const loadGroup = async () => {
  group.value = null
  if (!isGroupTrip.value || !travelOrderId.value) return
  try {
    const response = await getTravelOrder(travelOrderId.value)

    group.value = response?.data?.group ?? response?.group ?? null
  } catch { group.value = null }
}

const groupMembers = computed(() => (group.value?.members ?? []).map(member => ({
  id: Number(member.user_id ?? member.user?.id),
  name: member.user?.name ?? '-',
  roles: (member.user?.roles ?? []).map(role => role?.name ?? role),
  department: member.department_name ?? 'No Department',
})))

// Rate per anggota group (sesuai grade) - dipakai hitung eligible Pay for Others live di form & summary
const payRates = ref(null)

const loadPayRates = async () => {
  payRates.value = null
  if (!isGroupTrip.value || !travelOrderId.value) return
  try {
    const response = await getPayForOthersRates(travelOrderId.value)

    payRates.value = response?.data ?? response ?? null
  } catch { payRates.value = null }
}


// Eligible pay_for_others kategori fixed: jumlah jatah payer + semua yang dicakup (cap = actual).
// Angka sama dengan hitungan backend saat save - rate tidak ditemukan -> undefined (fallback actual)
const payForEligibleOf = (item, category) => {
  if (!payRates.value || item?.payment_mode !== 'pay_for_others') return undefined
  const me = Number(authStore.user?.id)
  const people = [me, ...(Array.isArray(item.pay_for) ? item.pay_for.map(Number) : [])]
  const members = payRates.value.members ?? {}
  const rates = people.map(id => members[String(id)] ?? members[id])
  if (rates.some(rate => rate == null)) return undefined
  let total = 0
  if (category === 'telephone') total = Number(payRates.value.telephone_per_day ?? 0) * people.length
  else if (category === 'dinner' && item.dinner_type === 'Dinner at Hotel') total = Number(payRates.value.hotel_dinner_per_day ?? 0) * people.length
  else if (['breakfast', 'lunch', 'dinner', 'pocket_money'].includes(category)) total = rates.reduce((sum, rate) => sum + Number(category === 'pocket_money' ? rate.daily_allowance : rate.meal_limit_per_meal), 0)
  else return undefined
  
  return Math.min(num(item.amount), total)
}

watch(() => props.modelValue, open => { if (open) { selectedDay.value = null; expenses.value = {}; hydrateDraft(); loadEntitlements(); loadTerConfig(); loadGroup(); loadPayRates() } else selectedDay.value = null })
</script>

<template>
  <VDialog
    :model-value="modelValue"
    max-width="1000"
    scrollable
    @update:model-value="emit('update:modelValue', $event)"
  >
    <VCard rounded="lg">
      <div class="d-flex align-center justify-space-between px-4 py-3">
        <span class="text-h6 font-weight-bold">Travel Expense Report</span>
        <VBtn
          icon="ri-close-line"
          variant="text"
          size="small"
          @click="close"
        />
      </div>
      <VDivider />
      <VCardText class="pa-4">
        <VCard
          rounded="lg"
          elevation="0"
          border
          class="mb-4"
        >
          <div class="d-flex align-center justify-space-between px-4 py-3">
            <span class="text-subtitle-1 font-weight-bold">Travel and Report Information</span>
            <VChip
              :color="statusChip.color"
              variant="tonal"
              size="small"
            >
              {{ statusChip.text }}
            </VChip>
          </div>
          <VDivider />
          <div class="pa-4">
            <VRow
              no-gutters
              class="border rounded-lg overflow-hidden"
            >
              <VCol
                v-for="(field, index) in fields"
                :key="field.label"
                cols="6"
                class="px-4 py-3"
                :class="[{ 'border-e': index % 2 === 0, 'border-b': index < fields.length - 1 }]"
              >
                <div class="text-caption text-medium-emphasis">
                  {{ field.label }}
                </div>
                <VChip
                  v-if="field.type === 'trip_type' && field.value"
                  :color="tripTypeColor(field.value)"
                  variant="tonal"
                  size="small"
                  class="mt-1"
                >
                  {{ tripTypeLabel(field.value) }}
                </VChip>
                <div
                  v-else
                  class="text-body-2 font-weight-bold mt-1"
                >
                  {{ field.value || '-' }}
                </div>
              </VCol>
              <VCol
                v-if="fields.length % 2 === 1"
                cols="6"
              />
            </VRow>
          </div>
        </VCard>
        <VCard
          rounded="lg"
          elevation="0"
          border
        >
          <div class="d-flex align-center justify-space-between px-4 py-3">
            <span class="text-subtitle-1 font-weight-bold">Expense by Day</span>
            <span class="text-caption text-medium-emphasis">Select a day to continue expense entry.</span>
          </div>
          <VDivider />
          <div class="d-flex flex-wrap ga-3 pa-4">
            <span
              v-if="!days.length"
              class="text-body-2 text-medium-emphasis"
            >No travel days found</span>
            <VCard
              v-for="day in days"
              :key="day.key"
              link
              rounded="lg"
              variant="text"
              class="px-3 py-2"
              :class="[selectedDay === day.key ? 'bg-white elevation-2' : 'bg-grey-lighten-3']"
              @click="onSelectDay(day)"
            >
              <div class="text-body-2 font-weight-bold">
                {{ day.title }}
              </div>
              <div class="text-body-2 text-medium-emphasis">
                {{ day.subtitle }}
              </div>
            </VCard>
          </div>
          <VDivider />
          <div class="d-flex justify-end pa-4 bg-grey-lighten-5">
            <VBtn
              color="primary"
              variant="flat"
              rounded="md"
              class="text-none font-weight-semibold"
              :disabled="!allSaved"
              @click="onViewSummary"
            >
              View Summary
            </VBtn>
          </div>
        </VCard>
      </VCardText>
      <ExpenseEntryDialog
        v-model="expenseEntryOpen"
        :day="activeDay"
        :total-days="days.length"
        :initial="expenses[activeDay?.key]"
        :is-last="isLastDay"
        :used-elsewhere="usedElsewhere"
        :entitlements="entitlements"
        :ter-config="terConfig"
        :pay-rates="payRates"
        :ticket-arrangement="item?.ticket_arrangement"
        :accommodation-arrangement="item?.accommodation_arrangement"
        :group-members="groupMembers"
        :is-group="isGroupTrip"
        :travel-from="item?.travel_from ?? ''"
        :travel-to="item?.travel_to ?? ''"
        @save="onSaveExpense"
        @draft="onSaveDraft"
        @select-day="onSelectDayFromEntry"
      />
      <VDialog
        v-model="summaryOpen"
        max-width="1280"
        width="90%"
      >
        <TravelExpenseSummary
          :days="summaryDays"
          :total-days="days.length"
          :entitlements="entitlements"
          :ter-config="terConfig"
          :advance-meal="item?.advance_meal_allowance ?? 0"
          :advance-pocket="item?.advance_pocket_money ?? 0"
          :advance-currency="item?.advance_currency ?? 'IDR'"
          @back="summaryOpen = false"
          @submit="onSubmitExpense"
        />
      </VDialog>
    </VCard>
  </VDialog>
</template>
