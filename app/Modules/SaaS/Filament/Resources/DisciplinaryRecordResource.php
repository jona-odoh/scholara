<?php

namespace App\Modules\SaaS\Filament\Resources;

use App\Modules\Admission\Models\Student;
use App\Modules\SaaS\Filament\Resources\DisciplinaryRecordResource\Pages;
use App\Modules\SaaS\Models\DisciplinaryRecord;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DisciplinaryRecordResource extends Resource
{
    protected static ?string $model = DisciplinaryRecord::class;

    protected static ?string $navigationLabel = 'Disciplinary Records';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static string | UnitEnum | null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Disciplinary Incident')
                    ->schema([
                        Select::make('student_id')
                            ->label('Student')
                            ->options(fn (): array => Student::query()->orderBy('first_name')->get()->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->full_name} ({$s->admission_no})"])->all())
                            ->searchable()
                            ->required(),
                        DatePicker::make('incident_date')->default(now())->required(),
                        Select::make('type')->options(['late' => 'Late Arrival', 'misconduct' => 'Misconduct', 'fighting' => 'Fighting', 'truancy' => 'Truancy', 'dress_code' => 'Dress Code', 'other' => 'Other'])->required(),
                        Textarea::make('description')->required()->columnSpanFull()->rows(3),
                        Textarea::make('action_taken')->columnSpanFull()->rows(2),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')->label('Student')->searchable(['first_name', 'last_name'])->weight('bold'),
                TextColumn::make('incident_date')->date()->sortable(),
                TextColumn::make('type')->badge()->color('danger'),
                TextColumn::make('action_taken')->limit(40)->placeholder('—'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDisciplinaryRecords::route('/'),
            'create' => Pages\CreateDisciplinaryRecord::route('/create'),
        ];
    }
}
