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

class EditIkmWilayah extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $view = 'filament.pages.edit-ikm-wilayah';
    protected static bool $shouldRegisterNavigation = false;

    public ?Ikm $record = null;
    public ?array $data = [];
    public ?string $returnUrl = null;

    public function getTitle(): string
    {
        return "Edit Data IKM - Kec. " . ($this->record->nama_kec ?? '');
    }

    public function mount(): void
    {
        $id = request()->query('id');
        $returnTo = request()->query('return_to');

        // Proteksi: Jika return_to mengandung kata 'livewire', arahkan ke KlasifikasiWilayah
        if (!$returnTo || str_contains($returnTo, 'livewire')) {
            $this->returnUrl = KlasifikasiWilayah::getUrl();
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
            ->body("Data IKM milik {$namaPemilik} telah berhasil diubah.")
            ->success()
            ->send();

        // Gunakan redirect()->to secara eksplisit
        return redirect()->to($this->returnUrl);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Perubahan')
                ->color('primary')
                ->submit('save'), // Menggunakan submit agar memicu wire:submit.prevent

            Action::make('back')
                ->label('Batal')
                ->url(fn() => $this->returnUrl)
                ->color('gray'),
        ];
    }
}
