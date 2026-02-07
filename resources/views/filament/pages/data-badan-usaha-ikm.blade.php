<x-filament-panels::page>
    <div class="fi-ta-ctn border border-gray-200 shadow-sm bg-white dark:bg-gray-900 dark:border-white/10 rounded-xl overflow-hidden">

        {{-- HEADER: Hanya tombol kembali, tanpa badge di pojok kanan --}}
        <div class="p-4 border-b border-gray-200 dark:border-white/10 flex justify-between items-center bg-gray-50/50 dark:bg-white/5">
            <x-filament::button
                href="{{ \App\Filament\Pages\KlasifikasiBadanUsaha::getUrl() }}"
                tag="a"
                color="gray"
                outlined
                icon="heroicon-m-chevron-left"
                size="sm"
            >
                Kembali ke Pilih Badan Usaha
            </x-filament::button>

            {{-- Bagian pojok kanan dikosongkan agar identik dengan Industri --}}
            <div></div>
        </div>

        {{-- TABLE CONTENT --}}
        <div class="fi-ta-content">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
