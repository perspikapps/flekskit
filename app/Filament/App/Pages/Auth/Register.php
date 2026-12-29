<?php

namespace App\Filament\App\Pages\Auth;

use App\Actions\Fortify\GuardRegistration;
use App\Models\User;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Registration page that warns the visitor when the account they create
 * becomes the instance's root user (no user exists yet).
 */
class Register extends BaseRegister
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.auth.first-user-warning')
                    ->visible(fn (): bool => User::doesntExist()),
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ])
            ->statePath('data');
    }

    /**
     * Go through CreateNewUser so the personal team and first-user super-admin
     * rules apply to panel registrations too.
     */
    protected function handleRegistration(array $data): Model
    {
        if ($error = app(GuardRegistration::class)->handle($data['email'])) {
            throw ValidationException::withMessages(['data.email' => $error]);
        }

        // Filament already checked the confirmation field and does not dehydrate it.
        return app(CreatesNewUsers::class)->create($data + ['password_confirmation' => $data['password']]);
    }
}
