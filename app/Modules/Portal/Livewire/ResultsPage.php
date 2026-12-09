<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Academics\Models\Term;
use App\Modules\Core\Models\User;
use App\Modules\Exams\Models\ReportCard;
use App\Modules\Exams\Models\Result;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('portal::layouts.portal')]
#[Title('Results')]
class ResultsPage extends Component
{
    public function render(PortalContextService $portalContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $schoolId = (int) $user->school_id;
        $requestedChild = request()->filled('child') ? request()->integer('child') : null;
        $child = $portalContext->getActiveChild($user, $requestedChild);

        $terms = Term::query()->forSchool($schoolId)->orderByDesc('starts_at')->get();
        $termReports = [];

        if ($child !== null) {
            foreach ($terms as $term) {
                $publishedResults = Result::query()
                    ->forSchool($schoolId)
                    ->with('subject')
                    ->where('student_id', $child->getKey())
                    ->where('term_id', $term->getKey())
                    ->where('is_published', true)
                    ->orderBy('subject_id')
                    ->get();

                $reportCard = ReportCard::query()
                    ->forSchool($schoolId)
                    ->where('student_id', $child->getKey())
                    ->where('term_id', $term->getKey())
                    ->where('is_published', true)
                    ->first();

                $termReports[] = [
                    'term' => $term,
                    'results' => $publishedResults,
                    'report_card' => $reportCard,
                ];
            }
        }

        return view('portal::livewire.results', [
            'child' => $child,
            'termReports' => $termReports,
        ]);
    }
}
