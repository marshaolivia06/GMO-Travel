@php
    use Modules\MasterManagement\Models\Section;
    use Modules\MasterManagement\Models\Department;
    use Modules\MasterManagement\Models\MasterDivision;
    use Modules\UserManagement\Models\User;
    use Spatie\Activitylog\Models\Activity;

    $val = fn ($v) => ($v === null || $v === '') ? '-' : $v;
    $date = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d M Y') : '-';
    $dateTime = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d M Y H:i') : '-';
    $currency = $report->currency ?? 'IDR';
    // IDR tanpa desimal (format Indonesia); currency lain (SGD/USD/dll) selalu 2 desimal
    $formatAmount = fn ($v, ?string $currencyCode = 'IDR') => strtoupper($currencyCode ?? 'IDR') === 'IDR'
        ? number_format((float) ($v ?? 0), 0, ',', '.')
        : number_format((float) ($v ?? 0), 2, '.', ',');
    $money = fn ($v) => $currency . ' ' . $formatAmount($v, $currency);

    $ticket = $report->annualTicket;
    $employeeId = $report->employee_id;

    $section = Section::with('department')->where('section_head_id', $employeeId)->first();
    $department = $section?->department ?? Department::where('dept_head_id', $employeeId)->first() ?? Department::where('dept_admin_id', $employeeId)->first();
    $division = MasterDivision::where('division_head_id', $employeeId)->first();
    // Divisi yang menaungi department pengaju - untuk label tahap Div Head
    $requesterDivision = $department ? MasterDivision::find($department->division_head_id) : null;

    $employee = $ticket?->employee ?? User::find($employeeId);
    $officeLocation = $employee?->employee?->office_location;
    $officeLabel = $officeLocation ? "{$officeLocation} Plant" : config('company.plant');

    $isReimbursement = $report->claim_type === 'ticket_reimbursement';
    $claimTypeLabel = $isReimbursement ? 'Ticket Reimbursement (Direct Payment)' : 'Employee Excess Settlement (Booked by Company)';
    $purpose = ($ticket?->route_condition ?? '-') . ' - ' . ($ticket?->ticket_arrangement ?? '-') . ' ' . ($isReimbursement ? 'Reimbursable' : 'Excess Settlement');

    // Region mengikuti negara destinasi eligible - sama dengan logika di frontend
    $country = strtolower(trim($employee?->eligibleDestination?->country ?? ''));
    $region = $country === 'indonesia' ? 'Domestic' : ($country === 'singapore' ? 'Singapore' : ($country !== '' ? 'Overseas' : null));

    // Route: leg departure pertama / rute return yang berbeda dari standar (kebalikan departure)
    // - Semua return sama:          "Batam - Medan / Medan - Batam"
    // - Ada return berubah rute:    "Batam - Medan / Medan - Bandung"
    $legs = $ticket?->legs ?? collect();
    $departureLeg = $legs->firstWhere('direction', 'departure');
    $departureRoute = $departureLeg ? ($departureLeg->travel_from . ' - ' . $departureLeg->travel_to) : null;

    $expectedReturnRoute = $departureLeg ? ($departureLeg->travel_to . ' - ' . $departureLeg->travel_from) : null;
    $returnLegs = $legs->where('direction', 'return')->values();
    $returnLeg = $returnLegs->first(fn ($leg) => ($leg->travel_from . ' - ' . $leg->travel_to) !== $expectedReturnRoute)
        ?? $returnLegs->first();
    $returnRoute = $returnLeg ? ($returnLeg->travel_from . ' - ' . $returnLeg->travel_to) : null;
    $route = collect([$departureRoute, $returnRoute])->filter()->implode(' / ');

    $dates = $legs->map(fn ($leg) => $leg->reschedule_date ?? $leg->travel_date)->filter()->sort()->values();
    $travelPeriod = $dates->isEmpty()
        ? '-'
        : ($dates->count() > 1 ? $dates->first()->format('d M Y') . ' - ' . $dates->last()->format('d M Y') : $dates->first()->format('d M Y'));

    $sourceLabel = $report->source_type === 'travel_order' ? 'Travel Order' : 'Annual Ticket';
    $isTravelOrder = $report->source_type === 'travel_order';
    $order = $isTravelOrder ? $report->travelOrder : null;
    $tripTypeLabel = $isTravelOrder
        ? (strtolower(trim($order?->trip_type ?? '')) === 'group' ? 'Group Trip' : 'Individual Trip')
        : 'Annual Ticket';

    // ===== Travel order TER: expense summary, settlement, daily detail (mengikuti UI TravelExpenseSummary) =====
    $categoryLabels = [
        'breakfast' => 'Meals', 'lunch' => 'Meals', 'dinner' => 'Meals',
        'pocket_money' => 'Pocket Money', 'telephone' => 'Personal Telephone', 'office_telephone' => 'Office Telephone',
        'ticket' => 'Ticket', 'accommodation' => 'Accommodation', 'laundry' => 'Laundry',
        'tips' => 'Tips', 'transport' => 'Transport', 'other' => 'Other',
    ];
    $fixedCategories = ['breakfast', 'lunch', 'dinner', 'pocket_money', 'telephone', 'office_telephone'];
    $baseCategoryLabel = fn ($row) => $categoryLabels[$row->category] ?? $row->category;
    // Label spesifik untuk Daily Expense Detail - breakfast/lunch/dinner tidak di-merge jadi Meals,
    // tanpa nomor urut (Other 1/Other 2 hanya saat input di form)
    $detailCategoryLabels = ['breakfast' => 'Breakfast', 'lunch' => 'Lunch', 'dinner' => 'Dinner'] + $categoryLabels;
    $detailCategoryLabel = fn ($row) => $detailCategoryLabels[$row->category];

    // Urutan kategori mengikuti urutan form input, bukan alfabet
    $categoryOrder = [
        'breakfast' => 0, 'lunch' => 1, 'dinner' => 2, 'pocket_money' => 3, 'ticket' => 4, 'accommodation' => 5,
        'laundry' => 6, 'telephone' => 7, 'office_telephone' => 8, 'tips' => 9, 'transport' => 10, 'other' => 11,
    ];

    $expenses = $isTravelOrder
        ? $report->expenses->sort(function ($a, $b) use ($categoryOrder) {
            if ((int) $a->day_number !== (int) $b->day_number) {
                return (int) $a->day_number <=> (int) $b->day_number;
            }
            $oa = $categoryOrder[$a->category] ?? 99;
            $ob = $categoryOrder[$b->category] ?? 99;
            if ($oa !== $ob) {
                return $oa <=> $ob;
            }
            return ((int) ($a->item_index ?? 1)) <=> ((int) ($b->item_index ?? 1));
        })->values()
        : collect();
    $terDays = collect($report->days)->keyBy(fn ($day) => (int) $day->day_number);

    // SK: breakfast tidak eligible saat hari Stay (disediakan hotel) & hari Return dengan jam >= 09:00
    $breakfastExcludedDay = function ($day) {
        $type = strtolower(trim($day->type ?? ''));
        if ($type === 'stay') {
            return true;
        }
        if ($type === 'return' && filled($day->effective_time) && (int) substr((string) $day->effective_time, 0, 2) >= 9) {
            return true;
        }
        return false;
    };
    $isExcludedBreakfastRow = function ($row) use ($terDays, $breakfastExcludedDay) {
        if ($row->category !== 'breakfast') {
            return false;
        }
        $day = $terDays->get((int) $row->day_number);

        return $day !== null ? $breakfastExcludedDay($day) : false;
    };

    // Nilai klaim per baris = eligible_amount (entitlement tetap / estimasi), fallback ke actual.
    // Baris entitlement yang tidak dibelanjakan (actual 0) tetap masuk sebagai nilai klaimnya,
    // sehingga Total Expense = Total Eligible Expense (Estimated) seperti referensi.
    $claimableOf = fn ($row) => $isExcludedBreakfastRow($row) ? 0.0 : (float) ($row->eligible_amount ?? $row->actual_amount);

    // Daily allowance (pocket money) memakai nominal yang sama dengan FE: pocket_money_limit dari master rate
    // (= daily allowance x hari, sudah di-cap daily_allowance_max_days) - bukan jumlah baris per hari
    $entitlementCurrency = $entitlements['currency'] ?? 'IDR';
    $pocketLimit = (float) ($entitlements['pocket_money_limit'] ?? 0);

    // Expense Summary: kategori x currency berdasarkan nilai klaim, total expense di bawah
    $expenseSummaryGroups = $expenses
        ->filter(fn ($row) => $claimableOf($row) > 0)
        ->groupBy(fn ($row) => $row->currency ?? 'IDR')
        ->map(function ($rows, $currency) use ($baseCategoryLabel, $claimableOf, $entitlementCurrency, $pocketLimit) {
            $categories = [];
            foreach ($rows as $row) {
                $name = $baseCategoryLabel($row);
                $categories[$name] = ($categories[$name] ?? 0) + $claimableOf($row);
            }
            // Pocket money di currency entitlement = limit trip, bukan jumlah baris (konsisten dengan FE)
            if ($currency === $entitlementCurrency && $pocketLimit > 0) {
                $categories['Pocket Money'] = $pocketLimit;
            }
            arsort($categories);
            return ['currency' => $currency, 'rows' => $categories, 'total' => array_sum($categories)];
        })
        ->sortByDesc(fn ($group) => $group['currency'] === 'IDR')
        ->values();

    // Settlement per currency: Total Eligible Expense (Estimated) = Total Expense (nilai klaim).
    // A. Fixed Entitlement = kategori entitlement tetap, B. sisanya receipt-based.
    // Paid by other tidak diklaim oleh employee -> eligible 0 (actual tetap tampil di kolom Actual).
    $claimedExpenses = $expenses->filter(fn ($row) => $claimableOf($row) > 0 || ($row->payment_mode ?? 'myself') === 'paid_by_other');

    $settlementGroups = $claimedExpenses
        ->groupBy(fn ($row) => $row->currency ?? 'IDR')
        ->map(function ($rows, $currency) use ($report, $order, $baseCategoryLabel, $claimableOf, $entitlementCurrency, $pocketLimit) {
            // Bucket pakai array keyed by name agar akumulasi baris bernama sama (mis. Other 1, Other 2) benar
            $fixedBuckets = [];
            $receiptBuckets = [];

            foreach ($rows as $row) {
                $name = $baseCategoryLabel($row);
                $isFixed = in_array($name, ['Meals', 'Pocket Money', 'Personal Telephone', 'Office Telephone'], true);

                $bucket = &$fixedBuckets;
                if (! $isFixed) {
                    $bucket = &$receiptBuckets;
                }

                $eligible = ($row->payment_mode ?? 'myself') === 'paid_by_other' ? 0.0 : $claimableOf($row);
                if (isset($bucket[$name])) {
                    $bucket[$name]['actual'] += (float) $row->actual_amount;
                    $bucket[$name]['eligible'] += $eligible;
                } else {
                    $bucket[$name] = ['name' => $name, 'actual' => (float) $row->actual_amount, 'eligible' => $eligible];
                }
                unset($bucket);
            }

            // Pocket money di currency entitlement = limit trip (konsisten dengan FE), bukan jumlah baris
            if ($currency === $entitlementCurrency && $pocketLimit > 0) {
                if (isset($fixedBuckets['Pocket Money'])) {
                    $fixedBuckets['Pocket Money']['eligible'] = $pocketLimit;
                } else {
                    $fixedBuckets['Pocket Money'] = ['name' => 'Pocket Money', 'actual' => 0.0, 'eligible' => $pocketLimit];
                }
            }

            $fixedRows = collect($fixedBuckets)->values();
            $receiptRows = collect($receiptBuckets)->values();
            $fixedTotal = (float) $fixedRows->sum('eligible');
            $receiptTotal = (float) $receiptRows->sum('eligible');
            $totalEligible = $fixedTotal + $receiptTotal;
            // Advance mengikuti currency travel advance di Travel Order (IDR domestic, SGD/USD untuk LN)
            $advanceCurrency = strtoupper(trim($order?->advance?->currency ?? 'IDR'));
            $advanceMeal = $currency === $advanceCurrency ? (float) ($report->advance_meal_allowance ?? 0) : 0.0;
            $advancePocket = $currency === $advanceCurrency ? (float) ($report->advance_pocket_money ?? 0) : 0.0;
            $advance = $advanceMeal + $advancePocket;
            $balance = $advance - $totalEligible;

            $settlement = $balance > 0
                ? ['title' => 'Return to Company', 'chip' => 'Employee → Company', 'amount' => $balance]
                : ($balance < 0
                    ? ['title' => 'Reimburse to Employee', 'chip' => 'Company → Employee', 'amount' => abs($balance)]
                    : ['title' => 'No Settlement Required', 'chip' => 'Balanced', 'amount' => 0.0]);

            return compact('currency', 'fixedRows', 'receiptRows', 'fixedTotal', 'receiptTotal', 'totalEligible', 'advance', 'advanceMeal', 'advancePocket', 'settlement');
        })
        ->sortByDesc(fn ($group) => $group['currency'] === 'IDR')
        ->values();

    // Daily Expense Detail: date, category, description, currency, amount, review.
    // Breakfast yang tidak eligible (hari Stay / Return >= 09:00) tidak ditampilkan, sesuai referensi.
    $dailyRows = $expenses
        ->reject(fn ($row) => $isExcludedBreakfastRow($row))
        ->map(fn ($row) => [
            'date' => $terDays->get((int) $row->day_number)?->date,
            'category' => $detailCategoryLabel($row),
            'description' => $row->description ?: (in_array($row->category, $fixedCategories, true) ? 'Fixed Entitlement' : '-'),
            'currency' => $row->currency ?? 'IDR',
            'amount' => $claimableOf($row),
            'review' => $row->manual_review ? 'Manual Review' : '-',
        ])->values();

    // Info perjalanan mengikuti Travel Order (bukan annual ticket legs)
    if ($isTravelOrder) {
        $travelPeriod = $order ? trim($date($order->departure_date) . ' - ' . $date($order->return_date), ' -') : '-';
        $route = $order ? trim(($order->travel_from ?? '') . ' - ' . ($order->travel_to ?? ''), ' -') : '-';
        $region = $order?->travel_region ?? null;
        $purpose = $order?->purpose ?? null;
    }

    // Transfer purpose mengikuti jenis claim - reimbursement (annual & travel order) & excess beda keterangan
    $transferPurpose = ($isReimbursement || $isTravelOrder) ? 'Travel expense reimbursement' : 'Travel expense excess settlement';

    // Approval: rantai dari putaran terakhir (requested + semua tahap matrix) - dikirim dari service
    $approvals = $approvals ?? collect();

    // Chip status per baris approval: [label, background, color]
    $approvalStatusMeta = [
        'submitted' => ['Requested', '#DBEAFE', '#1D4ED8'],
        'checked' => ['Reviewed', '#DCFCE7', '#15803D'],
        'approved' => ['Approved', '#DCFCE7', '#15803D'],
        'revision' => ['Revision', '#FEF3C7', '#B45309'],
        'pending' => ['Pending', '#F3F4F6', '#6B7280'],
        'cancelled' => ['Cancelled', '#F3F4F6', '#6B7280'],
    ];

    $attachments = collect($report->attachments ?? []);
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Travel Expense Report #{{ $report->id }}</title>
    <style>
        @page { margin: 40px 75px 70px 75px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #000; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; }
        .center { text-align: center; }
        .right { text-align: right; }
        .doc-head { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 22px; }
        .doc-title { font-size: 20px; font-weight: bold; letter-spacing: 3px; }
        .section { margin-bottom: 22px; }
        .section-title { text-align: center; font-size: 12px; font-weight: bold; text-transform: uppercase; margin-bottom: 10px; }
        .grid td, .grid th { border: 1px solid #000; padding: 7px 8px; vertical-align: top; }
        .grid th { text-align: center; font-size: 10px; background: #f2f2f2; }
        .grid td.lbl { background: #f2f2f2; white-space: nowrap; font-size: 10px; }
        .info-table td { padding: 4px 6px; vertical-align: top; font-size: 11px; }
        .info-table td.lbl { width: 22%; white-space: nowrap; }
        .info-table td.val { font-weight: bold; }
        .split-table td { border: 1px solid #000; padding: 0; vertical-align: top; width: 50%; }
        .split-title { background: #d9d9d9; text-align: center; font-weight: bold; font-size: 10px; padding: 6px 8px; border-bottom: 1px solid #000; }
        .footer { position: fixed; bottom: -48px; left: 0; right: 0; border-top: 1px solid #000; padding-top: 5px; font-size: 9px; }
    </style>
</head>

<body>
    <div class="doc-head">
        <table>
            <tr>
                <td style="text-align: left; font-size: 11px; font-weight: bold;">{{ config('company.name') }}<br>{{ $officeLabel }}</td>
                <td class="right" style="vertical-align: middle; width: 1%;"><img src="{{ public_path('img/logo-eco.png') }}" style="height: 80px;" alt="Logo"></td>
            </tr>
        </table>
        <div class="doc-title">TRAVEL EXPENSE REPORT</div>
    </div>

    <div class="section">
        <div class="section-title">Employee &amp; Travel Information</div>
        <table class="grid">
            <tr>
                <td class="lbl" style="width: 16%">TER No</td>
                <td style="width: 34%; font-weight: bold;">{{ $val($report->document_number) }}</td>
                <td class="lbl" style="width: 16%">Employee</td>
                <td style="width: 34%; font-weight: bold;">{{ $val($employee?->name) }}</td>
            </tr>
            <tr>
                <td class="lbl">{{ $sourceLabel }}</td>
                <td style="font-weight: bold;">{{ $val($isTravelOrder ? $order?->order_number : $ticket?->document_number) }}</td>
                <td class="lbl">Department</td>
                <td style="font-weight: bold;">{{ $val($department?->name) }}</td>
            </tr>
            <tr>
                <td class="lbl">Trip Type</td>
                <td style="font-weight: bold;">{{ $tripTypeLabel }}</td>
                <td class="lbl">Region</td>
                <td style="font-weight: bold;">{{ $val($region) }}</td>
            </tr>
            <tr>
                <td class="lbl">Travel Period</td>
                <td style="font-weight: bold;">{{ $travelPeriod }}</td>
                <td class="lbl">Route</td>
                <td style="font-weight: bold;">{{ $val($route) }}</td>
            </tr>
            <tr>
                <td class="lbl">Purpose</td>
                <td colspan="3" style="font-weight: bold;">{{ $val($purpose) }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Employee Bank Account</div>
        <table class="grid">
            <tr>
                <td class="lbl" style="width: 16%">Bank</td>
                <td style="width: 34%">{{ $val($employee?->employee?->bank_name) }}</td>
                <td class="lbl" style="width: 16%">Account Holder</td>
                <td style="width: 34%">{{ $val($employee?->name) }}</td>
            </tr>
            <tr>
                <td class="lbl">Account Number</td>
                <td>{{ $val($employee?->employee?->bank_account_number) }}</td>
                <td class="lbl">Transfer Purpose</td>
                <td>{{ $transferPurpose }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Expense Summary - Category x Currency</div>
        @if ($isTravelOrder)
            @forelse ($expenseSummaryGroups as $group)
                <table class="grid" style="margin-bottom: 12px;">
                    <tr>
                        <th style="width: 50%; text-align: left;">Category</th>
                        <th style="text-align: right;">{{ $group['currency'] }}</th>
                    </tr>
                    @foreach ($group['rows'] as $name => $amount)
                        <tr>
                            <td>{{ $name }}</td>
                            <td class="right">{{ $group['currency'] . ' ' . $formatAmount($amount, $group['currency']) }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td style="font-weight: bold;">Total Expense</td>
                        <td class="right" style="font-weight: bold;">{{ $group['currency'] . ' ' . $formatAmount($group['total'], $group['currency']) }}</td>
                    </tr>
                </table>
            @empty
                <table class="grid"><tr><td class="center">-</td></tr></table>
            @endforelse
        @elseif ($isReimbursement)
            <table class="grid">
                <tr>
                    <td style="width: 50%">Actual Ticket Amount</td>
                    <td>{{ $money($report->total_actual_amount) }}</td>
                </tr>
                <tr>
                    <td>Fare Reference</td>
                    <td>{{ $money($report->total_fare_reference) }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Eligible Reimbursement</td>
                    <td style="font-weight: bold;">{{ $money(min((float) ($report->total_actual_amount ?? 0), (float) ($report->total_fare_reference ?? 0))) }}</td>
                </tr>
            </table>
        @else
            <table class="grid">
                <tr>
                    <td style="width: 50%">Annual Ticket Settlement</td>
                    <td>{{ $money($report->employee_excess) . ' Excess' }}</td>
                </tr>
            </table>
        @endif
    </div>

    @if ($isTravelOrder)
        <div class="section">
            <div class="section-title">Travel Expense Settlement</div>
            @forelse ($settlementGroups as $group)
                <table class="grid" style="margin-bottom: 12px;">
                    <tr><th colspan="3" style="text-align: left;">Travel Expense Settlement - {{ $group['currency'] }}</th></tr>
                    <tr>
                        <td colspan="2" style="font-weight: bold;">Total Eligible Expense (Estimated)</td>
                        <td class="right" style="font-weight: bold;">{{ $group['currency'] . ' ' . $formatAmount($group['totalEligible'], $group['currency']) }}</td>
                    </tr>
                    <tr><th colspan="3" style="text-align: left;">A. Fixed Entitlement</th></tr>
                    <tr>
                        <th style="width: 50%; text-align: left;">Category</th>
                        <th style="width: 25%; text-align: right;">Actual</th>
                        <th style="width: 25%; text-align: right;">Eligible</th>
                    </tr>
                    @forelse ($group['fixedRows'] as $row)
                        <tr>
                            <td style="width: 50%">{{ $row['name'] }}</td>
                            <td class="right" style="width: 25%">{{ $group['currency'] . ' ' . $formatAmount($row['actual'], $group['currency']) }}</td>
                            <td class="right" style="width: 25%">{{ $group['currency'] . ' ' . $formatAmount($row['eligible'], $group['currency']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="center">No fixed entitlement claimed.</td></tr>
                    @endforelse
                    <tr>
                        <td colspan="2" style="font-weight: bold; background: #f2f2f2;">Eligible Fixed Entitlement</td>
                        <td class="right" style="font-weight: bold; background: #f2f2f2;">{{ $group['currency'] . ' ' . $formatAmount($group['fixedTotal'], $group['currency']) }}</td>
                    </tr>
                    <tr><th colspan="3" style="text-align: left;">B. Receipt-Based Expenses</th></tr>
                    <tr>
                        <th style="width: 50%; text-align: left;">Category</th>
                        <th style="width: 25%; text-align: right;">Actual</th>
                        <th style="width: 25%; text-align: right;">Eligible</th>
                    </tr>
                    @forelse ($group['receiptRows'] as $row)
                        <tr>
                            <td>{{ $row['name'] }}</td>
                            <td class="right">{{ $group['currency'] . ' ' . $formatAmount($row['actual'], $group['currency']) }}</td>
                            <td class="right">{{ $group['currency'] . ' ' . $formatAmount($row['eligible'], $group['currency']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="center">No receipt-based expense claimed.</td></tr>
                    @endforelse
                    <tr>
                        <td colspan="2" style="font-weight: bold; background: #f2f2f2;">Eligible Receipt-Based Expenses</td>
                        <td class="right" style="font-weight: bold; background: #f2f2f2;">{{ $group['currency'] . ' ' . $formatAmount($group['receiptTotal'], $group['currency']) }}</td>
                    </tr>
                    <tr>
                        <td colspan="2" style="font-weight: bold;">Travel Advance Received</td>
                        <td class="right" style="font-weight: bold;">{{ $group['currency'] . ' ' . $formatAmount($group['advance'], $group['currency']) }}</td>
                    </tr>
                    <tr>
                        <td colspan="2" style="font-size: 10px; padding-left: 12px;">Meals Advance</td>
                        <td class="right" style="font-size: 10px;">{{ $group['currency'] . ' ' . $formatAmount($group['advanceMeal'], $group['currency']) }}</td>
                    </tr>
                    <tr>
                        <td colspan="2" style="font-size: 10px; padding-left: 12px;">Pocket Money Advance</td>
                        <td class="right" style="font-size: 10px;">{{ $group['advancePocket'] > 0 ? $group['currency'] . ' ' . $formatAmount($group['advancePocket'], $group['currency']) : '-' }}</td>
                    </tr>
                    <tr>
                        <td colspan="2" style="font-weight: bold;">{{ $group['settlement']['title'] }} ({{ $group['settlement']['chip'] }})</td>
                        <td class="right" style="font-weight: bold;">{{ $group['settlement']['amount'] > 0 ? $group['currency'] . ' ' . $formatAmount($group['settlement']['amount'], $group['currency']) : '-' }}</td>
                    </tr>
                </table>
            @empty
                <div style="font-style: italic;">No settlement data.</div>
            @endforelse
        </div>

        <div class="section">
            <div class="section-title">Daily Expense Detail</div>
            <table class="grid">
                <thead>
                    <tr>
                        <th style="width: 14%">Date</th>
                        <th style="width: 16%">Category</th>
                        <th style="width: 24%">Description</th>
                        <th class="center" style="width: 10%">Currency</th>
                        <th class="right" style="width: 22%">Amount</th>
                        <th class="center" style="width: 14%">Review</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dailyRows as $row)
                        <tr>
                            <td>{{ $date($row['date']) }}</td>
                            <td>{{ $row['category'] }}</td>
                            <td>{{ $val($row['description']) }}</td>
                            <td class="center">{{ $row['currency'] }}</td>
                            <td class="right">{{ $row['currency'] . ' ' . $formatAmount($row['amount'], $row['currency']) }}</td>
                            <td class="center">
                                @if ($row['review'] === 'Manual Review')
                                    <span style="display: inline; padding: 3px 6px; border-radius: 4px; font-weight: bold; background-color: #FEF3C7; color: #B45309;">Manual Review</span>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="center">-</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    <div class="section">
        <div class="section-title">{{ $isTravelOrder ? 'Approval & Processing' : 'Reviewed & Approved By' }}</div>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 6%">No</th>
                    <th style="width: 24%">Role</th>
                    <th style="width: 23%">Name</th>
                    <th class="center" style="width: 22%">Date &amp; Time</th>
                    <th class="center" style="width: 25%">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($approvals as $row)
                    @php
                        [$statusLabel, $statusBg, $statusColor] = $approvalStatusMeta[$row->status] ?? [$row->status, '#F3F4F6', '#6B7280'];
                        // Pending sama seperti PDF Annual Ticket: awaiting sesuai action tahap, warna kuning
                        if ($row->status === 'pending') {
                            $statusLabel = $row->matrixStep?->action_type === 'check' ? 'Awaiting Review' : 'Awaiting Approval';
                            [$statusBg, $statusColor] = ['#FEF9C3', '#A16207'];
                        }
                        // Label tahap mengikuti step matrix (mis. Admin.GMO), baris requested memakai role submitter
                        $roleLabel = $row->matrixStep?->label ?? str_replace(' ', '.', $row->role?->name ?? '-');
                        // Tahap yang terikat unit organisasi ditulis dengan namanya langsung:
                        // section spesifik > area > department, mis. "Operation Control (Supervisor)"
                        $unit = $row->matrixStep?->section?->name
                            ?? ($row->matrixStep?->area ? str_replace("'", '', $row->matrixStep->area) : null)
                            ?? $row->matrixStep?->department?->name;
                        if ($unit) {
                            $roleLabel = $unit.' ('.$roleLabel.')';
                        } elseif (($row->role?->name ?? '') === 'Sect Head') {
                            // Sect Head tanpa unit di step -> section pengaju, mis. "Finance & Treasury (Sect.Head)"
                            $roleLabel = ($section?->name ?? 'Section').' ('.$roleLabel.')';
                        } elseif (($row->role?->name ?? '') === 'Dept Head') {
                            // Dept Head tanpa unit di step -> department pengaju, mis. "Finance & Accounting (Dept.Head)"
                            $roleLabel = ($department?->name ?? 'Department').' (Dept.Head)';
                        } elseif (($row->role?->name ?? '') === 'Div Head') {
                            // Div Head -> divisi yang menaungi department pengaju, mis. "Division X (Div.Head)"
                            $roleLabel = ($requesterDivision?->division_name ?? 'Division').' (Div.Head)';
                        }
                    @endphp
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td>{{ $roleLabel }}</td>
                        <td>{{ $row->user?->name ?? '-' }}</td>
                        <td class="center">{{ $dateTime($row->acted_at) }}</td>
                        <td class="center">
                            <span style="display: inline; padding: 3px 6px; border-radius: 4px; font-weight: bold; background-color: {{ $statusBg }}; color: {{ $statusColor }};">{{ $statusLabel }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="center">-</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @php
        // Halaman lampiran per jenis report:
        // - Travel order: semua bukti struk yang di-upload employee (1 halaman per bukti)
        // - Annual ticket reimbursement: file yang di-upload employee (e-ticket + boarding pass + invoice)
        // - Annual ticket excess: e-ticket dari GMO (booking) + bukti pembayaran excess ke Finance
        $excessProof = (! $isReimbursement && $report->proof_of_payment_path) ? $report->proof_of_payment_path : null;
        $gmoETicket = (! $isReimbursement && $ticket?->booking?->e_ticket_path) ? $ticket?->booking?->e_ticket_path : null;

        $attachmentPages = collect();
        if ($isTravelOrder) {
            foreach ($expenses->filter(fn ($row) => $row->attachment_path)->values() as $row) {
                $attachmentPages->push(['label' => 'Day ' . $row->day_number . ' - ' . $detailCategoryLabel($row), 'path' => $row->attachment_path]);
            }
        } elseif ($isReimbursement) {
            foreach ($attachments as $attachment) {
                $attachmentPages->push(['label' => 'E-Ticket + Boarding Pass + Invoice', 'path' => $attachment->file_path]);
            }
        } else {
            if ($gmoETicket) {
                $attachmentPages->push(['label' => 'E-Ticket from GMO', 'path' => $gmoETicket]);
            }

            if ($excessProof) {
                $attachmentPages->push(['label' => 'Proof of Excess Payment', 'path' => $excessProof]);
            }
        }
        $totalAttachments = $attachmentPages->count();
    @endphp

    @foreach ($attachmentPages as $page)
        @php
            $ext = strtolower(pathinfo($page['path'], PATHINFO_EXTENSION));
            $isImage = in_array($ext, ['jpg', 'jpeg', 'png']);
        @endphp
        <div style="page-break-before: always;">
            <div class="section-title" style="color: #808080;">Attachment {{ $loop->iteration }} of {{ $totalAttachments }} - {{ $page['label'] }}</div>
            @if ($isImage)
                <img src="{{ storage_path('app/public/' . $page['path']) }}" style="width: 100%;" alt="{{ $page['label'] }}">
            @else
                <div style="font-style: italic;">({{ strtoupper($ext) }} file - refer to the attached original file)</div>
            @endif
        </div>
    @endforeach

    <div class="footer">
        Generated on {{ now()->format('d M Y H:i') }}
    </div>
</body>
</html>
