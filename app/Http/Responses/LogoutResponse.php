<?php

namespace App\Http\Responses;

use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Http\RedirectResponse;

class LogoutResponse implements LogoutResponseContract
{
    public function toResponse($request): RedirectResponse
    {
        // Titip flag agar halaman login menampilkan notifikasi
        session()->flash('logout_success', true);

        // Tetap balik ke login Filament (default behavior)
        return redirect()->to(Filament::getLoginUrl());
    }
}
