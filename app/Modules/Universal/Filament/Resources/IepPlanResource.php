<?php

namespace App\Modules\Universal\Filament\Resources;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Filament\Resources\IepPlanResource\Pages;
use App\Modules\Universal\Filament\Resources\IepPlanResource\RelationManagers\GoalsRelationManager;
use App\Modules\Universal\Models\IepPlan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class IepPlanResource extends Resource
{
    protected static ?string $model = IepPlan::class;

    protected static ?string $navigationLabel = 'IEP Plans';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string | UnitEnum | null $navigationGroup = 'Special Needs';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        if (auth()->user()?->is_super_admin) {
            return true;
        }
        $schoolId = app(TenantContext::class)->getSchoolId() ?? auth()->user()?->school_id;
        $type = $schoolId ? (School::query()->find($schoolId)?->school_type ?? 'secondary') : 'secondary';

        return in_array($type, ['special_needs', 'mixed'], true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Individualized Education Program (IEP)')
                    ->schema([
                        Select::make('student_id')
                            ->label('Learner')
                            ->options(fn (): array => Student::query()->orderBy('first_name')->get()->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->full_name} ({$s->admission_no})"])->all())
                            ->searchable()
                            ->required(),
                        Select::make('disability_type')
                            ->options([
                                'Autism' => 'Autism',
                                'Dyslexia' => 'Dyslexia',
                                'Down Syndrome' => 'Down Syndrome',
                                'Hearing' => 'Hearing Impairment',
                                'Visual' => 'Visual Impairment',
                                'Physical' => 'Physical Disability',
                            ])
                            ->required(),
                        TextInput::make('therapist_name')->maxLength(255),
                        Select::make('status')->options(['active' => 'Active', 'completed' => 'Completed'])->default('active')->required(),
                        DatePicker::make('start_date')->default(now())->required(),
                        DatePicker::make('end_date')->default(now()->addMonths(6))->required(),
                        TagsInput::make('accommodations')->placeholder('Extra Time, Large Print, Audio Support')->columnSpanFull(),
                        Textarea::make('support_needs')->required()->columnSpanFull()->rows(3),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')->label('Learner')->searchable(['first_name', 'last_name'])->weight('bold'),
                TextColumn::make('disability_type')->badge()->color('info'),
                TextColumn::make('therapist_name')->placeholder('—'),
                TextColumn::make('goals_count')->counts('goals')->label('Goals'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [
            GoalsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIepPlans::route('/'),
            'create' => Pages\CreateIepPlan::route('/create'),
            'edit' => Pages\EditIepPlan::route('/{record}/edit'),
        ];
    }
}
