<?php

namespace Modules\Fiskal\Filament\Clusters\Fiskal\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Modules\Fiskal\Actions\CloseFiscalPeriod;
use Modules\Fiskal\Actions\ListFiscalPeriods;
use Modules\Fiskal\Actions\ReopenFiscalPeriod;
use Modules\Fiskal\Filament\Clusters\Fiskal as FiskalCluster;
use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\FiscalClosure;
use Modules\Fiskal\Support\FiscalPeriod;

/**
 * Close a fiscal year, or reopen one.
 *
 * Closing is the point where a plan becomes a filing: from then on the days in
 * that window are read-only for every country, not just the one that closed it.
 */
class FiscalPeriods extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-lock-closed';

    protected static ?string $navigationLabel = 'Fiscal periods';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Fiscal periods';

    protected static ?string $cluster = FiskalCluster::class;

    protected string $view = 'fiskal::filament.pages.fiscal-periods';

    #[Url(as: 'c', keep: true)]
    public ?int $countryId = null;

    /** The period awaiting a typed confirmation before it reopens. */
    public ?int $reopeningClosureId = null;

    public string $reopenConfirmation = '';

    public ?string $closingPeriodStart = null;

    public function mount(): void
    {
        $this->countryId ??= $this->countries->first()?->id;
    }

    /**
     * @return \Illuminate\Support\Collection<int, Country>
     */
    #[Computed]
    public function countries()
    {
        return Country::query()->forUser((int) Auth::id())->get();
    }

    #[Computed]
    public function country(): ?Country
    {
        return $this->countries->firstWhere('id', $this->countryId) ?? $this->countries->first();
    }

    /**
     * @return array<int, FiscalPeriod>
     */
    #[Computed]
    public function periods(): array
    {
        $country = $this->country;

        return $country === null ? [] : app(ListFiscalPeriods::class)->handle($country);
    }

    public function confirmClose(string $periodStart): void
    {
        $this->closingPeriodStart = $periodStart;
    }

    public function cancelClose(): void
    {
        $this->closingPeriodStart = null;
    }

    public function closePeriod(string $periodStart): void
    {
        $country = $this->country;

        if ($country === null) {
            return;
        }

        app(CloseFiscalPeriod::class)->handle($country, $country->fiscalYearContaining($periodStart));

        $this->closingPeriodStart = null;

        Notification::make()
            ->title('Period closed')
            ->body('Every day in this period is now read-only, for all countries.')
            ->success()
            ->send();
    }

    public function startReopen(int $closureId): void
    {
        $this->reopeningClosureId = $closureId;
        $this->reopenConfirmation = '';
    }

    public function cancelReopen(): void
    {
        $this->reopeningClosureId = null;
        $this->reopenConfirmation = '';
    }

    public function reopen(): void
    {
        $closure = FiscalClosure::query()
            ->forUser((int) Auth::id())
            ->whereKey($this->reopeningClosureId)
            ->first();

        if ($closure === null) {
            return;
        }

        try {
            app(ReopenFiscalPeriod::class)->handle($closure, $this->reopenConfirmation);

            $this->cancelReopen();

            Notification::make()->title('Period reopened')->success()->send();
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();
        }
    }
}
