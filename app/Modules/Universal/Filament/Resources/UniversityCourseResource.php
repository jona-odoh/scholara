<?php

namespace App\Modules\Universal\Filament\Resources;

use App\Modules\Core\Models\School;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Filament\Resources\UniversityCourseResource\Pages;
use App\Modules\Universal\Models\UniversityCourse;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class UniversityCourseResource extends Resource
{
    protected static ?string $model = UniversityCourse::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string | UnitEnum | null $navigationGroup = 'University';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        if (auth()->user()?->is_super_admin) {
            return true;
        }
        $schoolId = app(TenantContext::class)->getSchoolId() ?? auth()->user()?->school_id;
        $type = $schoolId ? (School::query()->find($schoolId)?->school_type ?? 'secondary') : 'secondary';

        return in_array($type, ['university', 'mixed'], true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('University Course')
                    ->schema([
                        TextInput::make('code')->required()->maxLength(32)->placeholder('CSC101'),
                        TextInput::make('title')->required()->maxLength(255),
                        TextInput::make('credit_units')->numeric()->minValue(1)->maxValue(12)->default(3)->required(),
                        Select::make('semester')->options(['first' => 'First Semester', 'second' => 'Second Semester'])->required(),
                        Select::make('level')->options([100 => '100 Level', 200 => '200 Level', 300 => '300 Level', 400 => '400 Level', 500 => '500 Level'])->default(100)->required(),
                        TextInput::make('department')->required()->maxLength(255),
                        Select::make('lecturer_id')->label('Lecturer')->relationship('lecturer', 'name')->searchable()->preload(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->badge()->searchable()->sortable(),
                TextColumn::make('title')->searchable()->sortable()->weight('bold'),
                TextColumn::make('credit_units')->label('Units')->numeric()->sortable(),
                TextColumn::make('semester')->badge(),
                TextColumn::make('level')->sortable(),
                TextColumn::make('department')->searchable(),
                TextColumn::make('lecturer.name')->label('Lecturer')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('semester')->options(['first' => 'First', 'second' => 'Second']),
                SelectFilter::make('level')->options([100 => '100', 200 => '200', 300 => '300', 400 => '400']),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUniversityCourses::route('/'),
            'create' => Pages\CreateUniversityCourse::route('/create'),
            'edit' => Pages\EditUniversityCourse::route('/{record}/edit'),
        ];
    }
}
