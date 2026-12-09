<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Ask Scholara AI (Grounded School Data)</x-slot>
        <x-slot name="description">
            Try asking: "How many students do we have?", "How much fees are owed?", "What is attendance today?", or "Who is the top student?"
        </x-slot>

        <form wire:submit="ask" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
            <div style="flex: 1; min-width: 260px;">
                <x-filament::input.wrapper>
                    <x-filament::input
                        type="text"
                        wire:model="question"
                        placeholder="Ask about student count, fees owed, attendance today, or top student..."
                    />
                </x-filament::input.wrapper>
            </div>
            <x-filament::button type="submit" color="primary">
                Ask AI
            </x-filament::button>
        </form>

        @if($latestLog)
            <div style="margin-top: 1.25rem; padding: 1rem; border-radius: 0.75rem; border: 1px solid #4f46e5; background: rgba(79,70,229,0.08);">
                <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; opacity: 0.8;">
                    AI Suggestion / Verified Answer
                </div>
                <p style="margin: 0.4rem 0; font-size: 0.95rem; font-weight: 600;">{{ $latestLog->answer }}</p>
                <div style="font-size: 0.78rem; opacity: 0.75;">
                    Sources used: {{ ! empty($latestLog->context['sources']) ? implode(', ', $latestLog->context['sources']) : 'None (fallback guidance)' }}
                    @if($latestLog->tokens_used)
                        &bull; Tokens: {{ $latestLog->tokens_used }}
                    @endif
                </div>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Recent Chat History (Last 10)</x-slot>

        @forelse($history as $log)
            <div style="padding: 0.75rem 0; border-bottom: 1px solid rgba(148,163,184,0.25);">
                <div style="font-weight: 600; font-size: 0.9rem;">Q: {{ $log->question }}</div>
                <div style="margin-top: 0.25rem; font-size: 0.875rem; opacity: 0.9;">A: {{ $log->answer }}</div>
                <div style="margin-top: 0.25rem; font-size: 0.75rem; opacity: 0.65;">
                    {{ $log->created_at?->format('M d, Y H:i') }}
                    @if(! empty($log->context['sources']))
                        &bull; Sources: {{ implode(', ', $log->context['sources']) }}
                    @endif
                </div>
            </div>
        @empty
            <div style="opacity: 0.65; font-size: 0.875rem;">No AI chat history yet. Ask your first question above.</div>
        @endforelse
    </x-filament::section>
</x-filament-panels::page>
