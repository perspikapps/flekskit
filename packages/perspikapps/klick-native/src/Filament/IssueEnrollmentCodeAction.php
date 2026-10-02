<?php

namespace Perspikapps\KlickNative\Filament;

use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Perspikapps\KlickNative\Actions\IssueEnrollmentCode;

/**
 * Filament action pairing a phone with the record (e.g. a driver): shows
 * the QR code and the code once, in a persistent notification.
 *
 *     IssueEnrollmentCodeAction::make()->abilities(['telematik:driver'])
 */
class IssueEnrollmentCodeAction extends Action
{
    /** @var list<string>|Closure(Model): list<string> */
    protected array|Closure $abilities = [];

    public static function getDefaultName(): ?string
    {
        return 'issueEnrollmentCode';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('Pair a phone'))
            ->icon('heroicon-o-qr-code')
            ->requiresConfirmation()
            ->modalHeading(__('Pair a phone'))
            ->modalDescription(__('A single-use code valid :hours hours will be shown once. Anyone holding it can pair a phone to this profile.', [
                'hours' => config('klick-native.enrollment.ttl_hours', 24),
            ]))
            ->action(function (Model $record, IssueEnrollmentCode $issue) {
                $issued = $issue->handle(
                    subject: $record,
                    abilities: $this->evaluate($this->abilities, ['record' => $record]),
                    teamId: Filament::getTenant()?->getKey(),
                    createdBy: Auth::id(),
                );

                Notification::make()
                    ->title(__('Pairing code: :code', ['code' => $issued->formatted()]))
                    ->body(new HtmlString('<div class="mx-auto max-w-60">'.$issued->qrSvg().'</div><p>'
                        .e(__('Scan it with the app, or type the code. It expires :date and can be used once.', [
                            'date' => $issued->model->expires_at->diffForHumans(),
                        ])).'</p>'))
                    ->success()
                    ->persistent()
                    ->send();
            });
    }

    /**
     * @param  list<string>|Closure(Model): list<string>  $abilities
     */
    public function abilities(array|Closure $abilities): static
    {
        $this->abilities = $abilities;

        return $this;
    }
}
