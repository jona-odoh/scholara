<?php

namespace App\Modules\AI\Filament\Widgets;

use App\Modules\Academics\Models\Term;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Models\ReportCard;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TopPerformersWidget extends TableWidget
{
    protected static ?int $sort = 5;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $schoolId = (int) (app(TenantContext::class)->getSchoolId() ?? auth()->user()?->school_id ?? 0);
        $termId = $schoolId > 0
            ? Term::query()->forSchool($schoolId)->where('is_current', true)->value('id')
            : null;

        return $table
            ->heading('Top 10 Performers (Current Term)')
            ->query(
                ReportCard::query()
                    ->with(['student', 'schoolClass'])
                    ->when($termId !== null, fn ($q) => $q->where('term_id', $termId))
                    ->orderByDesc('average')
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('student.full_name')
                    ->label('Student')
                    ->weight('bold'),
                TextColumn::make('student.admission_no')
                    ->label('Admission No'),
                TextColumn::make('schoolClass.display_name')
                    ->label('Class'),
                TextColumn::make('average')
                    ->label('Average')
                    ->suffix('%')
                    ->badge()
                    ->color('success'),
                TextColumn::make('position')
                    ->label('Rank')
                    ->placeholder('—'),
            ])
            ->paginated(false);
    }
}
