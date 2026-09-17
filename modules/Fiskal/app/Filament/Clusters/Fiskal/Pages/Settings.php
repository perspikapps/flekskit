<?php

namespace Modules\Fiskal\Filament\Clusters\Fiskal\Pages;

use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Modules\Fiskal\Enums\PresenceRule;
use Modules\Fiskal\Filament\Clusters\Fiskal as FiskalCluster;
use Modules\Fiskal\Models\Setting;

/**
 * Which rule decides a day, and how far back the estimation looks.
 */
class Settings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Settings';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Settings';

    protected static ?string $cluster = FiskalCluster::class;

    protected string $view = 'fiskal::filament.pages.settings';

    /**
     * @var array<string, mixed>
     */
    public array $data = [];

    public function mount(): void
    {
        $settings = Setting::forUser((int) Auth::id());

        $this->form->fill([
            'presence_rule' => $settings->presence_rule->value,
            'estimation_lookback_years' => $settings->estimation_lookback_years,
            'estimation_decay' => $settings->estimation_decay,
            'estimation_k' => $settings->estimation_k,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Country marker')
                    ->description('What has to be true for a day to count for a country.')
                    ->schema([
                        Radio::make('presence_rule')
                            ->hiddenLabel()
                            ->options(collect(PresenceRule::available())
                                ->mapWithKeys(fn (PresenceRule $rule): array => [$rule->value => $rule->getLabel()])
                                ->all())
                            ->descriptions(collect(PresenceRule::available())
                                ->mapWithKeys(fn (PresenceRule $rule): array => [$rule->value => $rule->getDescription()])
                                ->all())
                            ->default(PresenceRule::MidnightPresence->value)
                            ->required(),

                        Radio::make('presence_rule_placeholder')
                            ->hiddenLabel()
                            ->options(['coming' => 'More rules coming'])
                            ->descriptions(['coming' => 'Other markers, such as counting part-days, will appear here.'])
                            ->disabled()
                            ->dehydrated(false),
                    ]),

                Section::make('Estimation')
                    ->description('How your past is weighted when the plan for undefined days is drawn up.')
                    ->schema([
                        TextInput::make('estimation_lookback_years')
                            ->label('Lookback (fiscal years)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10)
                            ->required()
                            ->helperText('Complete fiscal years read as history, on top of the current one so far.'),

                        TextInput::make('estimation_decay')
                            ->label('Decay')
                            ->numeric()
                            ->minValue(0.1)
                            ->maxValue(1)
                            ->step(0.05)
                            ->required()
                            ->helperText('How much less each older year counts. 0.7 means last year weighs 70% of this one.'),

                        TextInput::make('estimation_k')
                            ->label('Smoothing (k)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required()
                            ->helperText('Pulls months with little history towards your overall pattern. Higher is more cautious.'),
                    ])
                    ->columns(3),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::forUser((int) Auth::id())->update([
            'presence_rule' => $data['presence_rule'],
            'estimation_lookback_years' => $data['estimation_lookback_years'],
            'estimation_decay' => $data['estimation_decay'],
            'estimation_k' => $data['estimation_k'],
        ]);

        Notification::make()->title('Settings saved')->success()->send();
    }

    /**
     * @return array<\Filament\Actions\Action>
     */
    protected function getFormActions(): array
    {
        return [
            \Filament\Actions\Action::make('save')
                ->label('Save')
                ->submit('save'),
        ];
    }
}
