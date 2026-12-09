<?php

namespace App\Modules\Exams\Filament\Pages;

use App\Modules\Academics\Models\ClassSubject;
use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\User;
use App\Modules\Exams\Models\Assessment;
use App\Modules\Exams\Models\Score;
use App\Modules\Exams\Services\ResultService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ScoreEntry extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string | UnitEnum | null $navigationGroup = 'Exams';

    protected static ?string $navigationLabel = 'Score Entry';

    protected static ?int $navigationSort = 2;

    protected string $view = 'exams::filament.score-entry';

    public ?int $termId = null;

    public ?int $classId = null;

    public ?int $subjectId = null;

    public string $assessmentType = 'ca1';

    /** @var array<int, string|float|null> */
    public array $scores = [];

    public ?int $maxScore = 20;

    public ?string $assignedTeacherName = null;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user === null || ! $user->is_active) {
            return false;
        }

        return $user->is_super_admin
            || $user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'principal', 'teacher']);
    }

    public function mount(): void
    {
        $this->termId = Term::query()->where('is_current', true)->value('id')
            ?? Term::query()->value('id');
        $this->classId = SchoolClass::query()->value('id');
        $this->subjectId = Subject::query()->value('id');
        $this->loadScores();
    }

    public function loadScores(): void
    {
        $this->scores = [];
        $this->assignedTeacherName = null;
        $this->maxScore = ResultService::DEFAULT_MAX_SCORES[$this->assessmentType] ?? 20;

        if (! $this->classId || ! $this->subjectId || ! $this->termId) {
            return;
        }

        $assignment = ClassSubject::query()
            ->with('teacher')
            ->where('class_id', $this->classId)
            ->where('subject_id', $this->subjectId)
            ->first();

        $this->assignedTeacherName = $assignment?->teacher?->name ?? 'Unassigned';

        $assessment = Assessment::query()
            ->where('term_id', $this->termId)
            ->where('class_id', $this->classId)
            ->where('subject_id', $this->subjectId)
            ->where('type', $this->assessmentType)
            ->first();

        if ($assessment !== null) {
            $this->maxScore = (int) $assessment->max_score;
        }

        $existing = $assessment !== null
            ? Score::query()->where('assessment_id', $assessment->getKey())->pluck('score', 'student_id')->all()
            : [];

        $students = Student::query()
            ->where('class_id', $this->classId)
            ->where('status', 'active')
            ->orderBy('last_name')
            ->get();

        foreach ($students as $student) {
            $this->scores[$student->getKey()] = $existing[$student->getKey()] ?? null;
        }
    }

    public function saveScores(): void
    {
        if (! $this->classId || ! $this->subjectId || ! $this->termId) {
            Notification::make()->title('Select Term, Class, Subject, and Type first.')->warning()->send();

            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $service = app(ResultService::class);

        $assessment = $service->createAssessment(
            termId: $this->termId,
            classId: $this->classId,
            subjectId: $this->subjectId,
            type: $this->assessmentType,
            createdBy: $user->getKey(),
        );

        $count = $service->enterBulkScores($assessment->getKey(), $this->scores, $user, 'Filament score entry');

        Notification::make()
            ->title("Saved {$count} score(s) successfully.")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'terms' => Term::query()->pluck('name', 'id')->all(),
            'classes' => SchoolClass::query()->get()->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])->all(),
            'subjects' => Subject::query()->pluck('name', 'id')->all(),
            'students' => $this->classId
                ? Student::query()->where('class_id', $this->classId)->where('status', 'active')->orderBy('last_name')->get()
                : collect(),
        ];
    }
}
