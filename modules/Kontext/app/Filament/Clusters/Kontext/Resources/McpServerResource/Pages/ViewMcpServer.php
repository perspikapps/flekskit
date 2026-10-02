<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Modules\Kontext\Actions\Gateway\BuildClientConfig;
use Modules\Kontext\Actions\Runtime\CreateDeployment;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource;
use Modules\Kontext\Filament\Clusters\Kontext\Widgets\RequestsChartWidget;
use Modules\Kontext\Models\McpServer;

class ViewMcpServer extends ViewRecord
{
    protected static string $resource = McpServerResource::class;

    public function infolist(Schema $schema): Schema
    {
        /** @var McpServer $server */
        $server = $this->getRecord();

        return $schema->components([
            Section::make('Endpoint')
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    TextEntry::make('endpoint')
                        ->state(fn () => $server->endpointUrl())
                        ->copyable()
                        ->columnSpan(['default' => 1, 'md' => 2]),
                    TextEntry::make('currentDeployment.status')
                        ->label('Deployment')
                        ->badge()
                        ->color(fn (?DeploymentStatus $state) => $state?->color() ?? 'gray')
                        ->placeholder('Not deployed')
                        ->visible(fn () => $server->isContainer()),
                    TextEntry::make('auth_mode')->label('Authentication')->badge(),
                    TextEntry::make('visibility')->badge(),
                    TextEntry::make('runtime')->badge(),
                ]),
            Section::make('Connect')
                ->collapsible()
                ->schema(collect((new BuildClientConfig)->handle($server))
                    ->map(fn (array $snippet, string $key) => TextEntry::make("snippet_{$key}")
                        ->label($snippet['label'])
                        ->state($snippet['snippet'])
                        ->fontFamily('mono')
                        ->copyable())
                    ->values()
                    ->all()),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('deploy')
                ->label('Deploy')
                ->icon('heroicon-o-rocket-launch')
                ->visible(fn () => $this->getRecord()->isContainer())
                ->requiresConfirmation()
                ->action(function () {
                    try {
                        $deployment = (new CreateDeployment)->handle($this->getRecord(), userId: Auth::id());
                        Notification::make()->title("Deployment #{$deployment->id}: {$deployment->status->value}")->success()->send();
                    } catch (DeploymentException $e) {
                        Notification::make()->title('Deployment not started')->body($e->getMessage())->danger()->send();
                    }
                }),
            Action::make('catalog')
                ->label('Catalog page')
                ->icon('heroicon-o-globe-alt')
                ->color('gray')
                ->url(fn () => route('kontext.catalog.show', $this->getRecord()), shouldOpenInNewTab: true)
                ->visible(fn () => $this->getRecord()->visibility->value === 'public'),
            EditAction::make(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [RequestsChartWidget::make(['serverId' => $this->getRecord()->getKey()])];
    }
}
