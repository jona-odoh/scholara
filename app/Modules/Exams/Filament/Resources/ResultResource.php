<?php

namespace App\Modules\Exams\Filament\Resources;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Exams\Filament\Resources\ResultResource\Pages;
use App\Modules\Exams\Models\Result;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ResultResource extends Resource
{
    protected static ?string $model = Result::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string | UnitEnum | null $navigationGroup = 'Exams';

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        $schoolId = app(\App\Modules\Core\Support\TenantContext::class)->getSchoolId() ?? auth()->user()?->school_id;
        if (! $schoolId) {
            return true;
        }
        $school = \App\Modules\Core\Models\School::query()->find($schoolId);

        return ($school?->school_type ?? 'secondary') !== 'montessori';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')
                    ->label('Student')
                    ->searchable(['first_name', 'last_name']),
                TextColumn::make('schoolClass.display_name')
                    ->label('Class'),
                TextColumn::make('subject.name')
                    ->label('Subject')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ca1')->label('CA1')->placeholder('—'),
                TextColumn::make('ca2')->label('CA2')->placeholder('—'),
                TextColumn::make('exam')->label('Exam')->placeholder('—'),
                TextColumn::make('total')->weight('bold')->sortable(),
                TextColumn::make('grade')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'A', 'B' => 'success',
                        'C', 'D' => 'warning',
                        default => 'danger',
                    })
                    ->sortable(),
                TextColumn::make('position')->label('Pos')->placeholder('—')->sortable(),
                IconColumn::make('is_published')->label('Published')->boolean()->sortable(),
            ])
            ->filters([
                SelectFilter::make('class_id')
                    ->label('Class')
                    ->options(fn (): array => SchoolClass::query()
                        ->get()
                        ->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])
                        ->all()),
                SelectFilter::make('subject_id')->label('Subject')->relationship('subject', 'name'),
                SelectFilter::make('term_id')->label('Term')->relationship('term', 'name'),
                TernaryFilter::make('is_published')->label('Published'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListResults::route('/'),
        ];
    }
}
