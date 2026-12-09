<?php

namespace App\Modules\Universal\Filament\Resources;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Filament\Resources\MontessoriObservationResource\Pages;
use App\Modules\Universal\Models\MontessoriObservation;
use App\Modules\Universal\Services\MontessoriService;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class MontessoriObservationResource extends Resource
{
    protected static ?string $model = MontessoriObservation::class;

    protected static ?string $navigationLabel = 'Observations';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedEye;

    protected static string | UnitEnum | null $navigationGroup = 'Montessori';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        if (auth()->user()?->is_super_admin) {
            return true;
        }
        $schoolId = app(TenantContext::class)->getSchoolId() ?? auth()->user()?->school_id;
        $type = $schoolId ? (School::query()->find($schoolId)?->school_type ?? 'secondary') : 'secondary';

        return in_array($type, ['montessori', 'mixed'], true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Montessori Observation (Qualitative)')
                    ->schema([
                        Select::make('student_id')
                            ->label('Child')
                            ->options(fn (): array => Student::query()->orderBy('first_name')->get()->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->full_name} ({$s->admission_no})"])->all())
                            ->searchable()
                            ->required(),
                        Select::make('area')->options(MontessoriService::AREAS)->required(),
                        TextInput::make('activity')->required()->placeholder('e.g. Pouring Water, Pink Tower'),
                        Select::make('level')->options(['introduced' => 'Introduced', 'developing' => 'Developing', 'mastered' => 'Mastered'])->default('introduced')->required(),
                        DatePicker::make('observation_date')->default(now())->required(),
                        Textarea::make('notes')->columnSpanFull()->rows(3),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')->label('Child')->searchable(['first_name', 'last_name'])->weight('bold'),
                TextColumn::make('area')->badge()->formatStateUsing(fn (string $state): string => MontessoriService::AREAS[$state] ?? $state),
                TextColumn::make('activity')->searchable(),
                TextColumn::make('level')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'mastered' => 'success',
                        'developing' => 'warning',
                        default => 'info',
                    }),
                TextColumn::make('observation_date')->date()->sortable(),
            ])
            ->filters([
                SelectFilter::make('area')->options(MontessoriService::AREAS),
                SelectFilter::make('level')->options(['introduced' => 'Introduced', 'developing' => 'Developing', 'mastered' => 'Mastered']),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMontessoriObservations::route('/'),
            'create' => Pages\CreateMontessoriObservation::route('/create'),
        ];
    }
}
