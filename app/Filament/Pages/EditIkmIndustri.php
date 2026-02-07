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

class EditIkmIndustri extends Page implements HasForms
{
    use InteractsWithForms;

    // Arahkan ke view baru yang akan kita buat
    protected static string $view = 'filament.pages.edit-ikm-industri';
    protected static bool $shouldRegisterNavigation = false;

    public ?Ikm $record = null;
    public ?array $data = [];
    public ?string $returnUrl = null;

    public function getTitle(): string
    {
        return "Edit Data IKM - " . ($this->record->industri->nama_industri ?? 'Industri');
    }

    public function mount(): void
    {
        $id = request()->query('id');
        $returnTo = request()->query('return_to');

        // Proteksi URL navigasi
        if (!$returnTo || str_contains($returnTo, 'livewire')) {
            $this->returnUrl = KlasifikasiIndustri::getUrl();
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

    public function save(): void
    {
        $data = $this->form->getState();
        $namaPemilik = $this->record->nm_pemilik ?? 'Tanpa Nama';

        $this->record->update($data);

        \Filament\Notifications\Notification::make()
            ->title('Berhasil Diperbarui')
            ->success()
            ->body("Data IKM milik {$namaPemilik} telah berhasil diubah.")
            ->send();

        // Gunakan redirect secara eksplisit ke URL yang aman
        $this->redirect($this->returnUrl);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Perubahan')
                ->color('primary')
                ->action('save'),
            Action::make('back')
                ->label('Batal')
                ->url($this->returnUrl)
                ->color('gray'),
        ];
    }
}
