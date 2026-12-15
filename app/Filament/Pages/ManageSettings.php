<?php

namespace App\Filament\Pages;

use App\Models\MediaAsset;
use App\Rules\SafeLogo;
use App\Settings\SiteSettings;
use App\Support\ContactTopic;
use App\Support\SocialNetwork;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/**
 * Company contact details, social links and contact-form routing; the CV
 * tools in the Talent Network form (Phase 11 addition).
 *
 * super_admin only. Kept out of Shield's permission UI (config/filament-shield.php)
 * so it cannot be granted to another role by accident.
 * Changes are written to the activity log by App\Listeners\LogSettingsChanges.
 */
class ManageSettings extends SettingsPage
{
    protected static string $settings = SiteSettings::class;

    protected static ?string $slug = 'settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 100;

    public static function canAccess(): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.system');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.settings.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.settings.sections.contact'))
                ->description(__('admin.settings.sections.contact_help'))
                ->columns(2)
                ->schema([
                    TextInput::make('contact_email')
                        ->label(__('admin.settings.fields.contact_email'))
                        ->email()
                        ->required()
                        ->maxLength(255),
                    TextInput::make('phone')
                        ->label(__('admin.settings.fields.phone'))
                        ->tel()
                        ->placeholder('+49 30 1234567')
                        ->regex('/^\+?[0-9 ()\/.-]{6,25}$/')
                        ->maxLength(25),
                    TextInput::make('whatsapp_number')
                        ->label(__('admin.settings.fields.whatsapp_number'))
                        ->helperText(__('admin.settings.fields.whatsapp_help'))
                        ->tel()
                        ->placeholder('+4915112345678')
                        ->regex('/^\+[1-9][0-9]{6,14}$/')
                        ->maxLength(16),
                    Textarea::make('address')
                        ->label(__('admin.settings.fields.address'))
                        ->rows(3)
                        ->maxLength(500),
                ]),

            Section::make(__('admin.settings.sections.social'))
                ->schema([
                    Repeater::make('social_links')
                        ->hiddenLabel()
                        ->addActionLabel(__('admin.settings.fields.add_social_link'))
                        ->columns(3)
                        ->defaultItems(0)
                        ->maxItems(count(SocialNetwork::cases()))
                        ->reorderable()
                        ->schema([
                            Select::make('network')
                                ->label(__('admin.settings.fields.network'))
                                ->options(SocialNetwork::options())
                                ->required()
                                ->distinct(),
                            TextInput::make('url')
                                ->label(__('admin.settings.fields.url'))
                                ->url()
                                ->required()
                                ->maxLength(255)
                                ->columnSpan(2),
                        ]),
                ]),

            Section::make(__('admin.settings.sections.routing'))
                ->description(__('admin.settings.sections.routing_help'))
                ->columns(2)
                ->schema(array_map(
                    fn (ContactTopic $topic) => TextInput::make("routing_emails.{$topic->value}")
                        ->label($topic->label())
                        ->email()
                        ->maxLength(255)
                        ->placeholder(fn ($get) => $get('contact_email'))
                        // Phase 6: new-submission alerts go to the Talent Network address too.
                        ->helperText($topic === ContactTopic::TalentNetwork ? __('admin.settings.fields.talent_network_alerts') : null),
                    ContactTopic::cases(),
                )),

            // Phase 11 addition: the company logo, shown all over the site.
            Section::make(__('admin.settings.sections.branding'))
                ->description(__('admin.settings.sections.branding_help'))
                ->columns(2)
                ->schema([
                    self::logoUpload('logo_path')
                        ->label(__('admin.settings.fields.logo'))
                        ->helperText(__('admin.settings.fields.logo_help')),
                    self::logoUpload('logo_dark_path')
                        ->label(__('admin.settings.fields.logo_dark'))
                        ->helperText(__('admin.settings.fields.logo_dark_help')),
                ]),

            // Phase 11 addition: the photo beside the talent and admin sign-in forms.
            Section::make(__('admin.settings.sections.auth_images'))
                ->description(__('admin.settings.sections.auth_images_help'))
                ->columns(2)
                ->schema([
                    self::mediaSelect('auth_image_talent')->label(__('admin.settings.fields.auth_image_talent')),
                    self::mediaSelect('auth_image_admin')->label(__('admin.settings.fields.auth_image_admin')),
                ]),

            // Phase 11 addition: switch the CV tools in the Talent Network form off or on.
            Section::make(__('admin.settings.sections.cv_tools'))
                ->description(__('admin.settings.sections.cv_tools_help'))
                ->columns(2)
                ->schema([
                    Toggle::make('cv_ai_enabled')
                        ->label(__('admin.settings.fields.cv_ai_enabled'))
                        ->helperText(fn (): string => __('admin.settings.fields.cv_ai_help')
                            .(config('talent.autofill.enabled') && filled(config('services.ollama.url')) ? '' : ' '.__('admin.settings.fields.cv_tool_not_set_up'))),
                    Toggle::make('cv_scanner_enabled')
                        ->label(__('admin.settings.fields.cv_scanner_enabled'))
                        ->helperText(fn (): string => __('admin.settings.fields.cv_scanner_help')
                            .(config('talent.scanner.enabled') && filled(config('services.cv_scanner.url')) ? '' : ' '.__('admin.settings.fields.cv_tool_not_set_up'))),
                ]),
        ]);
    }

    /** A picture from the media library (Phase 11 addition). Empty shows none. */
    private static function mediaSelect(string $name): Select
    {
        return Select::make($name)
            ->options(fn () => MediaAsset::query()->latest()->pluck('title', 'id'))
            ->searchable()
            ->placeholder(__('admin.settings.fields.no_image'));
    }

    /**
     * A logo upload (Phase 11 addition): PNG, WebP or a safe SVG up to 1 MB,
     * kept on the "public" disk under branding/ (images, never CVs).
     */
    private static function logoUpload(string $name): FileUpload
    {
        return FileUpload::make($name)
            ->disk('public')
            ->directory(SiteSettings::LOGO_DIRECTORY)
            ->visibility('public')
            ->acceptedFileTypes(['image/png', 'image/webp', 'image/svg+xml'])
            ->maxSize(1024)
            ->rule(new SafeLogo)
            ->imagePreviewHeight('80')
            ->downloadable(false);
    }

    /** @var list<string> Logo files replaced or removed by the save in progress. */
    private array $replacedLogos = [];

    /**
     * Notes the logo files a save replaces or removes (Phase 11 addition).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $settings = app(SiteSettings::class);
        $this->replacedLogos = [];

        foreach (['logo_path', 'logo_dark_path'] as $key) {
            $old = $settings->{$key};

            if (filled($old) && $old !== ($data[$key] ?? null) && str_starts_with($old, SiteSettings::LOGO_DIRECTORY.'/')) {
                $this->replacedLogos[] = $old;
            }
        }

        return $data;
    }

    /** Deletes those files once the new settings are saved. */
    protected function afterSave(): void
    {
        if ($this->replacedLogos !== []) {
            Storage::disk('public')->delete($this->replacedLogos);
            $this->replacedLogos = [];
        }
    }
}
