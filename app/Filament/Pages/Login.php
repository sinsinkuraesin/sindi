<?php

namespace App\Filament\Pages;
use Illuminate\Validation\ValidationException;
use Filament\Notifications\Notification;

use Filament\Pages\Auth\Login as BaseLogin;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;

class Login extends BaseLogin
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('username')
            ->label('Username')
            ->required()
            ->autocomplete()
            ->autofocus()
            ->extraInputAttributes(['type' => 'text']);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'username' => $data['username'],
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.username' => 'Username atau password salah.',
        ]);
    }

    public function mount(): void
    {
        parent::mount();

        if (session()->pull('logout_success')) {
            Notification::make()
                ->title('Berhasil Logout')
                ->body('Anda telah keluar dari sistem.')
                ->success()
                ->send();
        }
    }
}
