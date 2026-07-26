<?php

namespace Perspikapps\FilamentGithubApp\Resources\Common;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;

/**
 * Shared GitHub App resource definition.
 */
abstract class GithubAppResource extends Resource
{
    /** Mask displayed in password fields when a secret is already stored. */
    public const SECRET_MASK = 'xxxxxxxxxx';

    protected static ?string $model = GithubAppModel::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-square-2-stack';

    protected static ?string $navigationLabel = 'Applications';

    protected static string|\UnitEnum|null $navigationGroup = 'GitHub Integration';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'github-apps';

    protected static bool $isScopedToTenant = false;

    /**
     * Get the navigation badge showing total GitHub Apps count.
     */
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                TextInput::make('name')
                    ->autofocus()
                    ->required(),
                TextInput::make('slug')
                    ->label('App Slug')
                    ->helperText('Enter only the slug portion (e.g. my-app). The full URL is shown below and must resolve on GitHub before saving.')
                    ->prefix('https://github.com/apps/')
                    ->live(onBlur: true)
                    ->unique(ignoreRecord: true)
                    ->maxLength(255)
                    ->rules([
                        fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                            if (blank($value)) {
                                return;
                            }
                            if (! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9\-]{0,98}$/', $value)) {
                                $fail('The app slug may only contain letters, numbers and hyphens.');

                                return;
                            }
                            $url = 'https://github.com/apps/'.rawurlencode($value);
                            try {
                                $response = Http::timeout(5)->get($url);
                                if (! $response->successful()) {
                                    $fail("Could not find a GitHub App at {$url} (HTTP {$response->status()}). Please verify the slug.");
                                }
                            } catch (\Throwable) {
                                $fail('Unable to reach GitHub to verify the app slug. Please check your connection and try again.');
                            }
                        },
                    ])
                    ->suffixActions([
                        Action::make('verifySlug')
                            ->label('Verify')
                            ->icon('heroicon-o-arrow-top-right-on-square')
                            ->tooltip('Check that this GitHub App URL exists')
                            ->action(function (Get $get): void {
                                $slug = $get('slug');

                                if (blank($slug)) {
                                    Notification::make()
                                        ->title('Enter a slug first')
                                        ->warning()
                                        ->send();

                                    return;
                                }

                                if (! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9\-]{0,98}$/', $slug)) {
                                    Notification::make()
                                        ->title('Invalid slug format')
                                        ->body('The slug may only contain letters, numbers and hyphens.')
                                        ->warning()
                                        ->send();

                                    return;
                                }

                                $url = 'https://github.com/apps/'.rawurlencode($slug);

                                try {
                                    $response = Http::timeout(5)->get($url);

                                    if ($response->successful()) {
                                        Notification::make()
                                            ->title('App found')
                                            ->body("✓ {$url}")
                                            ->success()
                                            ->send();
                                    } else {
                                        Notification::make()
                                            ->title('App not found')
                                            ->body("{$url} returned HTTP {$response->status()}.")
                                            ->danger()
                                            ->send();
                                    }
                                } catch (\Throwable $e) {
                                    Notification::make()
                                        ->title('Verification failed')
                                        ->body('Could not reach GitHub: '.$e->getMessage())
                                        ->danger()
                                        ->send();
                                }
                            }),
                    ]),

                Placeholder::make('slug_preview')
                    ->label('Full App URL')
                    ->content(fn (Get $get): string => filled($get('slug'))
                        ? 'https://github.com/apps/'.rawurlencode($get('slug'))
                        : '—')
                    ->visible(fn (Get $get): bool => filled($get('slug'))),
                TextInput::make('client_id')
                    ->label('OAuth Client ID')
                    ->helperText('The OAuth Client ID (e.g. Iv1.xxxxxxxxxxxx) from your GitHub App settings. Used for OAuth user authorization.')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('client_secret')
                    ->required(static::isSecretRequired('client_secret'))
                    ->dehydrated(fn (mixed $record, ?string $state): bool => $state != '' && $state !== $record->getClientSecretMasked())
                    ->afterStateHydrated(
                        fn (TextInput $component, mixed $record) => $component->state($record?->client_secret ? $record->getClientSecretMasked() : null)
                    )
                    ->extraInputAttributes(function (TextInput $component, mixed $record) {
                        $clientSecretMask = $record?->client_secret ? $record->getClientSecretMasked() : null;

                        return [
                            'onfocus' => 'if(this.value === \''.$clientSecretMask.'\') { this.value = \'\'; }',
                            'onblur' => 'if(this.value === \'\') { this.value = \''.$clientSecretMask.'\'; }',
                        ];
                    })
                    ->maxLength(255),
                TextInput::make('webhook_secret')
                    ->helperText('A random string used by GitHub to sign webhook deliveries, verifying that requests originate from GitHub.')
                    ->required(static::isSecretRequired('webhook_secret'))
                    ->dehydrated(fn (mixed $record, ?string $state): bool => $state != '' && $state !== static::SECRET_MASK)
                    ->afterStateHydrated(function (TextInput $component, mixed $record) {
                        $component->state($record?->webhook_secret ? static::SECRET_MASK : null);
                        // Set input type to password only if masked
                        $component->password($record?->webhook_secret ? true : false);
                    })
                    ->suffixActions([
                        Action::make('generateWebhookSecret')
                            ->label('Generate')
                            ->icon('heroicon-o-arrow-path')
                            ->tooltip('Generate a new random webhook secret')
                            ->action(function (Set $set): void {
                                $set('webhook_secret', Str::random(40));
                            }),
                    ])->extraInputAttributes([
                        'onfocus' => 'if(this.value === \''.static::SECRET_MASK.'\') { this.value = \'\'; this.type = \'text\'; }',
                        'onblur' => 'if(this.value === \'\') { this.value = \''.static::SECRET_MASK.'\'; this.type = \'password\'; }',
                    ])
                    ->copyable(copyMessage: 'Webhook secret copied')
                    ->maxLength(255),
                Textarea::make('private_key')
                    ->helperText('The private key in PEM format, downloaded from your GitHub App settings.')
                    ->required(static::isSecretRequired('private_key'))
                    ->dehydrated(fn (mixed $record, ?string $state): bool => $state != '' && $state !== $record?->getPrivateKeyFingerprint())
                    ->afterStateHydrated(function (Textarea $component, mixed $record) {
                        $component->state($record?->private_key ? $record->getPrivateKeyFingerprint() : null);
                    })
                    ->extraInputAttributes(function (Textarea $component, mixed $record): array {
                        $privateKeyFingerprint = $record?->private_key ? $record->getPrivateKeyFingerprint() : null;

                        return [
                            'onfocus' => 'if(this.value === \''.$privateKeyFingerprint.'\') { this.value = \'\'; this.type = \'text\'; }',
                            'onblur' => 'if(this.value === \'\') { this.value = \''.$privateKeyFingerprint.'\'; this.type = \'password\'; }',
                        ];
                    })
                    ->rows(6)
                    ->autosize(),
                Select::make('visibility')
                    ->label('Default Visibility')
                    ->helperText('Controls whether this app is visible to all tenants by default. "Public" creates visibility records automatically; "Private" requires explicit per-tenant setup.')
                    ->options([
                        'public' => 'Public — visible to all tenants',
                        'private' => 'Private — opt-in per tenant',
                    ])
                    ->default('private')
                    ->required(),
            ]);
    }

    /**
     * Returns a closure for required() that enforces the field when it has no stored value.
     *
     * On create the field is always required. On edit it is required only when the record
     * does not yet have a value for the given attribute (e.g. apps registered via the
     * App ID modal that were created without secrets).
     */
    private static function isSecretRequired(string $attribute): \Closure
    {
        return fn (string $operation, ?GithubAppModel $record = null): bool => $operation === 'create' || blank($record?->{$attribute});
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->placeholder('—')
                    ->url(fn (GithubAppModel $record): ?string => $record->slug
                        ? 'https://github.com/apps/'.rawurlencode($record->slug)
                        : null)
                    ->openUrlInNewTab()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('client_id')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('sync_status')
                    ->badge()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('installations_count')
                    ->label('Installations')
                    ->counts('installations')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('authorize')
                    ->url(fn (GithubAppModel $record) => GithubApp::getAuthorizationUrl($record->id))
                    ->openUrlInNewTab()
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->label('Authorize'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }
}
