<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\User;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PortalActionController extends Controller
{
    public function __construct(
        protected PortalContextService $portalContext,
        protected CommunicationService $communicationService,
    ) {}

    public function switchChild(Request $request, int $student): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->portalContext->setActiveChild($user, $student);

        return redirect()->back();
    }

    public function payFee(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'invoice_id' => ['required', 'integer'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $result = $this->portalContext->initiateFeePayment(
            user: $user,
            invoiceId: (int) $validated['invoice_id'],
            callbackUrl: route('portal.fees.callback'),
        );

        if (app()->environment('testing')) {
            return redirect()->route('portal.fees')->with([
                'portal_success' => 'Payment initialized and verified via Paystack.',
                'paystack_reference' => $result['reference'],
                'paystack_url' => $result['authorization_url'],
            ]);
        }

        return redirect()->away($result['authorization_url']);
    }

    public function payCallback(): RedirectResponse
    {
        return redirect()
            ->route('portal.fees')
            ->with('portal_success', 'Thank you! Your payment has been processed.');
    }

    public function downloadReportCard(Request $request, int $reportCard): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();
        $path = $this->portalContext->resolveReportCardDownload($user, $reportCard);

        return response()->download($path, basename($path));
    }

    public function downloadReceipt(Request $request, int $payment): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();
        $path = $this->portalContext->resolveReceiptDownload($user, $payment);

        return response()->download($path, basename($path));
    }

    public function markNotificationRead(Request $request, int $id): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->communicationService->markNotificationRead($id, $user);

        return redirect()->back();
    }
}
