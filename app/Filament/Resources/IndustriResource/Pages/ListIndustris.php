<?php

namespace App\Filament\Resources\IndustriResource\Pages;

use App\Filament\Resources\IndustriResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListIndustris extends ListRecords
{
    protected static string $resource = IndustriResource::class;
    protected static ?string $breadcrumb = 'Daftar jenis industri';
    public function getTitle(): string
    {
        return 'Data Jenis Industri';
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\CreateAction::make()
                ->label('Tambah Data Industri')
                ->icon('heroicon-m-plus'),
        ];
    }
}
