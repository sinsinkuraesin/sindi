<?php

namespace App\Filament\Resources\IkmResource\Pages;

use App\Filament\Resources\IkmResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListIkms extends ListRecords
{
    protected static string $resource = IkmResource::class;
    protected static ?string $breadcrumb = 'Daftar IKM';

    public function getTitle(): string { return 'Data IKM'; }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Tambah Data IKM')
                ->icon('heroicon-m-plus')
                // Tambahkan ini jika ingin form tambah muncul sebagai modal/slide-over
                ->slideOver(),
        ];
    }

}
