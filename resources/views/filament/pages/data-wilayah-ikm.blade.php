<x-filament-panels::page>
    <div class="fi-ta-ctn border border-gray-200 shadow-sm bg-white dark:bg-gray-900 dark:border-white/10 rounded-xl overflow-hidden">
        {{-- HEADER CUSTOM UNTUK TOMBOL KEMBALI --}}
        <div class="p-4 border-b border-gray-200 dark:border-white/10 flex justify-between items-center">
            {{-- TOMBOL KEMBALI DI KIRI BANGET --}}
            <x-filament::button
                href="{{ \App\Filament\Pages\KlasifikasiWilayah::getUrl() }}"
                tag="a"
                color="gray"
                outlined
                icon="heroicon-m-chevron-left"
                size="sm"
            >
                Kembali ke Pilih Wilayah
            </x-filament::button>

            {{-- RUANG KOSONG AGAR TOMBOL TABEL TETAP DI KANAN --}}
            <div></div>
        </div>

        {{-- TABEL ASLI --}}
        <div class="fi-ta-content">
            {{ $this->table }}
        </div>
    </div>

    <style>
        /* Menghilangkan padding atas bawaan tabel agar menyatu dengan header custom kita */
        .fi-ta-header {
            border-top: none !important;
            padding-top: 0.5rem !important;
        }
    </style>
</x-filament-panels::page>
