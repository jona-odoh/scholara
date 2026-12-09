<?php

namespace App\Modules\Universal\Filament\Resources;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Filament\Resources\QuranProgressResource\Pages;
use App\Modules\Universal\Models\QuranProgress;
use App\Modules\Universal\Services\IslamicService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class QuranProgressResource extends Resource
{
    protected static ?string $model = QuranProgress::class;

    protected static ?string $navigationLabel = 'Quran Progress';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string | UnitEnum | null $navigationGroup = 'Islamic';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        if (auth()->user()?->is_super_admin) {
            return true;
        }
        $schoolId = app(TenantContext::class)->getSchoolId() ?? auth()->user()?->school_id;
        $type = $schoolId ? (School::query()->find($schoolId)?->school_type ?? 'secondary') : 'secondary';

        return in_array($type, ['islamic', 'mixed'], true);
    }

    public static function form(Schema $schema): Schema
    {
        $surahOptions = collect(IslamicService::getSurahList())
            ->mapWithKeys(fn (string $name, int $no): array => [$no => "{$no}. {$name}"])
            ->all();

        return $schema
            ->components([
                Section::make('Quran Memorization Record')
                    ->schema([
                        Select::make('student_id')
                            ->label('Student')
                            ->options(fn (): array => Student::query()->orderBy('first_name')->get()->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->full_name} ({$s->admission_no})"])->all())
                            ->searchable()
                            ->required(),
                        Select::make('surah_no')
                            ->label('Surah (1–114)')
                            ->options($surahOptions)
                            ->searchable()
                            ->required(),
                        TextInput::make('ayah_from')->numeric()->minValue(1)->default(1)->required(),
                        TextInput::make('ayah_to')->numeric()->minValue(1)->default(7)->required(),
                        Select::make('status')->options(['memorizing' => 'Memorizing', 'memorized' => 'Memorized', 'revision' => 'Revision'])->default('memorizing')->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')->label('Student')->searchable(['first_name', 'last_name'])->weight('bold'),
                TextColumn::make('surah_no')->label('#')->sortable(),
                TextColumn::make('surah_name')->label('Surah')->searchable(),
                TextColumn::make('ayah_from')->label('Ayahs')->formatStateUsing(fn (QuranProgress $r): string => "{$r->ayah_from} - {$r->ayah_to}"),
                TextColumn::make('status')->badge()->color(fn (string $state): string => $state === 'memorized' ? 'success' : 'info'),
                TextColumn::make('memorized_at')->date()->placeholder('—'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuranProgress::route('/'),
            'create' => Pages\CreateQuranProgress::route('/create'),
        ];
    }
}
