<?php

namespace App\Modules\Exams\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Exams\Services\ResultService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResultCheckerController extends Controller
{
    public function __construct(
        protected ResultService $resultService,
    ) {}

    public function index(Request $request): View
    {
        $resultData = null;

        if ($request->filled('admission_no') && $request->filled('pin_code')) {
            $resultData = $this->resultService->checkResult(
                pinCode: $request->string('pin_code')->toString(),
                admissionNo: $request->string('admission_no')->toString(),
            );
        }

        return view('exams::results.check', [
            'resultData' => $resultData,
        ]);
    }

    public function check(Request $request): View
    {
        $validated = $request->validate([
            'admission_no' => ['required', 'string', 'max:64'],
            'pin_code' => ['required', 'string', 'max:32'],
        ]);

        $resultData = $this->resultService->checkResult(
            pinCode: $validated['pin_code'],
            admissionNo: $validated['admission_no'],
        );

        return view('exams::results.check', [
            'resultData' => $resultData,
        ]);
    }
}
