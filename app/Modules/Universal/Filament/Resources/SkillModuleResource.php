<?php

namespace App\Modules\Universal\Filament\Resources;

use App\Modules\Core\Models\School;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Filament\Resources\SkillModuleResource\Pages;
use App\Modules\Universal\Models\SkillModule;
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
use Filament\Tables\Table;
use UnitEnum;

class SkillModuleResource extends Resource
{
    protected static ?string $model = SkillModule::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string | UnitEnum | null $navigationGroup = 'Vocational';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        if (auth()->user()?->is_super_admin) {
            return true;
        }
        $schoolId = app(TenantContext::class)->getSchoolId() ?? auth()->user()?->school_id;
        $type = $schoolId ? (School::query()->find($schoolId)?->school_type ?? 'secondary') : 'secondary';

        return in_array($type, ['vocational', 'mixed'], true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Skill Module')
                    ->schema([
                        TextInput::make('title')->required()->placeholder('e.g. Arc Welding Fundamentals'),
                        TextInput::make('trade')->required()->placeholder('e.g. Welding'),
                        TextInput::make('duration_weeks')->numeric()->minValue(1)->default(12)->required(),
                        Select::make('level')->options(['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced'])->default('beginner')->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->weight('bold'),
                TextColumn::make('trade')->badge()->searchable(),
                TextColumn::make('duration_weeks')->label('Weeks')->numeric(),
                TextColumn::make('level')->badge(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSkillModules::route('/'),
            'create' => Pages\CreateSkillModule::route('/create'),
            'edit' => Pages\EditSkillModule::route('/{record}/edit'),
        ];
    }
}
