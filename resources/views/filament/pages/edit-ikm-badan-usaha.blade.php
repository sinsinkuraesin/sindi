<x-filament-panels::page>
    <form wire:submit.prevent="save">
        <div class="space-y-6">
            {{ $this->form }}

            <div class="flex items-center gap-x-3 pt-6 border-t border-gray-200 dark:border-white/10">
                {{-- Tombol Simpan --}}
                <x-filament::button type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove>Simpan Perubahan</span>
                    <span wire:loading>Menyimpan...</span>
                </x-filament::button>

                {{-- Tombol Batal --}}
                <x-filament::button color="gray" outlined tag="a" :href="$returnUrl">
                    Batal
                </x-filament::button>
            </div>
        </div>
    </form>
</x-filament-panels::page>
