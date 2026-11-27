<?php

namespace App\Jobs;

use App\Mail\NewLeadNotificationMail;
use App\Models\Lead;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendLeadNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $leadId,
        public readonly string $recipientEmail,
    ) {}

    public function handle(): void
    {
        if (config('mail.default') === 'log') {
            return;
        }

        $lead = Lead::find($this->leadId);
        if (! $lead) {
            return;
        }

        Mail::to($this->recipientEmail)->send(new NewLeadNotificationMail($lead));
    }
}
