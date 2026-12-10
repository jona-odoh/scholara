<x-filament-panels::page>
    <x-filament::section>
        <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: end; margin-bottom: 1rem;">
            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 600;">Class</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="classId">
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->display_name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 600;">Section</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="sectionId">
                        <option value="">All Sections</option>
                        @foreach($sections as $sec)
                            <option value="{{ $sec->id }}">Section {{ $sec->name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 600;">Term</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="termId">
                        @foreach($terms as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <x-filament::button wire:click="exportPdf" color="primary">Export A3 PDF</x-filament::button>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th style="padding: 0.5rem; border: 1px solid #334155;">Pos</th>
                        <th style="padding: 0.5rem; border: 1px solid #334155;">Student</th>
                        @foreach($subjects as $sub)
                            <th style="padding: 0.5rem; border: 1px solid #334155;">{{ $sub['name'] }}</th>
                        @endforeach
                        <th style="padding: 0.5rem; border: 1px solid #334155;">Total</th>
                        <th style="padding: 0.5rem; border: 1px solid #334155;">Avg %</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td style="padding: 0.5rem; border: 1px solid #334155;">{{ $row['position'] }}</td>
                            <td style="padding: 0.5rem; border: 1px solid #334155; font-weight: 600;">{{ $row['student_name'] }}</td>
                            @foreach($subjects as $sub)
                                <td style="padding: 0.5rem; border: 1px solid #334155;">{{ $row['scores'][$sub['id']] ?? '—' }}</td>
                            @endforeach
                            <td style="padding: 0.5rem; border: 1px solid #334155; font-weight: 700;">{{ $row['total'] }}</td>
                            <td style="padding: 0.5rem; border: 1px solid #334155; font-weight: 700;">{{ $row['average'] }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($subjects) + 4 }}" style="padding: 1rem; text-align: center;">No results for this selection.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
