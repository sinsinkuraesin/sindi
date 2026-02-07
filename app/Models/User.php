<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser; // WAJIB
use Filament\Panel; // WAJIB
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser // WAJIB
{
    use Notifiable;

    protected $fillable = ['name', 'username', 'email', 'password'];

    // Fungsi ini yang bikin lo gak mental lagi
    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    public function getAuthIdentifierName()
    {
        return 'username';
    }
}
