<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Login;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Navigation\NavigationGroup;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\Support\HtmlString;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->authGuard('web')
            ->colors([
                'primary' => Color::Blue,
            ])
            ->brandName('SINDI')
            ->brandLogo(fn () => request()->routeIs('filament.admin.auth.login')
                ? view('filament.components.logo-login')
                : view('filament.components.logo-dashboard')
            )
            ->brandLogoHeight('auto')
            ->favicon(asset('images/industri.png'))
            ->renderHook(
                'panels::head.end',
                fn () => new HtmlString('
                    <style>
                        .fi-logo, .fi-sidebar-header div, .fi-topbar nav div {
                            overflow: visible !important; width: auto !important; max-width: none !important;
                        }
                        .fi-topbar .fi-logo img { height: 40px !important; width: auto !important; }
                    </style>
                ')
            )
            ->renderHook(
                'panels::auth.login.form.before',
                fn () => new HtmlString('
                    <style>
                        .fi-logo { display: flex !important; justify-content: center !important; width: 100% !important; }
                    </style>
                ')
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                \App\Filament\Pages\Dashboard::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Kelola Data Klasifikasi')
                    ->collapsed(),
            ]);
    }
}
