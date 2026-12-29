<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Pages;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Models\SynoPkgTeamSettings;

/**
 * Settings page for SynoPkgHub.
 *
 * Allows the team owner to configure per-tenant options such as
 * whether pre-release imports are permitted.
 */
class SynoPkgHubSettings extends Page
{
    /**
     * The navigation icon for this page.
     */
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    /**
     * The navigation label for this page.
     */
    protected static ?string $navigationLabel = 'Settings';

    /**
     * The navigation sort order.
     */
    protected static ?int $navigationSort = 6;

    /**
     * The page title.
     */
    protected static ?string $title = 'SynoPkgHub Settings';

    /**
     * The cluster this page belongs to.
     */
    protected static ?string $cluster = SynoPkgHub::class;

    /**
     * The Blade view for this page.
     */
    protected string $view = 'filament-panels::pages.page';

    /**
     * Whether pre-release imports are permitted for this team.
     */
    public bool $allow_prerelease = false;

    /**
     * Determines whether this page is accessible.
     *
     * Only the team owner can manage settings.
     */
    public static function canAccess(): bool
    {
        $tenant = Filament::getTenant();

        return $tenant && $tenant->user_id === Auth::id();
    }

    /**
     * Always show in navigation; canAccess() controls who can use the page.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return true;
    }

    /**
     * Populate the form with the current settings when the page mounts.
     */
    public function mount(): void
    {
        $tenant = Filament::getTenant();
        $settings = SynoPkgTeamSettings::where('team_id', $tenant->id)->first();

        $this->allow_prerelease = (bool) $settings?->allow_prerelease;
    }

    /**
     * Define the form schema for the settings page.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Toggle::make('allow_prerelease')
                    ->label('Allow pre-release imports')
                    ->helperText('When enabled, pre-release GitHub tags will also be imported automatically via the webhook.')
                    ->live(),
            ]);
    }

    /**
     * Render the form: the page view only prints the content schema.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedSchema::make('form')]);
    }

    /**
     * Persist the settings and show a success notification.
     */
    public function save(): void
    {
        $tenant = Filament::getTenant();

        SynoPkgTeamSettings::updateOrCreate(
            ['team_id' => $tenant->id],
            ['allow_prerelease' => $this->allow_prerelease]
        );

        Notification::make()
            ->title('Settings saved')
            ->success()
            ->send();
    }

    /**
     * Define the header actions for the settings page.
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Save settings')
                ->action('save'),
        ];
    }
}
