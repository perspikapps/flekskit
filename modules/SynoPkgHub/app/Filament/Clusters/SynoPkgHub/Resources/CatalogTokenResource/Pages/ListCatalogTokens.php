<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\CatalogTokenResource\Pages;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\CatalogTokenResource;
use Modules\SynoPkgHub\Models\CatalogToken;

class ListCatalogTokens extends ListRecords
{
    protected static string $resource = CatalogTokenResource::class;

    /**
     * Holds the plain-text catalog URL after token generation so that
     * `showGeneratedTokenAction` can display it once in its modal.
     * This property is never persisted; it exists only for the duration
     * of the Livewire request that follows token generation.
     */
    public ?string $generatedTokenUrl = null;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateToken')
                ->label('Generate Token')
                ->icon('heroicon-o-key')
                ->modalHeading('Generate Catalog Token')
                ->form([
                    TextInput::make('name')
                        ->label('Token Label')
                        ->required()
                        ->maxLength(255)
                        ->placeholder('e.g., My Synology NAS')
                        ->helperText('A label to identify this token in the list.'),
                ])
                ->action(function (array $data, $livewire): void {
                    $plainToken = CatalogToken::generateToken();

                    CatalogToken::create([
                        'team_id' => Filament::getTenant()->id,
                        'user_id' => Auth::id(),
                        'name' => $data['name'],
                        'token_hash' => CatalogToken::hashToken($plainToken),
                    ]);

                    $livewire->generatedTokenUrl = route('synopkghub.synopkg.list', ['token' => $plainToken]);

                    $livewire->mountAction('showGeneratedToken');
                }),
        ];
    }

    /**
     * Action registered by method convention so Filament can mount it by name
     * from within the `generateToken` action handler without exposing a visible
     * header button.
     *
     * The modal shows the full catalog URL once, allowing the user to copy it.
     * After dismissal the URL is cleared from state and is never accessible again.
     */
    public function showGeneratedTokenAction(): Action
    {
        return Action::make('showGeneratedToken')
            ->modalHeading('Copy Your Catalog URL')
            ->modalDescription('This URL will not be shown again after you close this dialog.')
            ->modalIcon('heroicon-o-clipboard-document-check')
            ->form([
                TextInput::make('catalog_url')
                    ->label('Catalog URL')
                    ->default(fn () => $this->generatedTokenUrl)
                    ->readOnly()
                    ->copyable()
                    ->helperText(
                        'In Synology Package Center go to Settings → Package Sources and add this URL.'
                    ),
            ])
            ->action(fn () => ($this->generatedTokenUrl = null))
            ->modalSubmitActionLabel('Done')
            ->modalCancelAction(false);
    }
}
