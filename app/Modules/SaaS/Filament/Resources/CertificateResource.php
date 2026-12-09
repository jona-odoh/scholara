<?php

namespace App\Modules\SaaS\Filament\Resources;

use App\Modules\Admission\Models\Student;
use App\Modules\SaaS\Filament\Resources\CertificateResource\Pages;
use App\Modules\SaaS\Models\Certificate;
use App\Modules\SaaS\Services\CertificateService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CertificateResource extends Resource
{
    protected static ?string $model = Certificate::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string | UnitEnum | null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('certificate_no')->searchable()->weight('bold'),
                TextColumn::make('student.full_name')->label('Student')->searchable(['first_name', 'last_name']),
                TextColumn::make('type')->badge(),
                TextColumn::make('issued_at')->date(),
            ])
            ->headerActions([
                Action::make('generate')
                    ->label('Generate Certificate')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->schema([
                        Select::make('student_id')
                            ->label('Student')
                            ->options(fn (): array => Student::query()->orderBy('first_name')->get()->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->full_name} ({$s->admission_no})"])->all())
                            ->searchable()
                            ->required(),
                        Select::make('type')->options(['transfer' => 'Transfer Certificate', 'testimonial' => 'Testimonial', 'character' => 'Character Certificate', 'merit' => 'Merit Award'])->required(),
                        Textarea::make('content')->rows(3)->placeholder('Optional custom text'),
                    ])
                    ->action(function (array $data, CertificateService $service): void {
                        $cert = $service->generateCertificate((int) $data['student_id'], (string) $data['type'], $data['content'] ?? null);
                        Notification::make()->title("Certificate {$cert->certificate_no} generated.")->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('Download PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (Certificate $record): bool => ! empty($record->pdf_path))
                    ->action(fn (Certificate $record) => response()->download(storage_path('app/'.ltrim((string) $record->pdf_path, '/')))),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCertificates::route('/'),
        ];
    }
}
