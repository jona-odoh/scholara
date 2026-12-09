<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <x-filament::section
            heading="Assessment Filters"
            description="Select the term, class, subject, and assessment type to load student scores."
        >
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div>
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.4rem;">
                        Term
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="termId" wire:change="loadScores">
                            @foreach($terms as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.4rem;">
                        Class
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="classId" wire:change="loadScores">
                            @foreach($classes as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.4rem;">
                        Subject
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="subjectId" wire:change="loadScores">
                            @foreach($subjects as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.4rem;">
                        Assessment Type
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="assessmentType" wire:change="loadScores">
                            <option value="ca1">CA 1 (Max 20)</option>
                            <option value="ca2">CA 2 (Max 20)</option>
                            <option value="exam">Exam (Max 60)</option>
                            <option value="practical">Practical (Max 20)</option>
                            <option value="midterm">Midterm (Max 20)</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid rgba(148, 163, 184, 0.2);">
                <x-filament::badge color="info">
                    Assigned Teacher: {{ $assignedTeacherName ?? 'Unassigned' }}
                </x-filament::badge>
                <x-filament::badge color="warning">
                    Max Score: {{ $maxScore }}
                </x-filament::badge>
                <x-filament::badge color="gray">
                    Students: {{ $students->count() }}
                </x-filament::badge>
            </div>
        </x-filament::section>

        <form wire:submit="saveScores">
            <x-filament::section heading="Student Scores">
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.25); text-align: left;">
                                <th style="padding: 0.75rem 1rem; font-weight: 600; opacity: 0.85;">Admission No</th>
                                <th style="padding: 0.75rem 1rem; font-weight: 600; opacity: 0.85;">Student Name</th>
                                <th style="padding: 0.75rem 1rem; font-weight: 600; opacity: 0.85; width: 220px;">Score (0 &ndash; {{ $maxScore }})</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($students as $student)
                                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.15);">
                                    <td style="padding: 0.75rem 1rem; font-family: ui-monospace, SFMono-Regular, monospace;">
                                        <x-filament::badge color="gray">
                                            {{ $student->admission_no }}
                                        </x-filament::badge>
                                    </td>
                                    <td style="padding: 0.75rem 1rem; font-weight: 500;">
                                        {{ $student->full_name }}
                                    </td>
                                    <td style="padding: 0.75rem 1rem;">
                                        <x-filament::input.wrapper>
                                            <x-filament::input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                max="{{ $maxScore }}"
                                                wire:model="scores.{{ $student->id }}"
                                                placeholder="Absent if blank"
                                            />
                                        </x-filament::input.wrapper>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" style="padding: 2rem 1rem; text-align: center; opacity: 0.65;">
                                        No active students found for the selected class.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div style="display: flex; justify-content: flex-end; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid rgba(148, 163, 184, 0.2);">
                    <x-filament::button type="submit" icon="heroicon-o-check-circle">
                        Save Bulk Scores
                    </x-filament::button>
                </div>
            </x-filament::section>
        </form>
    </div>
</x-filament-panels::page>
