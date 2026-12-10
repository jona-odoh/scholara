<?php

namespace App\Modules\Finance\Jobs;

use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\School;
use App\Modules\Finance\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DueFeeReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(CommunicationService $communicationService): void
    {
        School::query()->where('is_active', true)->chunkById(50, function ($schools) use ($communicationService): void {
            foreach ($schools as $school) {
                $overdueInvoices = Invoice::query()
                    ->forSchool((int) $school->id)
                    ->where('balance_kobo', '>', 0)
                    ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                    ->whereDate('due_date', '<=', now()->addDays(3)->toDateString())
                    ->limit(100)
                    ->get();

                foreach ($overdueInvoices as $invoice) {
                    try {
                        $communicationService->sendFeeReminder((int) $invoice->id);
                    } catch (\Throwable) {
                        // Continue with remaining invoices
                    }
                }
            }
        });
    }
}
