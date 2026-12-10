<x-filament-panels::page>
    <x-filament::section>
        <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: end; margin-bottom: 1.25rem;">
            <div style="min-width: 260px;">
                <label style="display: block; font-size: 0.78rem; font-weight: 600;">Report Type (20 Available)</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="reportKey">
                        @foreach($catalog as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 600;">From</label>
                <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="fromDate" /></x-filament::input.wrapper>
            </div>
            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 600;">To</label>
                <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="toDate" /></x-filament::input.wrapper>
            </div>
            <x-filament::button wire:click="exportCsv" color="primary">Export CSV</x-filament::button>
        </div>

        <h3 style="margin: 0 0 0.75rem;">{{ $report['title'] }}</h3>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                <thead>
                    <tr>
                        @foreach($report['columns'] as $col)
                            <th style="padding: 0.55rem; border: 1px solid #334155; text-align: left;">{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['rows'] as $row)
                        <tr>
                            @foreach($row as $val)
                                <td style="padding: 0.55rem; border: 1px solid #334155;">{{ $val }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ max(1, count($report['columns'])) }}" style="padding: 1rem; text-align: center;">No records for selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
