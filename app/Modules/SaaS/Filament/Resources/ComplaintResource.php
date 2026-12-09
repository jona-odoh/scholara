<?php

namespace App\Modules\SaaS\Filament\Resources;

use App\Modules\SaaS\Filament\Resources\ComplaintResource\Pages;
use App\Modules\SaaS\Models\Complaint;
use App\Modules\SaaS\Services\FrontOfficeService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ComplaintResource extends Resource
{
    protected static ?string $model = Complaint::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedExclamationCircle;

    protected static string | UnitEnum | null $navigationGroup = 'Front Office';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Complaint / Enquiry')
                    ->schema([
                        TextInput::make('complainant_name')->required(),
                        Select::make('complainant_type')->options(['parent' => 'Parent', 'student' => 'Student', 'staff' => 'Staff', 'visitor' => 'Visitor'])->default('parent')->required(),
                        TextInput::make('subject')->required()->columnSpanFull(),
                        Textarea::make('description')->required()->columnSpanFull()->rows(3),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('complainant_name')->searchable()->weight('bold'),
                TextColumn::make('complainant_type')->badge(),
                TextColumn::make('subject')->searchable(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => $state === 'resolved' ? 'success' : 'warning'),
            ])
            ->recordActions([
                Action::make('resolve')
                    ->label('Resolve')
                    ->color('success')
                    ->visible(fn (Complaint $record): bool => $record->status !== 'resolved')
                    ->schema([
                        Textarea::make('resolution')->required()->rows(3),
                    ])
                    ->action(function (Complaint $record, array $data, FrontOfficeService $service): void {
                        $service->resolveComplaint((int) $record->getKey(), (string) $data['resolution']);
                        Notification::make()->title('Complaint resolved.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListComplaints::route('/'),
            'create' => Pages\CreateComplaint::route('/create'),
        ];
    }
}
