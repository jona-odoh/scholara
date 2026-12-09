<?php

namespace App\Modules\SaaS\Filament\Pages;

use App\Modules\SaaS\Models\SaaSSubscription;
use App\Modules\SaaS\Services\SaaSService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SaaSAnalyticsPage extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string | UnitEnum | null $navigationGroup = 'SaaS Platform';

    protected static ?string $navigationLabel = 'SaaS Analytics';

    protected static ?string $title = 'Scholara SaaS Platform Analytics';

    protected static ?string $slug = 'saas-analytics';

    protected static ?int $navigationSort = 4;

    protected string $view = 'saas::filament.saas-analytics';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_super_admin;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'analytics' => app(SaaSService::class)->getPlatformAnalytics(),
            'recentSubscriptions' => SaaSSubscription::query()->withoutSchoolScope()->with(['school', 'plan'])->latest('id')->limit(10)->get(),
        ];
    }
}
