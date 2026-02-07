<?php

namespace App\Filament\Pages;

use App\Models\Ikm;
use App\Filament\Resources\IkmResource;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Actions\Action;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Notifications\Notification;

class EditIkmBadanUsaha extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $view = 'filament.pages.edit-ikm-badan-usaha';
    protected static bool $shouldRegisterNavigation = false;

    public ?Ikm $record = null;
    public ?array $data = [];
    public ?string $returnUrl = null;

    public function getTitle(): string
    {
        return "Edit Data IKM - " . ($this->record->nama_usaha ?? 'Badan Usaha');
    }

    public function mount(): void
    {
        $id = request()->query('id');
        $returnTo = request()->query('return_to');

        // Proteksi: Jika return_to kotor/mengandung livewire, paksa balik ke halaman utama klasifikasi
        if (!$returnTo || str_contains($returnTo, 'livewire')) {
            $this->returnUrl = KlasifikasiBadanUsaha::getUrl();
        } else {
            $this->returnUrl = $returnTo;
        }

        $this->record = Ikm::findOrFail($id);
        $this->form->fill($this->record->toArray());
    }

    public function form(Form $form): Form
    {
        return IkmResource::form($form)
            ->operation('edit')
            ->model($this->record)
            ->statePath('data');
    }

    public function save()
    {
        $data = $this->form->getState();
        $namaPemilik = $this->record->nm_pemilik ?? 'Tanpa Nama';

        $this->record->update($data);

        Notification::make()
            ->title('Berhasil Diperbarui')
            ->success()
            ->body("Data IKM milik {$namaPemilik} telah berhasil diperbarui.")
            ->send();

        // Redirect ke URL yang sudah divalidasi aman
        return redirect()->to($this->returnUrl);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Perubahan')
                ->color('primary')
                ->submit('save'),
            Action::make('back')
                ->label('Batal')
                ->url($this->returnUrl)
                ->color('gray'),
        ];
    }
}
