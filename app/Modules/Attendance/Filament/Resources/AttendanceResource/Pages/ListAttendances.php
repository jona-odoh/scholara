<?php

namespace App\Modules\Attendance\Filament\Resources\AttendanceResource\Pages;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Filament\Resources\AttendanceResource;
use App\Modules\Attendance\Services\AttendanceService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

class ListAttendances extends ListRecords
{
    protected static string $resource = AttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('markBulkAttendance')
                ->label('Mark Bulk Attendance')
                ->icon(Heroicon::OutlinedUsers)
                ->color('primary')
                ->form([
                    Select::make('class_id')
                        ->label('Class')
                        ->options(fn (): array => SchoolClass::query()
                            ->get()
                            ->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])
                            ->all())
                        ->live()
                        ->afterStateUpdated(function (?int $state, Set $set): void {
                            if (! $state) {
                                $set('entries', []);

                                return;
                            }

                            $entries = Student::query()
                                ->where('class_id', $state)
                                ->where('status', 'active')
                                ->orderBy('last_name')
                                ->get()
                                ->map(fn (Student $s): array => [
                                    'student_id' => $s->id,
                                    'student_name' => "{$s->full_name} ({$s->admission_no})",
                                    'status' => 'present',
                                ])
                                ->all();

                            $set('entries', $entries);
                        })
                        ->required(),
                    DatePicker::make('date')
                        ->default(now())
                        ->maxDate(now())
                        ->required(),
                    Repeater::make('entries')
                        ->label('Students')
                        ->schema([
                            TextInput::make('student_name')
                                ->label('Student')
                                ->disabled()
                                ->dehydrated(false),
                            TextInput::make('student_id')
                                ->hidden()
                                ->required(),
                            Select::make('status')
                                ->options([
                                    'present' => 'Present',
                                    'absent' => 'Absent',
                                    'late' => 'Late',
                                    'excused' => 'Excused',
                                ])
                                ->default('present')
                                ->required(),
                        ])
                        ->columns(2)
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false),
                ])
                ->action(function (array $data): void {
                    $statuses = [];
                    foreach ($data['entries'] ?? [] as $entry) {
                        $statuses[(int) $entry['student_id']] = (string) $entry['status'];
                    }

                    $count = app(AttendanceService::class)->markBulk(
                        classId: (int) $data['class_id'],
                        date: (string) $data['date'],
                        studentStatuses: $statuses,
                    );

                    Notification::make()
                        ->title("Marked attendance for {$count} student(s).")
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
