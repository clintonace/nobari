<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\JobRoles\JobRoleResource;
use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use Filament\Widgets\Widget;

/**
 * Dashboard: tinted shortcut cards, filtered by what the user may do.
 */
class QuickActions extends Widget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.admin.widgets.quick-actions';

    /**
     * @return list<array{label: string, description: string, url: string, icon: string, tint: string}>
     */
    public function getActions(): array
    {
        $home = Page::query()->where('key', 'home')->first();

        return array_values(array_filter([
            $home && PageResource::canEdit($home) ? [
                'label' => __('admin.dashboard.actions.edit_home'),
                'description' => __('admin.dashboard.actions.edit_home_help'),
                'url' => PageResource::getUrl('edit', ['record' => $home]),
                'icon' => 'heroicon-o-home',
                'tint' => 'rgb(61 220 151 / 0.35)',
            ] : null,
            JobRoleResource::canCreate() ? [
                'label' => __('admin.dashboard.actions.add_role'),
                'description' => __('admin.dashboard.actions.add_role_help'),
                'url' => JobRoleResource::getUrl('create'),
                'icon' => 'heroicon-o-briefcase',
                'tint' => 'rgb(244 114 182 / 0.3)',
            ] : null,
            FaqResource::canCreate() ? [
                'label' => __('admin.dashboard.actions.add_faq'),
                'description' => __('admin.dashboard.actions.add_faq_help'),
                'url' => FaqResource::getUrl('create'),
                'icon' => 'heroicon-o-question-mark-circle',
                'tint' => 'rgb(56 189 248 / 0.35)',
            ] : null,
            MediaAssetResource::canCreate() ? [
                'label' => __('admin.dashboard.actions.upload'),
                'description' => __('admin.dashboard.actions.upload_help'),
                'url' => MediaAssetResource::getUrl('create'),
                'icon' => 'heroicon-o-photo',
                'tint' => 'rgb(245 158 11 / 0.32)',
            ] : null,
            ManageSettings::canAccess() ? [
                'label' => __('admin.dashboard.actions.settings'),
                'description' => __('admin.dashboard.actions.settings_help'),
                'url' => ManageSettings::getUrl(),
                'icon' => 'heroicon-o-cog-6-tooth',
                'tint' => 'rgb(167 139 250 / 0.32)',
            ] : null,
        ]));
    }

    public static function canView(): bool
    {
        return true;
    }
}
