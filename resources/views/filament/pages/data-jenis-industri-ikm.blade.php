<x-filament-panels::page>
    <div class="fi-ta-ctn border border-gray-200 shadow-sm bg-white dark:bg-gray-900 dark:border-white/10 rounded-xl overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-white/10 flex justify-between items-center">
            <x-filament::button
                href="{{ \App\Filament\Pages\KlasifikasiIndustri::getUrl() }}"
                tag="a"
                color="gray"
                outlined
                icon="heroicon-m-chevron-left"
                size="sm"
            >
                Kembali ke Pilih Jenis Industri
            </x-filament::button>
            <div></div>
        </div>

        <div class="fi-ta-content">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
