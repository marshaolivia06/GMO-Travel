@php
    $claimLabels = [
        'ticket_reimbursement' => 'Ticket Reimbursement',
        'excess_settlement' => 'Excess Settlement',
        'expense_claim' => 'Expense Claim',
    ];
    $sourceDocument = $report->travelOrder?->order_number ?? $report->annualTicket?->document_number;
    $firstDay = $report->days->first()?->date;
    $lastDay = $report->days->last()?->date;
@endphp

<div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e5e9;border-radius:8px;overflow:hidden;">

    <div style="padding:20px 28px;border-bottom:1px solid #e5e7eb;">
        <div style="font-size:18px;font-weight:700;letter-spacing:.2px;">
            TRAVEL EXPENSE REPORT AWAITING APPROVAL
        </div>
    </div>

    <div style="padding:28px;">

        <p style="font-size:14px;line-height:1.6;color:#666;margin:0 0 8px;">
            Hello,
        </p>

        <p style="font-size:14px;line-height:1.7;margin:0 0 24px;">
            Travel Expense Report <strong>{{ $report->document_number }}</strong> from
            <strong>{{ $report->employee->name ?? '-' }}</strong>
            is awaiting your approval as <strong>{{ $stageName }}</strong>.
        </p>

        <div style="border:1px solid #e2e5e9;border-radius:6px;padding:18px;margin-bottom:24px;">

            <div style="font-size:14px;font-weight:700;margin-bottom:16px;">
                Claim Details
            </div>

            <div style="margin-bottom:14px;">
                <div style="font-size:12px;color:#777;margin-bottom:4px;">
                    Claim Type
                </div>

                <div style="font-size:14px;font-weight:600;">
                    {{ $claimLabels[$report->claim_type] ?? $report->claim_type }}
                </div>
            </div>

            @if ($sourceDocument)
                <div style="margin-bottom:14px;">
                    <div style="font-size:12px;color:#777;margin-bottom:4px;">
                        Source Document
                    </div>

                    <div style="font-size:14px;font-weight:600;">
                        {{ $sourceDocument }}
                    </div>
                </div>
            @endif

            @if ($firstDay && $lastDay)
                <div>
                    <div style="font-size:12px;color:#777;margin-bottom:4px;">
                        Period
                    </div>

                    <div style="font-size:14px;font-weight:600;">
                        {{ \Carbon\Carbon::parse($firstDay)->format('d M Y') }} –
                        {{ \Carbon\Carbon::parse($lastDay)->format('d M Y') }}
                    </div>
                </div>
            @endif

        </div>

        <p style="margin:0;">
            <a href="{{ config('app.frontend_url') }}"
               style="display:inline-block;padding:11px 20px;background:#333333;color:#ffffff;text-decoration:none;border-radius:6px;font-size:14px;font-weight:600;">
                Open Application
            </a>
        </p>

    </div>

    <div style="padding:16px 28px;border-top:1px solid #e5e7eb;font-size:12px;line-height:1.5;color:#888;">
        This email was sent automatically by GMO Travel. Please do not reply to this email.
    </div>

</div>
