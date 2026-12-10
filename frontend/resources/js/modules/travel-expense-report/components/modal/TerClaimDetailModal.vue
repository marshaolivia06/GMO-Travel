<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { legRouteStatus } from '../../../annual-ticket/utils/routeStatus'
import { getTravelExpenseReportPdf } from '../../services/travelExpenseReportService'
import NoteModal from '../../../travel-order/components/modal/NoteModal.vue'
import { useToastStore } from '../../../../stores/toast'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  report: { type: Object, default: null },
  processing: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue', 'process', 'revision'])

// Tahap Account Payable -> PDF-only; tahap lain (termasuk Supervisor/Sect Head Finance & Treasury) dapat tab View + Document
const pdfOnly = computed(() => !!props.report?.stage_ap_only)

// Tahap Finance & Treasury (Supervisor check / Sect Head approve) -> layout khusus:
// tanpa distribution, ada Employee Bank Account & Consolidated Settlement Calculation
const stageTreasury = computed(() => !!props.report?.stage_treasury)

// Rate (IDR per 1 unit currency) hasil validasi Treasury Reviewer - IDR selalu fix 1
const rates = ref({})

const compareCurrency = (a, b) => {
  if (a.currency === 'IDR')
    return -1

  if (b.currency === 'IDR')
    return 1

  return a.currency.localeCompare(b.currency)
}

const consolidatedRows = computed(() => settlementGroups.value.map(group => {
  const net = Math.round((group.totalEligible - group.advance) * 100) / 100
  const isIdr = group.currency === 'IDR'
  const rate = isIdr ? 1 : Number(rates.value[group.currency] ?? 0) || 0
  const amount = Math.round(net * rate * 100) / 100
  
  let type = 'balanced'

  if (net > 0)
    type = 'reimburse'
  else if (net < 0)
    type = 'return'

  return { currency: group.currency, isIdr, net, type, rate, amount }
}))

const consolidatedTotal = computed(() => consolidatedRows.value.reduce((sum, row) => sum + row.amount, 0))

// Reviewer (tahap check) boleh mengisi rate; approver hanya melihat; IDR fix 1 tidak bisa diubah
const rateEditable = currency => canProcess.value && r.value.stage_action === 'check' && currency !== 'IDR'
const setRate = (currency, value) => { rates.value = { ...rates.value, [currency]: value } }


// Rate ditampilkan dengan pemisah ribuan gaya rupiah (16.500.000); input hanya menerima digit
const displayRate = currency => {
  const value = rates.value[currency]

  return value === '' || value == null ? '' : new Intl.NumberFormat('id-ID').format(Number(value))
}

const setRateFromInput = (currency, value) => {
  const digits = String(value ?? '').replace(/\D/g, '')

  setRate(currency, digits === '' ? '' : Number(digits))
}

const toast = useToastStore()
const r = computed(() => props.report ?? {})
const ticket = computed(() => r.value.annual_ticket ?? {})
const legs = computed(() => ticket.value.legs ?? [])
const isReimbursement = computed(() => r.value.claim_type === 'ticket_reimbursement')
const isAnnualTicket = computed(() => (r.value.source_type ?? 'annual_ticket') === 'annual_ticket')
const isTravelOrder = computed(() => !isAnnualTicket.value)
const sourceLabel = computed(() => isAnnualTicket.value ? 'ANNUAL TICKET' : 'TRAVEL ORDER')
const arrangementLabel = computed(() => ticket.value.ticket_arrangement === 'Direct Payment' ? 'Direct Payment' : `${ticket.value.ticket_arrangement || 'Booked by Company'} - Excess`)
const claimType = computed(() => isReimbursement.value ? 'Ticket Reimbursement' : 'Employee Excess Settlement')

// ===== Travel Order TER: Report Information + Claimed Expense (bentuk sama seperti TravelExpenseSummary) =====
const order = computed(() => r.value.travel_order ?? {})
const periodLabel = computed(() => order.value.departure_date && order.value.return_date ? `${formatDate(order.value.departure_date)} - ${formatDate(order.value.return_date)}` : '-')
const normalizeValue = value => String(value ?? '').trim().toLowerCase()
const tripTypeLabel = type => ({ group: 'Group Trip', individual: 'Individual Trip', annual_ticket: 'Annual Ticket' })[normalizeValue(type)] ?? type ?? '-'

const tripTypeColor = type => {
  const key = normalizeValue(type)

  if (key === 'group')
    return 'info'

  if (key === 'annual_ticket')
    return 'success'

  return 'primary'
}

const CATEGORY_LABELS = { breakfast: 'Breakfast', lunch: 'Lunch', dinner: 'Dinner', pocket_money: 'Pocket Money', ticket: 'Ticket', accommodation: 'Accommodation', laundry: 'Laundry', telephone: 'Personal Telephone', office_telephone: 'Office Telephone', tips: 'Tips', transport: 'Transport', other: 'Other' }
const MEAL_LABELS = ['Breakfast', 'Lunch', 'Dinner']

const categoryName = key => { const name = CATEGORY_LABELS[key] ?? key 

  return MEAL_LABELS.includes(name) ? 'Meals' : name }

const itemTitle = row => { const base = CATEGORY_LABELS[row.category] ?? row.category 

  return row.item_index > 1 ? `${base} ${row.item_index}` : base }

const claimedItems = computed(() => {
  const order = ['breakfast', 'lunch', 'dinner', 'pocket_money', 'ticket', 'accommodation', 'laundry', 'telephone', 'office_telephone', 'tips', 'transport', 'other']


  // SK: breakfast tidak eligible saat hari Stay (disediakan hotel) & Return dengan jam >= 09:00 - tidak ditampilkan & tidak dihitung
  const excludedDays = new Set((r.value.days ?? []).filter(day => {
    const type = String(day?.type ?? '').toLowerCase()
    
    return type === 'stay' || (type === 'return' && day?.effective_time && Number(String(day.effective_time).split(':')[0]) >= 9)
  }).map(day => Number(day.day_number)))

  
  return (r.value.expenses ?? []).map(row => ({
    ...row,
    title: itemTitle(row),
    amount: Number(row.actual_amount || 0),
    currency: row.currency ?? 'IDR',
    eligible: row.eligible_amount == null ? null : Number(row.eligible_amount),
    notClaimedByMe: row.payment_mode === 'paid_by_other',
    paidByName: row.payer?.name ?? '',
    payForCount: Array.isArray(row.paid_for) ? row.paid_for.length : 0,
    attachment: row.attachment_name ?? '',
    attachmentUrl: row.attachment_url ?? '',
  })).filter(item => !(item.category === 'breakfast' && excludedDays.has(Number(item.day_number)))).sort((a, b) => (a.day_number - b.day_number) || (order.indexOf(a.category) - order.indexOf(b.category)) || ((a.item_index ?? 1) - (b.item_index ?? 1)))
})

const expenseDays = computed(() => {
  const byDay = {}

  claimedItems.value.forEach(item => {
    if (!byDay[item.day_number])
      byDay[item.day_number] = []
    byDay[item.day_number].push(item)
  })
  
  return Object.keys(byDay).map(Number).sort((a, b) => a - b).map(key => {
    const meta = (r.value.days ?? []).find(day => Number(day.day_number) === key) ?? {}
    
    return { key, title: `Day ${key}`, date: meta.date ?? '', type: meta.type ?? '', effective: meta.effective_time ?? '', items: byDay[key] }
  })
})

const distribution = computed(() => {
  const groups = {}

  claimedItems.value.filter(item => item.amount > 0).forEach(item => {
    const group = groups[item.currency] ??= { currency: item.currency, categories: {} }
    const name = categoryName(item.category)

    group.categories[name] = (group.categories[name] ?? 0) + item.amount
  })
  
  return Object.values(groups).map(group => {
    const rows = Object.entries(group.categories).map(([name, amount]) => ({ name, amount })).sort((a, b) => b.amount - a.amount)
    
    return { currency: group.currency, rows, total: rows.reduce((sum, row) => sum + row.amount, 0) }
  }).sort(compareCurrency)
})

const expandedDays = ref([])
const expandedItems = ref([])
const toggleDay = key => { const index = expandedDays.value.indexOf(key); if (index >= 0) expandedDays.value.splice(index, 1); else expandedDays.value.push(key) }
const toggleItem = key => { const index = expandedItems.value.indexOf(key); if (index >= 0) expandedItems.value.splice(index, 1); else expandedItems.value.push(key) }
const dayEligibleTotal = day => day.items.reduce((sum, item) => sum + (item.notClaimedByMe ? 0 : (item.eligible ?? item.amount)), 0)

// Travel Expense Settlement per currency - sama seperti summary sebelum submit & PDF:
// A. Fixed Entitlement (kategori entitlement tetap), B. Receipt-Based Expenses (sisanya)
const SETTLEMENT_FIXED_NAMES = ['Meals', 'Pocket Money', 'Personal Telephone', 'Office Telephone']

const settlementCategoryName = item => { const name = CATEGORY_LABELS[item.category] ?? item.category 

  return MEAL_LABELS.includes(name) ? 'Meals' : name }

const settlementGroups = computed(() => {
  const groups = {}

  claimedItems.value.forEach(item => {
    const currency = item.currency ?? 'IDR'

    if (!groups[currency])
      groups[currency] = []
    groups[currency].push(item)
  })

  // Currency advance mengikuti Travel Order (IDR domestic, SGD/USD untuk LN)
  const advanceCurrency = order.value.advance?.currency ?? 'IDR'
  const advanceMeal = Number(order.value.advance?.meal_allowance ?? 0) || 0
  const advancePocket = Number(order.value.advance?.pocket_money ?? 0) || 0

  return Object.entries(groups)
    .map(([currency, items]) => {
      const hasAdvance = currency === advanceCurrency
      const fixedMap = {}
      const receiptMap = {}

      items.forEach(item => {
        const name = settlementCategoryName(item)
        const bucket = SETTLEMENT_FIXED_NAMES.includes(name) ? fixedMap : receiptMap
        const eligible = item.notClaimedByMe ? 0 : (item.eligible ?? item.amount)
        if (bucket[name]) { bucket[name].actual += item.amount; bucket[name].eligible += eligible } else bucket[name] = { name, actual: item.amount, eligible }
      })

      const fixedRows = Object.values(fixedMap)
      const receiptRows = Object.values(receiptMap)
      const fixedTotal = fixedRows.reduce((sum, row) => sum + row.eligible, 0)
      const receiptTotal = receiptRows.reduce((sum, row) => sum + row.eligible, 0)
      const totalEligible = fixedTotal + receiptTotal
      const advance = hasAdvance ? advanceMeal + advancePocket : 0
      const balance = advance - totalEligible

      let settlement

      if (balance > 0)
        settlement = { title: 'Return to Company', chip: 'Employee → Company', note: 'The employee must return the unused Travel Advance to the company.', amount: balance, tone: 'warning' }
      else if (balance < 0)
        settlement = { title: 'Reimburse to Employee', chip: 'Company → Employee', note: 'The company will reimburse the remaining eligible expense to the employee.', amount: Math.abs(balance), tone: 'success' }
      else
        settlement = { title: 'No Settlement Required', chip: 'Balanced', note: 'The Travel Advance received matches the total eligible expense.', amount: 0, tone: 'success' }

      return { currency, hasAdvance, fixedRows, receiptRows, fixedTotal, receiptTotal, totalEligible, advanceMeal: hasAdvance ? advanceMeal : 0, advancePocket: hasAdvance ? advancePocket : 0, advance, settlement }
    })
    .sort(compareCurrency)
})

const openSettlementDetails = ref([])
const toggleSettlementDetail = currency => { const index = openSettlementDetails.value.indexOf(currency); if (index >= 0) openSettlementDetails.value.splice(index, 1); else openSettlementDetails.value.push(currency) }
const openAdvanceDetails = ref([])
const toggleAdvanceDetail = currency => { const index = openAdvanceDetails.value.indexOf(currency); if (index >= 0) openAdvanceDetails.value.splice(index, 1); else openAdvanceDetails.value.push(currency) }

// Preview lampiran dalam modal - image ditampilkan langsung, PDF via iframe, jenis lain hanya info
const previewOpen = ref(false)
const previewName = ref('')
const previewUrl = ref('')
const previewKind = ref('')

const openAttachment = item => {
  const url = item.attachmentUrl
  if (!url) return
  previewName.value = item.attachment || 'attachment'

  const ext = String(url.split('?')[0].split('.').pop()).toLowerCase()

  if (['jpg', 'jpeg', 'png'].includes(ext))
    previewKind.value = 'image'
  else if (ext === 'pdf')
    previewKind.value = 'pdf'
  else
    previewKind.value = ''
  previewUrl.value = url
  previewOpen.value = true
}

const closePreview = () => { previewUrl.value = ''; previewName.value = ''; previewKind.value = ''; previewOpen.value = false }

const close = () => emit('update:modelValue', false)

// IDR tanpa desimal; currency lain (SGD/USD/dll) selalu 2 desimal
const formatMoney = (value, currency = 'IDR') => `${(currency === 'IDR' || !currency ? new Intl.NumberFormat('id-ID') : new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })).format(Number(value || 0))}`


// Minus ditulis sebelum kode mata uang: - IDR 84.000 (bukan IDR -84.000)
const formatMoneyWithCurrency = (value, currency) => {
  const amount = Number(value || 0)

  return `${amount < 0 ? '-' : ''}${currency ?? 'IDR'} ${formatMoney(Math.abs(amount), currency)}`
}

const formatDate = date => {
  if (!date) return '-'
  const parsed = new Date(date)
  
  return Number.isNaN(parsed.getTime()) ? '-' : parsed.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })
}

const legDate = leg => formatDate(leg.reschedule_date ?? leg.travel_date)
const routeStatus = leg => legRouteStatus(ticket.value, leg)

// Fare reference - sama seperti yang diisi GMO dan ditampilkan saat claim
const directionLegs = direction => legs.value.filter(leg => leg.direction === direction)

const fareRows = computed(() => (ticket.value.fare_references ?? []).map(reference => {
  const legCount = directionLegs(reference.direction).length
  const firstLeg = directionLegs(reference.direction)[0]
  
  return {
    direction: reference.direction === 'departure' ? 'Departure' : 'Return',
    route: firstLeg ? `${firstLeg.travel_from} - ${firstLeg.travel_to}` : '-',
    fare: reference.fare_amount,
    currency: reference.currency ?? 'IDR',
    legs: legCount,
    subtotal: Number(reference.fare_amount || 0) * legCount,
    operator: reference.operator_name,
  }
}))

const totalMaxFare = computed(() => fareRows.value.reduce((sum, row) => sum + row.subtotal, 0))

// Tab Document - PDF di-fetch sebagai blob sekali per pembukaan modal
const tab = ref('view')
const pdfUrl = ref(null)
const pdfLoading = ref(false)
const pdfAttempted = ref(false)

const loadPdf = async () => {
  if (!r.value.id || pdfUrl.value || pdfLoading.value) return
  pdfLoading.value = true
  try {
    const blob = await getTravelExpenseReportPdf(r.value.id)

    pdfUrl.value = URL.createObjectURL(blob)
  } catch (error) {
    toast.error(error?.response?.data?.message || 'Failed to load the PDF.')
  } finally {
    pdfLoading.value = false
    pdfAttempted.value = true
  }
}

const openPdfNewTab = () => pdfUrl.value && window.open(pdfUrl.value, '_blank', 'noopener')

// Aksi approver di dalam modal view - sama seperti module lain:
// Revision -> modal remark (NoteModal) lalu konfirmasi, Review/Approve -> langsung konfirmasi
const canProcess = computed(() => !!props.report?.can_process)
const revisionMeta = { action: 'revision', title: 'Return for Revision', label: 'Remark', button: 'Revision', color: 'warning', requireEvidence: false }
const noteDialog = ref(false)

const requestProcess = () => {
  const action = r.value.stage_action === 'check' ? 'check' : 'approve'


  // Treasury Reviewer mengirim rate yang sudah divalidasi bersama aksi check
  emit('process', action, action === 'check' && stageTreasury.value ? { ...rates.value } : null)
}

const handleNoteSubmit = ({ text }) => emit('revision', text)

watch(tab, value => { if (value === 'pdf') loadPdf() })

// flush post: props.report ter-update dulu sebelum tab di-set saat modal dibuka
watch(() => [props.modelValue, props.report?.id], ([open]) => {
  if (open) {
    tab.value = pdfOnly.value ? 'pdf' : 'view'
    pdfLoading.value = false
    pdfAttempted.value = false
    pdfUrl.value = null
    noteDialog.value = false
    expandedDays.value = []
    expandedItems.value = []
    rates.value = { ...(props.report?.treasury_rates ?? {}) }

    // Tab bisa saja sudah 'pdf' dari sesi sebelumnya sehingga watch(tab) tidak terpicu - fetch langsung
    if (pdfOnly.value) loadPdf()
    
    return
  }

  if (pdfUrl.value) {
    URL.revokeObjectURL(pdfUrl.value)
    pdfUrl.value = null
  }
}, { flush: 'post' })

onBeforeUnmount(() => {
  if (pdfUrl.value) URL.revokeObjectURL(pdfUrl.value)
})
</script>

<template>
  <VDialog
    :model-value="modelValue"
    max-width="1400"
    width="95%"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <VCard
      rounded="lg"
      class="d-flex flex-column"
      style="height: min(90vh, 900px)"
    >
      <div class="d-flex align-center justify-space-between px-4 py-3 flex-shrink-0">
        <span class="text-h6 font-weight-bold">Travel Expense Report Detail</span>
        <VBtn
          icon="ri-close-line"
          variant="text"
          size="small"
          @click="close"
        />
      </div>
      <VDivider />
      <VTabs
        v-model="tab"
        color="primary"
        class="flex-shrink-0"
      >
        <VTab
          v-if="!pdfOnly"
          value="view"
        >
          View
        </VTab>
        <VTab value="pdf">
          Document
        </VTab>
      </VTabs>
      <VDivider />

      <div
        v-show="tab === 'view'"
        class="overflow-y-auto flex-grow-1"
      >
        <VCardText class="bg-grey-lighten-5 pa-4">
          <VCard
            rounded="lg"
            border
            elevation="0"
            class="mb-4"
          >
            <div class="bg-grey-lighten-4 px-4 py-3">
              <span class="text-subtitle-2 font-weight-bold">Report Information</span>
            </div>
            <VDivider />
            <VCardText class="pa-4">
              <VRow
                v-if="isTravelOrder"
                no-gutters
                class="border rounded-lg overflow-hidden"
              >
                <VCol
                  cols="6"
                  class="px-4 py-3 border-b border-e"
                >
                  <div class="text-caption text-medium-emphasis">
                    REPORT ID
                  </div>
                  <div class="text-body-2 font-weight-bold">
                    {{ r.document_number || '-' }}
                  </div>
                </VCol>
                <VCol
                  cols="6"
                  class="px-4 py-3 border-b"
                >
                  <div class="text-caption text-medium-emphasis">
                    TRAVEL ORDER
                  </div>
                  <div class="text-body-2 font-weight-bold">
                    {{ order.order_number || '-' }}
                  </div>
                </VCol>
                <VCol
                  cols="6"
                  class="px-4 py-3 border-b border-e"
                >
                  <div class="text-caption text-medium-emphasis">
                    EMPLOYEE
                  </div>
                  <div class="text-body-2 font-weight-bold">
                    {{ r.employee?.name || '-' }}
                  </div>
                </VCol>
                <VCol
                  cols="6"
                  class="px-4 py-3 border-b"
                >
                  <div class="text-caption text-medium-emphasis">
                    TRIP TYPE
                  </div>
                  <VChip
                    :color="tripTypeColor(order.trip_type)"
                    variant="tonal"
                    size="small"
                    class="mt-1"
                  >
                    {{ tripTypeLabel(order.trip_type) }}
                  </VChip>
                </VCol>
                <VCol
                  cols="6"
                  class="px-4 py-3 border-e"
                >
                  <div class="text-caption text-medium-emphasis">
                    PURPOSE
                  </div>
                  <div class="text-body-2 font-weight-bold">
                    {{ order.purpose || '-' }}
                  </div>
                </VCol>
                <VCol
                  cols="6"
                  class="px-4 py-3"
                >
                  <div class="text-caption text-medium-emphasis">
                    PERIOD
                  </div>
                  <div class="text-body-2 font-weight-bold">
                    {{ periodLabel }}
                  </div>
                </VCol>
              </VRow>
              <VRow
                v-else
                no-gutters
                class="border rounded-lg overflow-hidden"
              >
                <VCol
                  cols="6"
                  class="px-4 py-3 border-b border-e"
                >
                  <div class="text-caption text-medium-emphasis">
                    REPORT ID
                  </div>
                  <div class="text-body-2 font-weight-bold">
                    {{ r.document_number || '-' }}
                  </div>
                </VCol>
                <VCol
                  cols="6"
                  class="px-4 py-3 border-b"
                >
                  <div class="text-caption text-medium-emphasis">
                    EMPLOYEE
                  </div>
                  <div class="text-body-2 font-weight-bold">
                    {{ ticket.employee?.name || '-' }}
                  </div>
                </VCol>
                <VCol
                  cols="6"
                  class="px-4 py-3 border-b border-e"
                >
                  <div class="text-caption text-medium-emphasis">
                    ROUTE CONDITION
                  </div>
                  <VChip
                    v-if="ticket.route_condition"
                    :color="ticket.route_condition === 'Same Route' ? 'success' : 'warning'"
                    variant="tonal"
                    size="small"
                    class="mt-1"
                  >
                    {{ ticket.route_condition }}
                  </VChip>
                  <div
                    v-else
                    class="text-body-2 font-weight-bold"
                  >
                    -
                  </div>
                </VCol>
                <VCol
                  cols="6"
                  class="px-4 py-3 border-b"
                >
                  <div class="text-caption text-medium-emphasis">
                    TICKET ARRANGEMENT
                  </div>
                  <div class="text-body-2 font-weight-bold">
                    {{ arrangementLabel }}
                  </div>
                </VCol>
                <VCol
                  cols="6"
                  class="px-4 py-3 border-e"
                >
                  <div class="text-caption text-medium-emphasis">
                    {{ sourceLabel }}
                  </div>
                  <div class="text-body-2 font-weight-bold">
                    {{ ticket.document_number || '-' }}
                  </div>
                </VCol>
                <VCol
                  cols="6"
                  class="px-4 py-3"
                >
                  <div class="text-caption text-medium-emphasis">
                    CLAIM / SETTLEMENT TYPE
                  </div>
                  <div class="text-body-2 font-weight-bold">
                    {{ claimType }}
                  </div>
                </VCol>
              </VRow>
            </VCardText>
          </VCard>

          <VCard
            v-if="isAnnualTicket"
            rounded="lg"
            border
            elevation="0"
            class="mb-4"
          >
            <div class="bg-grey-lighten-4 px-4 py-3">
              <span class="text-subtitle-2 font-weight-bold">Claimed Expense</span>
            </div>
            <VDivider />
            <VCardText class="pa-4">
              <VCard
                v-for="direction in ['departure', 'return']"
                :key="direction"
                rounded="lg"
                border
                elevation="0"
                class="mb-4"
              >
                <div class="bg-grey-lighten-4 px-4 py-3">
                  <span class="text-subtitle-2 font-weight-bold text-capitalize">{{ direction }} Travel Legs</span>
                </div>
                <VDivider />
                <VTable density="comfortable">
                  <thead>
                    <tr>
                      <th>Traveler</th>
                      <th>Relationship</th>
                      <th>Date</th>
                      <th>Travel From</th>
                      <th>Travel To</th>
                      <th>Route Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="leg in directionLegs(direction)"
                      :key="leg.id"
                    >
                      <td class="text-body-2">
                        {{ leg.name }}
                      </td>
                      <td class="text-body-2">
                        {{ leg.relationship || 'Employee' }}
                      </td>
                      <td class="text-body-2">
                        {{ legDate(leg) }}
                      </td>
                      <td class="text-body-2">
                        {{ leg.travel_from }}
                      </td>
                      <td class="text-body-2">
                        {{ leg.travel_to }}
                      </td>
                      <td class="text-body-2">
                        <VChip
                          :color="routeStatus(leg) === 'Same Route' ? 'success' : 'warning'"
                          variant="tonal"
                          size="x-small"
                        >
                          {{ routeStatus(leg) }}
                        </VChip>
                      </td>
                    </tr>
                    <tr v-if="!directionLegs(direction).length">
                      <td
                        colspan="6"
                        class="text-center text-medium-emphasis py-3"
                      >
                        No {{ direction }} legs.
                      </td>
                    </tr>
                  </tbody>
                </VTable>
              </VCard>

              <VCard
                rounded="lg"
                border
                elevation="0"
              >
                <div class="bg-grey-lighten-4 px-4 py-3">
                  <span class="text-subtitle-2 font-weight-bold">Fare Reference</span>
                </div>
                <VDivider />
                <VTable density="comfortable">
                  <thead>
                    <tr>
                      <th>Direction</th>
                      <th>Reference Route</th>
                      <th>Fare per Traveler</th>
                      <th>Travel Legs</th>
                      <th>Subtotal</th>
                      <th>Operator Reference</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="row in fareRows"
                      :key="row.direction"
                    >
                      <td class="text-body-2">
                        {{ row.direction }}
                      </td>
                      <td class="text-body-2">
                        {{ row.route }}
                      </td>
                      <td class="text-body-2">
                        {{ row.currency }} {{ formatMoney(row.fare, row.currency) }}
                      </td>
                      <td class="text-body-2">
                        {{ row.legs }}
                      </td>
                      <td class="text-body-2 font-weight-bold">
                        {{ row.currency }} {{ formatMoney(row.subtotal, row.currency) }}
                      </td>
                      <td class="text-body-2">
                        {{ row.operator }}
                      </td>
                    </tr>
                    <tr v-if="!fareRows.length">
                      <td
                        colspan="6"
                        class="text-center text-medium-emphasis py-3"
                      >
                        No fare reference.
                      </td>
                    </tr>
                  </tbody>
                  <tfoot v-if="fareRows.length">
                    <tr class="bg-grey-lighten-4">
                      <td
                        colspan="4"
                        class="text-subtitle-2 font-weight-bold"
                      >
                        Total Maximum Ticket Fare Reference
                      </td>
                      <td class="text-subtitle-2 font-weight-bold">
                        {{ fareRows[0].currency }} {{ formatMoney(totalMaxFare, fareRows[0].currency) }}
                      </td>
                      <td />
                    </tr>
                  </tfoot>
                </VTable>
              </VCard>
            </VCardText>
          </VCard>

          <VCard
            v-else
            rounded="lg"
            border
            elevation="0"
            class="mb-4"
          >
            <div class="bg-grey-lighten-4 px-4 py-3">
              <span class="text-subtitle-2 font-weight-bold">Claimed Expense</span>
            </div>
            <VDivider />
            <VCardText class="pa-4 d-flex flex-column">
              <VCard
                v-if="!stageTreasury"
                rounded="lg"
                border
                elevation="0"
                class="mb-4"
                style="order: 1"
              >
                <div class="d-flex align-center justify-space-between px-4 py-3">
                  <span class="text-subtitle-2 font-weight-bold">Actual Expense Category Distribution</span>
                  <span class="text-caption text-medium-emphasis">One bar chart for each currency.</span>
                </div>
                <VDivider />
                <VRow class="pa-4">
                  <VCol
                    v-for="group in distribution"
                    :key="group.currency"
                    cols="12"
                    md="4"
                  >
                    <VCard
                      rounded="lg"
                      elevation="0"
                      border
                      class="pa-4"
                    >
                      <div class="d-flex align-center justify-space-between mb-3">
                        <span class="text-subtitle-2 font-weight-bold">{{ group.currency }} Expense Distribution</span>
                        <VChip
                          color="success"
                          variant="outlined"
                          size="small"
                          class="font-weight-bold flex-shrink-0"
                          style="white-space: nowrap"
                        >
                          Total&nbsp;{{ formatMoneyWithCurrency(group.total, group.currency).replace(' ', '\u00A0') }}
                        </VChip>
                      </div>
                      <VDivider class="mb-3" />
                      <VRow
                        v-for="row in group.rows"
                        :key="row.name"
                        align="center"
                        no-gutters
                        class="mb-2"
                      >
                        <VCol
                          cols="4"
                          class="text-caption"
                        >
                          {{ row.name }}
                        </VCol>
                        <VCol
                          cols="4"
                          class="px-2"
                        >
                          <VProgressLinear
                            :model-value="(row.amount / group.rows[0].amount) * 100"
                            color="primary"
                            bg-color="grey-lighten-3"
                            height="12"
                            rounded
                          />
                        </VCol>
                        <VCol
                          cols="4"
                          class="text-caption font-weight-bold text-end"
                          style="white-space: nowrap"
                        >
                          {{ formatMoneyWithCurrency(row.amount, group.currency).replace(' ', '\u00A0') }}
                        </VCol>
                      </VRow>
                    </VCard>
                  </VCol>
                </VRow>
                <div
                  v-if="!distribution.length"
                  class="pa-4 text-body-2 text-medium-emphasis"
                >
                  No expense claimed.
                </div>
              </VCard>

              <VCard
                v-if="canProcess"
                rounded="lg"
                border
                elevation="0"
                class="mb-4"
                style="order: 2"
              >
                <div class="px-4 py-3">
                  <span class="text-subtitle-2 font-weight-bold">Travel Expense Settlement</span>
                </div>
                <VDivider />
                <VCardText class="pa-4 d-flex flex-column ga-4">
                  <VCard
                    v-for="group in settlementGroups"
                    :key="group.currency"
                    rounded="lg"
                    border
                    elevation="0"
                  >
                    <div class="px-4 py-3">
                      <div class="text-subtitle-1 font-weight-bold">
                        Travel Expense Settlement
                      </div>
                      <div class="text-caption text-medium-emphasis">
                        {{ group.currency }}
                      </div>
                    </div>
                    <div class="d-flex align-center justify-space-between px-4 py-3 bg-blue-lighten-5">
                      <span class="text-body-2 font-weight-bold">Total Eligible Expense (Estimated)</span>
                      <span class="text-h5 font-weight-bold">{{ formatMoneyWithCurrency(group.totalEligible, group.currency) }}</span>
                    </div>
                    <div class="d-flex justify-end px-4 py-1">
                      <VBtn
                        variant="text"
                        size="small"
                        color="primary"
                        class="text-none font-weight-bold"
                        :append-icon="openSettlementDetails.includes(group.currency) ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line'"
                        @click="toggleSettlementDetail(group.currency)"
                      >
                        {{ openSettlementDetails.includes(group.currency) ? 'Hide detail' : 'View detail' }}
                      </VBtn>
                    </div>
                    <template v-if="openSettlementDetails.includes(group.currency)">
                      <VDivider />
                      <div class="px-4 pt-3 pb-1 text-body-2 font-weight-bold">
                        A. Fixed Entitlement
                      </div>
                      <VTable
                        density="compact"
                        class="text-body-2 px-2"
                      >
                        <thead>
                          <tr>
                            <th class="text-caption">
                              Category
                            </th><th class="text-caption text-end">
                              Actual
                            </th><th class="text-caption text-end">
                              Eligible
                            </th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr
                            v-for="row in group.fixedRows"
                            :key="row.name"
                          >
                            <td>{{ row.name }}</td><td class="text-end">
                              {{ formatMoneyWithCurrency(row.actual, group.currency) }}
                            </td><td class="text-end">
                              {{ formatMoneyWithCurrency(row.eligible, group.currency) }}
                            </td>
                          </tr>
                          <tr v-if="!group.fixedRows.length">
                            <td
                              colspan="3"
                              class="text-caption text-medium-emphasis"
                            >
                              No fixed entitlement claimed.
                            </td>
                          </tr>
                          <tr class="bg-blue-lighten-5 font-weight-bold text-primary">
                            <td>Eligible Fixed Entitlement</td><td /><td class="text-end">
                              {{ formatMoneyWithCurrency(group.fixedTotal, group.currency) }}
                            </td>
                          </tr>
                        </tbody>
                      </VTable>
                      <VDivider class="mt-3" />
                      <div class="px-4 pt-3 pb-1 text-body-2 font-weight-bold">
                        B. Receipt-Based Expenses
                      </div>
                      <VTable
                        density="compact"
                        class="text-body-2 px-2"
                      >
                        <thead>
                          <tr>
                            <th class="text-caption">
                              Category
                            </th><th class="text-caption text-end">
                              Actual
                            </th><th class="text-caption text-end">
                              Eligible
                            </th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr
                            v-for="row in group.receiptRows"
                            :key="row.name"
                          >
                            <td>{{ row.name }}</td><td class="text-end">
                              {{ formatMoneyWithCurrency(row.actual, group.currency) }}
                            </td><td class="text-end">
                              {{ formatMoneyWithCurrency(row.eligible, group.currency) }}
                            </td>
                          </tr>
                          <tr v-if="!group.receiptRows.length">
                            <td
                              colspan="3"
                              class="text-caption text-medium-emphasis"
                            >
                              No receipt-based expense claimed.
                            </td>
                          </tr>
                          <tr class="bg-blue-lighten-5 font-weight-bold text-primary">
                            <td>Eligible Receipt-Based Expenses</td><td /><td class="text-end">
                              {{ formatMoneyWithCurrency(group.receiptTotal, group.currency) }}
                            </td>
                          </tr>
                        </tbody>
                      </VTable>
                      <div class="px-4 py-2 text-caption bg-grey-lighten-5">
                        Eligible Fixed Entitlement ({{ formatMoneyWithCurrency(group.fixedTotal, group.currency) }}) + Eligible Receipt-Based Expenses ({{ formatMoneyWithCurrency(group.receiptTotal, group.currency) }}) = <span class="font-weight-bold text-primary">{{ formatMoneyWithCurrency(group.totalEligible, group.currency) }}</span>
                      </div>
                    </template>
                    <VDivider />
                    <div class="d-flex align-center justify-space-between px-4 py-3">
                      <div>
                        <div class="text-body-2 font-weight-bold">
                          Travel Advance Received
                        </div>
                        <div class="text-caption text-medium-emphasis">
                          {{ group.hasAdvance ? 'Previously paid by the company via Travel Order' : 'No travel advance in this currency' }}
                        </div>
                      </div>
                      <span class="text-h5 font-weight-bold">{{ formatMoneyWithCurrency(group.advance, group.currency) }}</span>
                    </div>
                    <div
                      v-if="group.hasAdvance"
                      class="d-flex justify-end px-4 py-1"
                    >
                      <VBtn
                        variant="text"
                        size="small"
                        color="primary"
                        class="text-none font-weight-bold"
                        :append-icon="openAdvanceDetails.includes(group.currency) ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line'"
                        @click="toggleAdvanceDetail(group.currency)"
                      >
                        {{ openAdvanceDetails.includes(group.currency) ? 'Hide detail' : 'View detail' }}
                      </VBtn>
                    </div>
                    <div
                      v-if="group.hasAdvance && openAdvanceDetails.includes(group.currency)"
                      class="border-s ms-4 mb-3 ps-3 me-4"
                    >
                      <div class="d-flex justify-space-between text-body-2 py-1">
                        <span>Meals Advance</span><span class="font-weight-bold">{{ formatMoneyWithCurrency(group.advanceMeal, group.currency) }}</span>
                      </div>
                      <div class="d-flex justify-space-between text-body-2 py-1">
                        <span>Pocket Money Advance</span><span class="font-weight-bold">{{ group.advancePocket > 0 ? formatMoneyWithCurrency(group.advancePocket, group.currency) : '-' }}</span>
                      </div>
                    </div>
                    <VDivider />
                    <div
                      class="d-flex align-center justify-space-between pa-4"
                      :class="group.settlement.tone === 'warning' ? 'bg-amber-lighten-5' : 'bg-green-lighten-5'"
                    >
                      <div>
                        <div class="text-subtitle-1 font-weight-bold">
                          {{ group.settlement.title }}
                        </div>
                        <div
                          class="text-caption font-weight-bold"
                          :class="group.settlement.tone === 'warning' ? 'text-warning' : 'text-success'"
                        >
                          {{ group.settlement.chip }}
                        </div>
                        <div class="text-caption text-medium-emphasis mt-1">
                          {{ group.settlement.note }}
                        </div>
                      </div>
                      <div class="text-end">
                        <div class="text-caption text-medium-emphasis">
                          {{ group.currency }}
                        </div>
                        <div
                          class="text-h5 font-weight-bold"
                          :class="group.settlement.tone === 'warning' ? 'text-warning' : 'text-success'"
                        >
                          {{ group.settlement.amount > 0 ? formatMoneyWithCurrency(group.settlement.amount, group.currency) : '—' }}
                        </div>
                      </div>
                    </div>
                  </VCard>
                  <div
                    v-if="!settlementGroups.length"
                    class="text-body-2 text-medium-emphasis"
                  >
                    No settlement data.
                  </div>
                </VCardText>
              </VCard>

              <VCard
                rounded="lg"
                border
                elevation="0"
                :style="{ order: stageTreasury ? 1 : 3 }"
              >
                <div class="d-flex align-center justify-space-between px-4 py-3">
                  <span class="text-subtitle-2 font-weight-bold">Daily Expense</span>
                </div>
                <VDivider />
                <div class="d-flex flex-column ga-3 pa-4">
                  <VCard
                    v-for="day in expenseDays"
                    :key="day.key"
                    rounded="lg"
                    elevation="0"
                    border
                  >
                    <div
                      class="d-flex align-center justify-space-between px-4 py-3 cursor-pointer"
                      :class="expandedDays.includes(day.key) ? 'bg-grey-lighten-5' : ''"
                      @click="toggleDay(day.key)"
                    >
                      <div>
                        <div class="text-subtitle-2 font-weight-bold">
                          {{ day.title }}
                        </div>
                        <div class="text-caption text-medium-emphasis">
                          {{ day.date }} · {{ day.items.length }} expense entries<template v-if="day.type">
                            · <span class="text-capitalize">{{ day.type }}</span>
                          </template><span v-if="day.effective"> · Effective {{ day.effective }}</span>
                        </div>
                      </div>
                      <div class="d-flex align-center ga-3">
                        <div class="text-end">
                          <div class="text-body-1 font-weight-bold text-primary">
                            {{ formatMoneyWithCurrency(dayEligibleTotal(day), day.items[0]?.currency) }}
                          </div><div
                            class="text-caption"
                            :class="day.items.some(item => item.manualReview) ? 'text-warning' : 'text-primary'"
                          >
                            {{ day.items.some(item => item.manualReview) ? 'Manual Review*' : 'Eligible' }}
                          </div>
                        </div>
                        <VIcon :icon="expandedDays.includes(day.key) ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line'" />
                      </div>
                    </div>
                    <template v-if="expandedDays.includes(day.key)">
                      <VDivider />
                      <VTable
                        density="comfortable"
                        class="text-body-2 px-2"
                      >
                        <thead>
                          <tr>
                            <th class="text-caption font-weight-bold text-uppercase">
                              Category
                            </th><th class="text-caption font-weight-bold text-uppercase text-end">
                              Actual
                            </th><th class="text-caption font-weight-bold text-uppercase text-end">
                              Eligible
                            </th>
                          </tr>
                        </thead>
                        <tbody>
                          <template
                            v-for="(item, index) in day.items"
                            :key="index"
                          >
                            <tr
                              class="cursor-pointer"
                              @click="toggleItem(`${day.key}-${index}`)"
                            >
                              <td class="font-weight-bold">
                                <VIcon
                                  :icon="expandedItems.includes(`${day.key}-${index}`) ? 'ri-arrow-down-s-line' : 'ri-arrow-right-s-line'"
                                  size="small"
                                  class="me-1"
                                />{{ item.title }}<VChip
                                  v-if="item.notClaimedByMe"
                                  size="x-small"
                                  color="warning"
                                  variant="tonal"
                                  class="ms-2"
                                >
                                  Paid by {{ item.paidByName || 'Other' }} · Not Claimed by Me
                                </VChip><VChip
                                  v-else-if="item.payForCount"
                                  size="x-small"
                                  color="info"
                                  variant="tonal"
                                  class="ms-2"
                                >
                                  Pay for Others
                                </VChip>
                              </td>
                              <td class="text-end text-medium-emphasis">
                                {{ item.amount ? formatMoneyWithCurrency(item.amount, item.currency) : '—' }}
                              </td>
                              <td
                                class="text-end font-weight-bold"
                                :class="item.manualReview ? 'text-warning' : 'text-primary'"
                              >
                                {{ item.notClaimedByMe ? '—' : item.manualReview ? 'Manual Review' : formatMoneyWithCurrency(item.eligible ?? item.amount, item.currency) }}
                              </td>
                            </tr>
                            <tr v-if="expandedItems.includes(`${day.key}-${index}`)">
                              <td
                                colspan="3"
                                class="bg-grey-lighten-5"
                              >
                                <div class="py-1">
                                  <div
                                    v-if="item.description"
                                    class="text-caption mb-1"
                                  >
                                    {{ item.description }}
                                  </div>
                                  <span
                                    v-if="item.attachmentUrl"
                                    class="d-inline-flex align-center ga-2 text-caption text-primary text-decoration-underline cursor-pointer"
                                    @click.stop="openAttachment(item)"
                                  ><VIcon
                                    icon="ri-file-line"
                                    size="small"
                                  />{{ item.attachment }}</span>
                                  <span
                                    v-else
                                    class="text-caption text-medium-emphasis"
                                  >No attachment.</span>
                                </div>
                              </td>
                            </tr>
                          </template>
                        </tbody>
                      </VTable>
                    </template>
                  </VCard>
                  <div
                    v-if="!expenseDays.length"
                    class="text-body-2 text-medium-emphasis"
                  >
                    No expense claimed yet.
                  </div>
                </div>
              </VCard>

              <VCard
                v-if="stageTreasury"
                rounded="lg"
                border
                elevation="0"
                class="mb-4"
                style="order: 3"
              >
                <div class="px-4 py-3">
                  <span class="text-subtitle-2 font-weight-bold">Employee Bank Account</span>
                </div>
                <VDivider />
                <VCardText class="pa-4">
                  <VRow
                    no-gutters
                    class="border rounded-lg overflow-hidden"
                  >
                    <VCol
                      cols="4"
                      class="px-4 py-3 border-e"
                    >
                      <div class="text-caption text-medium-emphasis">
                        Bank
                      </div>
                      <div class="text-body-2 font-weight-bold">
                        {{ r.employee?.employee?.bank_name || '-' }}
                      </div>
                    </VCol>
                    <VCol
                      cols="4"
                      class="px-4 py-3 border-e"
                    >
                      <div class="text-caption text-medium-emphasis">
                        Account Holder
                      </div>
                      <div class="text-body-2 font-weight-bold">
                        {{ r.employee?.name || '-' }}
                      </div>
                    </VCol>
                    <VCol
                      cols="4"
                      class="px-4 py-3"
                    >
                      <div class="text-caption text-medium-emphasis">
                        Account Number
                      </div>
                      <div class="text-body-2 font-weight-bold">
                        {{ r.employee?.employee?.bank_account_number || '-' }}
                      </div>
                    </VCol>
                  </VRow>
                </VCardText>
              </VCard>

              <VCard
                v-if="stageTreasury"
                rounded="lg"
                border
                elevation="0"
                style="order: 4"
              >
                <div class="px-4 py-3">
                  <span class="text-subtitle-2 font-weight-bold">Consolidated Settlement Calculation</span>
                </div>
                <VDivider />
                <VCardText class="pa-4">
                  <VTable
                    density="comfortable"
                    class="text-body-2"
                  >
                    <thead>
                      <tr>
                        <th
                          class="text-caption"
                          style="width: 20%"
                        >
                          Currency
                        </th>
                        <th
                          class="text-caption"
                          style="width: 20%"
                        >
                          Type
                        </th>
                        <th
                          class="text-caption text-end"
                          style="width: 20%"
                        >
                          Net Amount
                        </th>
                        <th
                          class="text-caption text-end"
                          style="width: 20%"
                        >
                          Rate (IDR)
                        </th>
                        <th
                          class="text-caption text-end"
                          style="width: 20%"
                        >
                          Amount (IDR)
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="row in consolidatedRows"
                        :key="row.currency"
                      >
                        <td class="font-weight-bold">
                          {{ row.currency }}
                        </td>
                        <td>
                          <VChip
                            v-if="row.type === 'reimburse'"
                            size="x-small"
                            color="success"
                            variant="tonal"
                            class="font-weight-bold"
                          >
                            Reimburse
                          </VChip>
                          <VChip
                            v-else-if="row.type === 'return'"
                            size="x-small"
                            color="warning"
                            variant="tonal"
                            class="font-weight-bold"
                          >
                            Return
                          </VChip>
                          <VChip
                            v-else
                            size="x-small"
                            color="info"
                            variant="tonal"
                            class="font-weight-bold"
                          >
                            Settled
                          </VChip>
                        </td>
                        <td class="text-end">
                          {{ formatMoneyWithCurrency(Math.abs(row.net), row.currency) }}
                        </td>
                        <td class="text-end">
                          <VTextField
                            v-if="rateEditable(row.currency)"
                            class="rate-input"
                            :model-value="displayRate(row.currency)"
                            type="text"
                            inputmode="numeric"
                            density="compact"
                            variant="outlined"
                            hide-details
                            placeholder="Rate"
                            style="max-width: 120px; margin-left: auto"
                            @update:model-value="value => setRateFromInput(row.currency, value)"
                          />
                          <span v-else>{{ row.isIdr ? '1' : (row.rate > 0 ? formatMoney(row.rate) : '-') }}</span>
                        </td>
                        <td class="text-end font-weight-bold">
                          {{ formatMoneyWithCurrency(row.amount, 'IDR') }}
                        </td>
                      </tr>
                      <tr v-if="!consolidatedRows.length">
                        <td
                          colspan="5"
                          class="text-caption text-medium-emphasis"
                        >
                          No settlement data.
                        </td>
                      </tr>
                    </tbody>
                    <tfoot v-if="consolidatedRows.length">
                      <tr class="bg-blue-lighten-5">
                        <td
                          colspan="4"
                          class="py-4 text-subtitle-1 font-weight-bold text-primary"
                        >
                          Net Settlement (IDR)
                          <div class="text-caption font-weight-regular text-medium-emphasis mt-1">
                            + Reimburse to Employee &middot; &minus; Return to Company
                          </div>
                        </td>
                        <td class="py-4 text-end text-h5 font-weight-bold text-primary">
                          {{ formatMoneyWithCurrency(consolidatedTotal, 'IDR') }}
                        </td>
                      </tr>
                    </tfoot>
                  </VTable>
                  <div class="text-caption text-medium-emphasis mt-3">
                    Net Amount = Eligible &minus; Travel Advance per currency. Rate (IDR) is the rupiah value of 1 currency unit; IDR rate is fixed at 1. Treasury Reviewer validates the rates and confirms this settlement before sending it to Treasury Approver.
                  </div>
                </VCardText>
              </VCard>
            </VCardText>
          </VCard>
        </VCardText>
      </div>

      <div
        v-show="tab === 'pdf'"
        class="bg-grey-lighten-3 overflow-y-auto"
        style="height: calc(min(90vh, 900px) - 130px)"
      >
        <VProgressLinear
          v-if="pdfLoading"
          indeterminate
        />
        <iframe
          v-if="pdfUrl"
          :src="pdfUrl"
          title="Travel Expense Report PDF"
          height="750"
          class="d-block w-100 border-0"
        />
        <div
          v-else-if="!pdfLoading && pdfAttempted"
          class="pa-6 text-center text-medium-emphasis"
        >
          PDF is not available.
        </div>
      </div>

      <template v-if="canProcess">
        <VDivider class="flex-shrink-0" />
        <VCardActions class="px-4 pb-3 pt-2 justify-end ga-3 flex-shrink-0">
          <VBtn
            variant="flat"
            color="warning"
            :disabled="processing"
            @click="noteDialog = true"
          >
            Revision
          </VBtn>
          <VBtn
            variant="flat"
            color="primary"
            :loading="processing"
            @click="requestProcess"
          >
            {{ r.stage_action === 'check' ? 'Review' : 'Approve' }}
          </VBtn>
        </VCardActions>
        <NoteModal
          v-model="noteDialog"
          :meta="revisionMeta"
          @submit="handleNoteSubmit"
        />
      </template>

      <VDialog
        v-model="previewOpen"
        max-width="720"
        @update:model-value="value => { if (!value) closePreview() }"
      >
        <VCard rounded="lg">
          <div class="d-flex align-center justify-space-between px-4 py-3">
            <span class="text-subtitle-2 font-weight-bold">{{ previewName }}</span>
            <VBtn
              icon="ri-close-line"
              variant="text"
              size="small"
              @click="closePreview"
            />
          </div>
          <VDivider />
          <div class="pa-4 d-flex justify-center bg-grey-lighten-4">
            <img
              v-if="previewKind === 'image'"
              :src="previewUrl"
              alt="attachment preview"
              style="max-width: 100%; max-height: 65vh; object-fit: contain"
            >
            <iframe
              v-else-if="previewKind === 'pdf'"
              :src="previewUrl"
              title="attachment preview"
              style="width: 100%; height: 70vh; border: none"
            />
            <div
              v-else
              class="d-flex flex-column align-center text-medium-emphasis py-8"
            >
              <VIcon
                icon="ri-file-line"
                size="48"
              />
              <div class="text-caption mt-2">
                Preview not available for this file type.
              </div>
            </div>
          </div>
        </VCard>
      </VDialog>
    </VCard>
  </VDialog>
</template>

<style scoped>
.rate-input :deep(input) {
  text-align: end;
}
</style>
