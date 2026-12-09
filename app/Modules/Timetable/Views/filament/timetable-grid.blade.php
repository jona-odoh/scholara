<x-filament-panels::page>
    <x-filament::section>
        <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: end; margin-bottom: 1.25rem;">
            <div style="min-width: 220px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">Filter by Class</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="classId">
                        <option value="">— Select Class —</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->display_name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

            <div style="min-width: 220px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">Or Filter by Teacher</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="teacherId">
                        <option value="">— Select Teacher —</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th style="padding: 0.65rem; border: 1px solid #334155; text-align: left; min-width: 110px;">Time</th>
                        @foreach($days as $dayKey => $dayLabel)
                            <th style="padding: 0.65rem; border: 1px solid #334155; text-align: left; min-width: 150px;">{{ $dayLabel }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($timeSlots as $timeRange)
                        <tr>
                            <td style="padding: 0.65rem; border: 1px solid #334155; font-weight: 600; white-space: nowrap;">{{ $timeRange }}</td>
                            @foreach($days as $dayKey => $dayLabel)
                                @php
                                    $slot = collect($grouped[$dayKey] ?? [])->first(
                                        fn ($s) => (substr((string) $s->start_time, 0, 5).' - '.substr((string) $s->end_time, 0, 5)) === $timeRange
                                    );
                                @endphp
                                <td style="padding: 0.65rem; border: 1px solid #334155; vertical-align: top;">
                                    @if($slot)
                                        <div style="font-weight: 700;">{{ $slot->subject?->name }}</div>
                                        <div style="font-size: 0.78rem; opacity: 0.8;">
                                            {{ $teacherId ? $slot->schoolClass?->display_name : $slot->teacher?->name }}
                                        </div>
                                        @if($slot->room)
                                            <div style="font-size: 0.72rem; opacity: 0.65;">Room: {{ $slot->room }}</div>
                                        @endif
                                    @else
                                        <span style="opacity: 0.35;">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
