<?php

namespace App\Modules\HR\Filament\Resources;

use App\Modules\HR\Filament\Resources\JobPostingResource\Pages;
use App\Modules\HR\Filament\Resources\JobPostingResource\RelationManagers\ApplicationsRelationManager;
use App\Modules\HR\Models\JobPosting;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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

class JobPostingResource extends Resource
{
    protected static ?string $model = JobPosting::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string | UnitEnum | null $navigationGroup = 'HR & Payroll';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Job Posting')
                    ->schema([
                        TextInput::make('title')->required()->maxLength(160),
                        TextInput::make('department')->required()->maxLength(64),
                        TextInput::make('salary_range')->placeholder('₦120,000 - ₦180,000')->maxLength(120),
                        DatePicker::make('deadline')->required(),
                        Select::make('status')
                            ->options(['open' => 'Open', 'closed' => 'Closed'])
                            ->default('open')
                            ->required(),
                        Textarea::make('description')->required()->rows(4)->columnSpanFull(),
                        Textarea::make('requirements')->required()->rows(4)->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('department')->badge()->sortable(),
                TextColumn::make('deadline')->date()->sortable(),
                TextColumn::make('applications_count')->label('Applications')->counts('applications')->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'open' ? 'success' : 'gray')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['open' => 'Open', 'closed' => 'Closed']),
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

    public static function getRelations(): array
    {
        return [
            ApplicationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJobPostings::route('/'),
            'create' => Pages\CreateJobPosting::route('/create'),
            'edit' => Pages\EditJobPosting::route('/{record}/edit'),
        ];
    }
}
