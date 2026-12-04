<?php

namespace Modules\TravelExpenseReport\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\TravelExpenseReport\Models\TravelExpenseReport;

// Email progres ke requestor setiap ada check/approve pada alur approval TER
class TravelExpenseReportProgressMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TravelExpenseReport $report,
        public string $actorName,
        public string $roleName,
        public string $action,
        public ?string $note
    ) {
    }

    public function build(): self
    {
        $label = $this->action === 'checked' ? 'reviewed' : 'approved';

        return $this
            ->subject("Travel Expense Report {$this->report->document_number} {$label} by {$this->roleName}")
            ->view('travelexpensereport::emails.progress');
    }
}
