<?php

namespace Perspikapps\FilamentFlyio\Pages;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Perspikapps\FilamentFlyio\Concerns\FlyAccountActions;
use Perspikapps\FilamentFlyio\Resources\Common\FlyAccountResource;
use Perspikapps\LaravelFlyio\Actions\SaveFlyAccount;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * Tenant page: the tenant owner connects the team's own Fly.io organisation
 * (organisation + token) and can update, test or remove it. Infrastructure
 * (apps, machines…) is deliberately not exposed here: it is superadmin-only.
 */
class FlyTokenPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cloud';

    protected static ?string $navigationLabel = 'Fly.io token';

    protected static ?string $title = 'Fly.io token';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'flyio-token';

    public static function getNavigationGroup(): ?string
    {
        return config('filament-flyio.navigation_group', 'Fly.io');
    }

    public static function canAccess(): bool
    {
        $tenant = Filament::getTenant();
        $user = Auth::user();

        return $tenant !== null && $user !== null && Gate::forUser($user)->allows('manageFor', [FlyAccount::class, $tenant]);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function account(): ?FlyAccount
    {
        $tenant = Filament::getTenant();

        return $tenant ? FlyAccount::ownedBy($tenant)->latest('id')->first() : null;
    }

    public function content(Schema $schema): Schema
    {
        $account = $this->account();

        if (! $account) {
            return $schema->components([
                Section::make('No Fly.io account connected')->schema([
                    Text::make('Connect your Fly.io organisation to run your workloads on your own Fly.io account.'),
                ]),
            ]);
        }

        return $schema->components([
            Section::make($account->name)
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    TextEntry::make('org')->label('Organisation')->state($account->org_slug),
                    TextEntry::make('region')->label('Default region')->state($account->region)->placeholder('—'),
                    TextEntry::make('network')->state($account->isPrivateNetwork() ? 'Private (Flycast)' : 'Public'),
                    TextEntry::make('token')->label('API token')->state('Stored encrypted'),
                    TextEntry::make('status')->badge()->state($account->is_active ? 'Active' : 'Disabled')
                        ->color($account->is_active ? 'success' : 'gray'),
                    TextEntry::make('checked')->label('Last check')
                        ->state($account->last_checked_at?->diffForHumans())
                        ->placeholder('Never')
                        ->helperText($account->last_error),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('connect')
                ->label('Connect Fly.io account')
                ->icon('heroicon-o-link')
                ->visible(fn () => $this->account() === null)
                ->schema(FlyAccountResource::accountFields(creating: true))
                ->action(function (array $data) {
                    abort_unless(static::canAccess(), 403);
                    (new SaveFlyAccount)->handle($data, Filament::getTenant());
                    Notification::make()->title('Fly.io account connected')->success()->send();
                }),
            Action::make('update')
                ->label('Update')
                ->icon('heroicon-o-pencil-square')
                ->visible(fn () => $this->account() !== null)
                ->fillForm(fn () => collect($this->account()?->only(['name', 'org_slug', 'region', 'network', 'is_active']))
                    ->put('network', $this->account()?->network ?? '')
                    ->all())
                ->schema(FlyAccountResource::accountFields(creating: false))
                ->action(function (array $data) {
                    abort_unless(static::canAccess(), 403);
                    (new SaveFlyAccount)->handle($data, account: $this->account());
                    Notification::make()->title('Fly.io account updated')->success()->send();
                }),
            FlyAccountActions::testConnection(fn () => $this->account())
                ->visible(fn () => $this->account() !== null),
            FlyAccountActions::delete(fn () => $this->account())
                ->label('Remove')
                ->visible(fn () => $this->account() !== null),
        ];
    }
}
