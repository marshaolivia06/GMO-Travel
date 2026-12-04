<?php

namespace Modules\TravelExpenseReport\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\TravelExpenseReport\Models\TravelExpenseReport;

class TravelExpenseReportRevisionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TravelExpenseReport $report,
        public string $actorName,
        public string $roleName,
        public string $remark
    ) {
    }

    public function build(): self
    {
        return $this
            ->subject("Travel Expense Report {$this->report->document_number} requires revision")
            ->view('travelexpensereport::emails.revision');
    }
}
