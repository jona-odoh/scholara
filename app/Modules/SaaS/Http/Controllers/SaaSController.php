<?php

namespace App\Modules\SaaS\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\School;
use App\Modules\Portal\Services\PortalContextService;
use App\Modules\SaaS\Models\IdCard;
use App\Modules\SaaS\Services\BackupService;
use App\Modules\SaaS\Services\CardService;
use App\Modules\SaaS\Services\FrontOfficeService;
use App\Modules\SaaS\Services\SaaSService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SaaSController extends Controller
{
    public function cronSubscriptionCheck(Request $request, SaaSService $saasService): JsonResponse
    {
        $expected = (string) env('CRON_TOKEN', 'scholara-cron-secret');
        $provided = (string) ($request->query('token') ?? $request->header('X-Cron-Token') ?? '');

        if ($expected === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['message' => 'Unauthorized cron token.'], 403);
        }

        return response()->json([
            'status' => 'ok',
            'summary' => $saasService->checkSubscriptions(),
        ]);
    }

    public function renew(Request $request, SaaSService $saasService): JsonResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:paystack,flutterwave,bank_transfer'],
        ]);

        $invoice = $saasService->renewSubscription(
            schoolId: (int) $request->user()->school_id,
            paymentMethod: (string) $validated['payment_method'],
        );

        return response()->json([
            'invoice_no' => $invoice->invoice_no,
            'amount_kobo' => $invoice->amount_kobo,
            'status' => $invoice->status,
            'payment_method' => $invoice->payment_method,
        ]);
    }

    public function downloadBackup(Request $request, BackupService $backupService): BinaryFileResponse
    {
        $path = $backupService->createDatabaseBackup((int) $request->user()->school_id);

        return response()->download($path);
    }

    public function downloadStudentIdCard(
        Request $request,
        int $student,
        PortalContextService $portalContext,
        CardService $cardService,
    ): BinaryFileResponse {
        $authorizedStudent = $portalContext->assertCanAccessStudent($request->user(), $student);

        $card = IdCard::query()
            ->forSchool((int) $authorizedStudent->school_id)
            ->where('user_type', 'student')
            ->where('user_id', $authorizedStudent->getKey())
            ->where('status', 'active')
            ->latest('id')
            ->first() ?? $cardService->generateStudentIDCard((int) $authorizedStudent->getKey());

        $fullPath = storage_path('app'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, (string) $card->pdf_path));

        return response()->download($fullPath);
    }

    public function schoolLanding(string $school_slug): View
    {
        $school = School::query()->where('slug', $school_slug)->where('is_active', true)->firstOrFail();

        return view('saas::public.school-landing', ['school' => $school]);
    }

    public function brandedLogin(string $school_slug): View
    {
        $school = School::query()->where('slug', $school_slug)->where('is_active', true)->firstOrFail();

        return view('saas::public.branded-login', ['school' => $school]);
    }

    public function submitContact(Request $request, string $school_slug, FrontOfficeService $frontOfficeService): RedirectResponse
    {
        $school = School::query()->where('slug', $school_slug)->where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $frontOfficeService->createComplaint([
            'school_id' => $school->id,
            'complainant_name' => $validated['name'],
            'complainant_type' => 'visitor',
            'subject' => $validated['subject'],
            'description' => $validated['message'],
        ]);

        return back()->with('contact_success', 'Thank you! Your enquiry has been received by the school front office.');
    }
}
