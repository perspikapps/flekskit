<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Modules\Kontext\Actions\Gateway\IssueApiKey;
use Modules\Kontext\Actions\Gateway\RevokeApiKey;
use Modules\Kontext\Models\ApiKey;

/**
 * API keys scoped to this server. The plaintext is shown exactly once.
 */
class ApiKeysRelationManager extends RelationManager
{
    protected static string $relationship = 'apiKeys';

    protected static ?string $title = 'API keys';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('prefix')->fontFamily('mono')->formatStateUsing(fn (string $state) => $state.'…'),
                TextColumn::make('monthly_quota')->label('Quota / month')->placeholder('Unlimited'),
                TextColumn::make('last_used_at')->since()->placeholder('Never'),
                TextColumn::make('expires_at')->dateTime()->placeholder('Never'),
                TextColumn::make('revoked_at')->label('Status')->badge()
                    ->state(fn (ApiKey $record) => $record->isUsable() ? 'active' : 'revoked')
                    ->color(fn (string $state) => $state === 'active' ? 'success' : 'gray'),
            ])
            ->headerActions([
                Action::make('issue')
                    ->label('New API key')
                    ->icon('heroicon-o-key')
                    ->schema([
                        TextInput::make('name')->required()->maxLength(120)->placeholder('e.g. Claude Desktop'),
                        TextInput::make('monthly_quota')->numeric()->minValue(1)->placeholder('Unlimited'),
                        DateTimePicker::make('expires_at')->minDate(now()),
                    ])
                    ->action(function (array $data) {
                        $server = $this->getOwnerRecord();

                        ['plainToken' => $token] = (new IssueApiKey)->handle(
                            $server->team_id,
                            $data['name'],
                            $server,
                            Auth::id(),
                            filled($data['monthly_quota'] ?? null) ? (int) $data['monthly_quota'] : null,
                            filled($data['expires_at'] ?? null) ? Carbon::parse($data['expires_at']) : null,
                        );

                        Notification::make()
                            ->title('API key created')
                            ->body("Copy it now, it will not be shown again:\n\n{$token}")
                            ->success()
                            ->persistent()
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (ApiKey $record) => $record->revoked_at === null)
                    ->action(fn (ApiKey $record) => (new RevokeApiKey)->handle($record)),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
