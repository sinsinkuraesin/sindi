<?php

namespace App\Filament\Resources\IndustriResource\Pages;

use App\Filament\Resources\IndustriResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditIndustri extends EditRecord
{
    protected static string $resource = IndustriResource::class;

    protected static ?string $breadcrumb = 'Edit';

    // Mengubah judul halaman
    public function getTitle(): string
    {
        return 'Edit Data Industri';
    }

    // Redirect ke halaman daftar setelah simpan perubahan
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    // Memberikan notifikasi sukses custom
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perubahan data ' . $this->record->nama_industri . ' berhasil disimpan';
    }

    // Mengubah label tombol Simpan Perubahan
    protected function getSaveFormAction(): \Filament\Actions\Action
    {
        return parent::getSaveFormAction()
            ->label('Simpan Perubahan')
            ->icon('heroicon-m-check');
    }

    // Mengubah label tombol Batal
    protected function getCancelFormAction(): \Filament\Actions\Action
    {
        return parent::getCancelFormAction()
            ->label('Batal');
    }

    // Menampilkan hanya ikon Hapus di header atas
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->tooltip('Hapus Data Industri')
                ->modalHeading(fn () => "Hapus Data {$this->record->nama_industri}?")
                ->modalDescription('Tindakan ini tidak dapat dibatalkan.')
                ->successNotificationTitle("Data {$this->record->nama_industri} berhasil dihapus"),

            Actions\Action::make('back')
                ->label('')
                ->icon('heroicon-s-x-mark')
                ->tooltip('Tutup/Kembali')
                ->color('gray')
                ->url($this->getResource()::getUrl('index')),
        ];
    }
}
