<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 p-4 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800">
            <div>
                <label class="block text-sm font-medium mb-1">Term</label>
                <select wire:model.live="termId" wire:change="loadScores" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                    @foreach($terms as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Class</label>
                <select wire:model.live="classId" wire:change="loadScores" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                    @foreach($classes as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Subject</label>
                <select wire:model.live="subjectId" wire:change="loadScores" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                    @foreach($subjects as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Assessment Type</label>
                <select wire:model.live="assessmentType" wire:change="loadScores" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                    <option value="ca1">CA 1 (Max 20)</option>
                    <option value="ca2">CA 2 (Max 20)</option>
                    <option value="exam">Exam (Max 60)</option>
                    <option value="practical">Practical (Max 20)</option>
                    <option value="midterm">Midterm (Max 20)</option>
                </select>
            </div>
        </div>

        <div class="text-sm text-gray-600 dark:text-gray-400">
            <strong>Assigned Subject Teacher:</strong> {{ $assignedTeacherName ?? 'Unassigned' }} &mdash;
            <strong>Max Score:</strong> {{ $maxScore }}
        </div>

        <form wire:submit="saveScores" class="space-y-4">
            <div class="overflow-x-auto bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3">Admission No</th>
                            <th class="px-4 py-3">Student Name</th>
                            <th class="px-4 py-3">Score (0 - {{ $maxScore }})</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse($students as $student)
                            <tr>
                                <td class="px-4 py-2 font-mono">{{ $student->admission_no }}</td>
                                <td class="px-4 py-2">{{ $student->full_name }}</td>
                                <td class="px-4 py-2">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="{{ $maxScore }}"
                                        wire:model="scores.{{ $student->id }}"
                                        placeholder="Absent if blank"
                                        class="w-32 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800"
                                    >
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-center text-gray-500">No active students found for the selected class.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-filament::button type="submit">
                Save Bulk Scores
            </x-filament::button>
        </form>
    </div>
</x-filament-panels::page>
