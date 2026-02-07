<?php

namespace App\Filament\Resources\IndustriResource\Pages;

use App\Filament\Resources\IndustriResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateIndustri extends CreateRecord
{
    protected static string $resource = IndustriResource::class;

    protected static ?string $breadcrumb = 'Tambah';

    // Mengubah judul halaman
    public function getTitle(): string
    {
        return 'Tambah Data Industri';
    }

    // Redirect ke halaman daftar setelah simpan
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    // Mengubah label tombol Simpan
    protected function getCreateFormAction(): \Filament\Actions\Action
    {
        return parent::getCreateFormAction()
            ->label('Simpan Data')
            ->icon('heroicon-m-check');
    }

    // Mengubah label tombol Batal
    protected function getCancelFormAction(): \Filament\Actions\Action
    {
        return parent::getCancelFormAction()
            ->label('Batal');
    }

    protected function getRecordsPerPageSelectOptions(): array
    {
        return [5, 10, 25, 50, 100, -1];
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Data ' . $this->record->nama_industri . ' berhasil ditambahkan';
    }
}
