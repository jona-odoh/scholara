<?php

namespace App\Modules\HR\Filament\Resources;

use App\Modules\HR\Filament\Resources\AppraisalResource\Pages;
use App\Modules\HR\Models\Appraisal;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AppraisalResource extends Resource
{
    protected static ?string $model = Appraisal::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedStar;

    protected static string | UnitEnum | null $navigationGroup = 'HR & Payroll';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        $recalc = function (Get $get, Set $set): void {
            $scores = [
                (int) ($get('punctuality_score') ?: 0),
                (int) ($get('syllabus_coverage_score') ?: 0),
                (int) ($get('student_pass_rate_score') ?: 0),
                (int) ($get('discipline_score') ?: 0),
            ];
            $set('overall_score', number_format(array_sum($scores) / 4, 2, '.', ''));
        };

        return $schema
            ->components([
                Section::make('Staff Appraisal')
                    ->schema([
                        Select::make('user_id')
                            ->label('Staff Member')
                            ->relationship('staff', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('period')
                            ->default(date('Y').' Term 1')
                            ->required()
                            ->maxLength(64),
                        TextInput::make('punctuality_score')
                            ->numeric()->integer()->minValue(1)->maxValue(5)->default(4)
                            ->live()->afterStateUpdated($recalc)->required(),
                        TextInput::make('syllabus_coverage_score')
                            ->numeric()->integer()->minValue(1)->maxValue(5)->default(4)
                            ->live()->afterStateUpdated($recalc)->required(),
                        TextInput::make('student_pass_rate_score')
                            ->numeric()->integer()->minValue(1)->maxValue(5)->default(4)
                            ->live()->afterStateUpdated($recalc)->required(),
                        TextInput::make('discipline_score')
                            ->numeric()->integer()->minValue(1)->maxValue(5)->default(4)
                            ->live()->afterStateUpdated($recalc)->required(),
                        TextInput::make('overall_score')
                            ->label('Overall Score (Auto Avg)')
                            ->numeric()
                            ->default(4.00)
                            ->readOnly(),
                        Select::make('status')
                            ->options([
                                'draft' => 'Draft',
                                'submitted' => 'Submitted',
                                'approved' => 'Approved',
                            ])
                            ->default('submitted')
                            ->required(),
                        Textarea::make('comments')->rows(3)->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('staff.name')->label('Staff')->searchable()->sortable(),
                TextColumn::make('period')->searchable()->sortable(),
                TextColumn::make('overall_score')
                    ->label('Overall Score')
                    ->formatStateUsing(fn ($state): string => str_repeat('★', (int) round((float) $state))." ({$state}/5)")
                    ->color('warning')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'submitted' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAppraisals::route('/'),
            'create' => Pages\CreateAppraisal::route('/create'),
            'edit' => Pages\EditAppraisal::route('/{record}/edit'),
        ];
    }
}
