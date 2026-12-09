<?php

namespace App\Modules\Universal\Filament\Resources;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Filament\Resources\UniversityEnrollmentResource\Pages;
use App\Modules\Universal\Models\UniversityEnrollment;
use App\Modules\Universal\Services\UniversityService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class UniversityEnrollmentResource extends Resource
{
    protected static ?string $model = UniversityEnrollment::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string | UnitEnum | null $navigationGroup = 'University';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return UniversityCourseResource::shouldRegisterNavigation();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Course Enrollment & Score')
                    ->schema([
                        Select::make('student_id')
                            ->label('Student')
                            ->options(fn (): array => Student::query()->orderBy('first_name')->get()->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->full_name} ({$s->admission_no})"])->all())
                            ->searchable()
                            ->required(),
                        Select::make('university_course_id')->label('Course')->relationship('course', 'title')->searchable()->preload()->required(),
                        Select::make('semester')->options(['first' => 'First Semester', 'second' => 'Second Semester'])->required(),
                        Select::make('academic_year_id')->relationship('academicYear', 'name')->searchable()->preload()->required(),
                        TextInput::make('coursework_score')->numeric()->minValue(0)->maxValue(40)->label('Coursework (Max 40)'),
                        TextInput::make('exam_score')->numeric()->minValue(0)->maxValue(60)->label('Exam (Max 60)'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')->label('Student')->searchable(['first_name', 'last_name'])->weight('bold'),
                TextColumn::make('course.code')->label('Course')->badge(),
                TextColumn::make('semester')->badge(),
                TextColumn::make('total_score')->label('Score')->placeholder('—'),
                TextColumn::make('grade')->badge()->placeholder('—'),
                TextColumn::make('grade_point')->label('GP')->placeholder('—'),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([
                Action::make('downloadTranscript')
                    ->label('Transcript PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('primary')
                    ->action(function (UniversityEnrollment $record, UniversityService $service) {
                        $path = $service->generateTranscript((int) $record->student_id);

                        return response()->download($path);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUniversityEnrollments::route('/'),
            'create' => Pages\CreateUniversityEnrollment::route('/create'),
        ];
    }
}
