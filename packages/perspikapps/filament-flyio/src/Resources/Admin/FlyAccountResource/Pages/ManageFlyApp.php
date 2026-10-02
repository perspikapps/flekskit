<?php

namespace Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages;

use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource;
use Perspikapps\FilamentFlyio\Widgets\CertificatesTableWidget;
use Perspikapps\FilamentFlyio\Widgets\IpAddressesTableWidget;
use Perspikapps\FilamentFlyio\Widgets\MachinesTableWidget;
use Perspikapps\FilamentFlyio\Widgets\SecretsTableWidget;
use Perspikapps\FilamentFlyio\Widgets\VolumesTableWidget;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * Control panel of one Fly app: machines, secrets, IPs, volumes, certificates.
 *
 * @property FlyAccount $record
 */
class ManageFlyApp extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FlyAccountResource::class;

    public string $app;

    public function mount(int|string $record, string $app): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(preg_match('/^[a-z0-9][a-z0-9-]{0,62}$/', $app) === 1, 404);
        $this->app = $app;
    }

    public function getTitle(): string
    {
        return $this->app;
    }

    public function getSubheading(): ?string
    {
        return "{$this->record->name} · {$this->record->org_slug}";
    }

    public function content(Schema $schema): Schema
    {
        $data = ['accountId' => $this->record->getKey(), 'app' => $this->app];

        return $schema->components([
            Tabs::make('flyio-app')->persistTabInQueryString()->tabs([
                Tab::make('Machines')->icon('heroicon-o-cpu-chip')->schema([Livewire::make(MachinesTableWidget::class, $data)]),
                Tab::make('Secrets')->icon('heroicon-o-key')->schema([Livewire::make(SecretsTableWidget::class, $data)]),
                Tab::make('IP addresses')->icon('heroicon-o-globe-alt')->schema([Livewire::make(IpAddressesTableWidget::class, $data)]),
                Tab::make('Volumes')->icon('heroicon-o-circle-stack')->schema([Livewire::make(VolumesTableWidget::class, $data)->lazy()]),
                Tab::make('Certificates')->icon('heroicon-o-lock-closed')->schema([Livewire::make(CertificatesTableWidget::class, $data)->lazy()]),
            ]),
        ]);
    }
}
