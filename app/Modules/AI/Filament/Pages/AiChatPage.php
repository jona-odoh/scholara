<?php

namespace App\Modules\AI\Filament\Pages;

use App\Modules\AI\Models\AiChatLog;
use App\Modules\AI\Services\AIService;
use App\Modules\Core\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class AiChatPage extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string | UnitEnum | null $navigationGroup = 'AI & Analytics';

    protected static ?string $navigationLabel = 'Scholara AI Chat';

    protected static ?string $title = 'Scholara AI Assistant';

    protected static ?string $slug = 'ai-chat';

    protected static ?int $navigationSort = 2;

    protected string $view = 'ai::filament.ai-chat';

    public string $question = '';

    public ?AiChatLog $latestLog = null;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user === null || ! $user->is_active) {
            return false;
        }

        return $user->is_super_admin
            || $user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'principal', 'hod', 'bursar', 'teacher']);
    }

    public function ask(AIService $aiService): void
    {
        $trimmed = trim($this->question);
        if ($trimmed === '') {
            Notification::make()
                ->title('Please enter a question.')
                ->warning()
                ->send();

            return;
        }

        $this->latestLog = $aiService->askScholaraAI($trimmed, (int) Auth::id());
        $this->question = '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $history = AiChatLog::query()
            ->where('user_id', Auth::id())
            ->latest('created_at')
            ->limit(10)
            ->get();

        return [
            'history' => $history,
        ];
    }
}
