<?php

namespace App\Modules\Parity\Filament\Pages;

use App\Modules\Parity\Services\TwoFactorService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class TwoFactorSettingsPage extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string | UnitEnum | null $navigationGroup = 'My Account';

    protected static ?string $navigationLabel = '2FA Security';

    protected static ?string $title = 'Two-Factor Authentication';

    protected static ?string $slug = 'my-account/2fa';

    protected static ?int $navigationSort = 1;

    protected string $view = 'parity::filament.two-factor-settings';

    public bool $enabled = false;

    public function mount(): void
    {
        $this->enabled = (bool) Auth::user()?->two_factor_enabled;
    }

    public function save(TwoFactorService $service): void
    {
        $service->toggle(Auth::user(), $this->enabled);

        Notification::make()
            ->title($this->enabled ? '2FA enabled for your account.' : '2FA disabled for your account.')
            ->success()
            ->send();
    }
}
