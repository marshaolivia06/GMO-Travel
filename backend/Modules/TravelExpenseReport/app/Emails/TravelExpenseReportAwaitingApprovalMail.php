<?php

namespace Modules\TravelExpenseReport\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\TravelExpenseReport\Models\TravelExpenseReport;

class TravelExpenseReportAwaitingApprovalMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TravelExpenseReport $report,
        public string $stageName
    ) {
    }

    public function build(): self
    {
        return $this
            ->subject("Travel Expense Report {$this->report->document_number} awaiting your approval")
            ->view('travelexpensereport::emails.awaiting_approval');
    }
}
