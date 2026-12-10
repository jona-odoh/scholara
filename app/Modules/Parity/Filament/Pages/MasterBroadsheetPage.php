<?php

namespace App\Modules\Parity\Filament\Pages;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Term;
use App\Modules\Parity\Models\Section;
use App\Modules\Parity\Services\BroadsheetService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class MasterBroadsheetPage extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string | UnitEnum | null $navigationGroup = 'Exams';

    protected static ?string $navigationLabel = 'Broadsheets & Merit';

    protected static ?string $title = 'Master Broadsheet & Merit List';

    protected static ?string $slug = 'broadsheets';

    protected static ?int $navigationSort = 6;

    protected string $view = 'parity::filament.broadsheet-page';

    public ?int $classId = null;

    public ?int $sectionId = null;

    public ?int $termId = null;

    public function mount(): void
    {
        $this->classId = SchoolClass::query()->value('id');
        $this->termId = Term::query()->where('is_current', true)->value('id') ?? Term::query()->value('id');
    }

    public function exportPdf(BroadsheetService $service)
    {
        if (! $this->classId || ! $this->termId) {
            return null;
        }

        $path = $service->exportBroadsheetPdf($this->classId, $this->sectionId, $this->termId);

        return response()->download($path);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $data = ($this->classId && $this->termId)
            ? app(BroadsheetService::class)->generateMasterBroadsheet($this->classId, $this->sectionId, $this->termId)
            : ['subjects' => [], 'rows' => []];

        return [
            'classes' => SchoolClass::query()->orderBy('name')->get(),
            'sections' => $this->classId ? Section::query()->where('class_id', $this->classId)->get() : collect(),
            'terms' => Term::query()->orderByDesc('id')->get(),
            'subjects' => $data['subjects'],
            'rows' => $data['rows'],
        ];
    }
}
