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

class EditIkmSkala extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $view = 'filament.pages.edit-ikm-skala';
    protected static bool $shouldRegisterNavigation = false;

    public ?Ikm $record = null;
    public ?array $data = [];
    public ?string $returnUrl = null;

    public function mount(): void
    {
        $id = request()->query('id');
        $returnTo = request()->query('return_to');

        // Proteksi URL navigasi agar tidak terjebak di livewire/update
        if (!$returnTo || str_contains($returnTo, 'livewire')) {
            $this->returnUrl = KlasifikasiSkala::getUrl();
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

        Notification::make()
            ->title('Berhasil Diperbarui')
            ->success()
            ->body("Data IKM milik {$namaPemilik} telah berhasil diperbarui.")
            ->send();

        // Redirect ke URL asal yang sudah diproteksi
        $this->redirect($this->returnUrl);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Perubahan')
                ->color('primary')
                ->submit('save'),

            // Gunakan url() murni agar tidak terinterupsi Livewire Update
            Action::make('back')
                ->label('Batal')
                ->color('gray')
                ->url($this->returnUrl),
        ];
    }
}
