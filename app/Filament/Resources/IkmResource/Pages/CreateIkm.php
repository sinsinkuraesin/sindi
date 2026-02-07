<?php

namespace App\Filament\Resources\IkmResource\Pages;

use App\Filament\Resources\IkmResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Actions\Action;
use Filament\Forms\Form;

class CreateIkm extends CreateRecord
{
    protected static string $resource = IkmResource::class;
    protected static ?string $breadcrumb = 'Tambah';

    public function getTitle(): string { return 'Tambah Data IKM'; }

    public function form(Form $form): Form
    {
        return parent::form($form)
            ->extraAttributes([
                'novalidate' => true,
            ]);
    }

    // TAMBAHKAN INI: Notifikasi kustom saat berhasil simpan
    protected function getCreatedNotificationTitle(): ?string
    {
        return "Data IKM: {$this->record->nm_pemilik} berhasil ditambahkan";
    }

    protected function getRedirectUrl(): string
    {
        if (request()->input('another')) {
            return $this->getResource()::getUrl('create');
        }

        return $this->getResource()::getUrl('index');
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('close')
                ->label('')
                ->icon('heroicon-m-x-mark')
                ->color('gray')
                ->tooltip('Batal dan Kembali')
                ->requiresConfirmation()
                ->modalHeading('Batal Input Data?')
                ->modalDescription('Yakin ingin membatalkan proses input data? Data yang sudah diketik akan hilang.')
                ->modalSubmitActionLabel('Ya, Batalkan')
                ->action(fn () => $this->redirect($this->getResource()::getUrl('index'))),
        ];
    }
}
