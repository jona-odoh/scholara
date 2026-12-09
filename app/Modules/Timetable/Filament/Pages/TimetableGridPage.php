<?php

namespace App\Modules\Timetable\Filament\Pages;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Core\Models\User;
use App\Modules\Timetable\Models\TimetableSlot;
use App\Modules\Timetable\Services\TimetableService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class TimetableGridPage extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string | UnitEnum | null $navigationGroup = 'Timetable';

    protected static ?string $navigationLabel = 'Weekly Grid';

    protected static ?string $title = 'Weekly Timetable Grid';

    protected static ?int $navigationSort = 2;

    protected string $view = 'timetable::filament.timetable-grid';

    public ?int $classId = null;

    public ?int $teacherId = null;

    public function mount(): void
    {
        $this->classId = SchoolClass::query()->value('id');
    }

    public function updatedClassId(): void
    {
        if ($this->classId) {
            $this->teacherId = null;
        }
    }

    public function updatedTeacherId(): void
    {
        if ($this->teacherId) {
            $this->classId = null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $service = app(TimetableService::class);
        $grouped = [];

        if ($this->teacherId) {
            $grouped = $service->getTimetableForTeacher($this->teacherId);
        } elseif ($this->classId) {
            $grouped = $service->getTimetableForClass($this->classId);
        }

        $timeSlots = collect($grouped)
            ->flatten()
            ->map(fn (TimetableSlot $s): string => substr((string) $s->start_time, 0, 5).' - '.substr((string) $s->end_time, 0, 5))
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($timeSlots === []) {
            $timeSlots = array_map(
                fn (array $p): string => substr($p['start'], 0, 5).' - '.substr($p['end'], 0, 5),
                TimetableService::DEFAULT_PERIODS,
            );
        }

        return [
            'classes' => SchoolClass::query()->orderBy('name')->get(),
            'teachers' => User::query()->whereHas('roles', fn ($q) => $q->where('name', 'teacher'))->orderBy('name')->get(),
            'days' => [
                'mon' => 'Monday',
                'tue' => 'Tuesday',
                'wed' => 'Wednesday',
                'thu' => 'Thursday',
                'fri' => 'Friday',
            ],
            'timeSlots' => $timeSlots,
            'grouped' => $grouped,
        ];
    }
}
