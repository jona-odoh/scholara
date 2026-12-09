<?php

namespace App\Modules\HR\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\School;
use App\Modules\HR\Models\JobPosting;
use App\Modules\HR\Services\HRService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CareersController extends Controller
{
    public function __construct(
        protected HRService $hrService,
    ) {}

    public function index(string $schoolSlug): View
    {
        $school = School::query()
            ->where('slug', $schoolSlug)
            ->where('is_active', true)
            ->firstOrFail();

        $postings = JobPosting::query()
            ->forSchool($school)
            ->where('status', 'open')
            ->whereDate('deadline', '>=', now()->toDateString())
            ->orderBy('deadline')
            ->get();

        return view('hr::careers', [
            'school' => $school,
            'postings' => $postings,
        ]);
    }

    public function apply(Request $request, string $schoolSlug, int $jobPosting): RedirectResponse
    {
        $school = School::query()
            ->where('slug', $schoolSlug)
            ->where('is_active', true)
            ->firstOrFail();

        $posting = JobPosting::query()
            ->forSchool($school)
            ->where('status', 'open')
            ->findOrFail($jobPosting);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:32'],
            'cv' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:4096'],
            'cover_letter' => ['nullable', 'string', 'max:3000'],
        ]);

        $this->hrService->submitJobApplication($posting, $validated, $request->file('cv'));

        return redirect()
            ->route('hr.careers', $school->slug)
            ->with('career_success', "Application submitted for {$posting->title}!");
    }
}
