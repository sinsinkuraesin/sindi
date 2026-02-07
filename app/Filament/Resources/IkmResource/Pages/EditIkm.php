<?php

namespace App\Filament\Resources\IkmResource\Pages;

use App\Filament\Resources\IkmResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Forms\Form;
use Filament\Actions\Action;

class EditIkm extends EditRecord
{
    protected static string $resource = IkmResource::class;

    protected static ?string $breadcrumb = 'Edit';

    public function form(Form $form): Form
    {
        return parent::form($form)
            ->extraAttributes([
                'novalidate' => true,
            ]);
    }

    public function getTitle(): string { return 'Edit Data IKM'; }

    // 1. Redirect setelah klik tombol "Simpan"
    protected function getRedirectUrl(): string
    {
        // Jika ada parameter return_to di URL, kembali ke sana
        return request()->query('return_to') ?? $this->getResource()::getUrl('index');
    }

    // 2. Redirect setelah klik tombol "Batal" (Cancel)
    protected function getCancelFormActionRedirectUrl(): ?string
    {
        return request()->query('return_to') ?? $this->getResource()::getUrl('index');
    }

    // Notifikasi setelah Berhasil Simpan
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perubahan data ' . $this->record->nm_pemilik . ' berhasil disimpan';
    }

    // 1. MENGUBAH LABEL TOMBOL SIMPAN
    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->label('Simpan Perubahan');
    }
}
