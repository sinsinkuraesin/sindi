<x-filament-panels::page>
    {{-- BARIS FILTER SEJAJAR KE SAMPING --}}
    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 rounded-xl p-4 mb-6 shadow-sm">
        <div class="flex flex-row flex-wrap lg:flex-nowrap items-end gap-4">

            {{-- Filter Tahun --}}
            <div class="flex-1 min-w-[140px]">
                <label class="text-[11px] font-bold text-gray-500 uppercase mb-1.5 block tracking-wider">Pilih Rentang Tahun</label>
                <select wire:model.live="filterTahun" class="w-full border-gray-300 dark:border-white/10 dark:bg-gray-800 rounded-lg text-xs py-2 focus:ring-primary-500 focus:border-primary-500">
                    <option value="Semua">Semua Tahun</option>
                    @foreach($opsiTahun as $t)
                        <option value="{{ $t['value'] }}">{{ $t['label'] }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Kecamatan --}}
            <div class="flex-1 min-w-[140px]">
                <label class="text-[11px] font-bold text-gray-500 uppercase mb-1.5 block tracking-wider">Pilih Kecamatan</label>
                <select wire:model.live="filterKecamatan" class="w-full border-gray-300 dark:border-white/10 dark:bg-gray-800 rounded-lg text-xs py-2 focus:ring-primary-500 focus:border-primary-500">
                    <option value="Semua">Semua Wilayah</option>
                    @foreach($opsiKecamatan as $kec)
                        <option value="{{ $kec }}">{{ $kec }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Industri --}}
            <div class="flex-1 min-w-[140px]">
                <label class="text-[11px] font-bold text-gray-500 uppercase mb-1.5 block tracking-wider">Jenis Industri</label>
                <select wire:model.live="filterJenisIndustri" class="w-full border-gray-300 dark:border-white/10 dark:bg-gray-800 rounded-lg text-xs py-2 focus:ring-primary-500 focus:border-primary-500">
                    <option value="Semua">Semua Industri</option>
                    @foreach($opsiIndustri as $ind)
                        <option value="{{ $ind->id }}">{{ $ind->nama_industri }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Badan Usaha --}}
            <div class="flex-1 min-w-[140px]">
                <label class="text-[11px] font-bold text-gray-500 uppercase mb-1.5 block tracking-wider">Badan Usaha</label>
                <select wire:model.live="filterBadanUsaha" class="w-full border-gray-300 dark:border-white/10 dark:bg-gray-800 rounded-lg text-xs py-2 focus:ring-primary-500 focus:border-primary-500">
                    <option value="Semua">Semua</option>
                    <option value="Perorangan">Perorangan</option>
                    <option value="CV">CV</option>
                    <option value="PT">PT</option>
                </select>
            </div>

            {{-- Filter Skala --}}
            <div class="flex-1 min-w-[140px]">
                <label class="text-[11px] font-bold text-gray-500 uppercase mb-1.5 block tracking-wider">Skala Usaha</label>
                <select wire:model.live="filterSkalaUsaha" class="w-full border-gray-300 dark:border-white/10 dark:bg-gray-800 rounded-lg text-xs py-2 focus:ring-primary-500 focus:border-primary-500">
                    <option value="Semua">Semua</option>
                    <option value="Kecil">Kecil</option>
                    <option value="Menengah">Menengah</option>
                    <option value="Besar">Besar</option>
                </select>
            </div>
        </div>
    </div>

    {{-- SUMMARY CARDS --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <x-filament::card>
            <div class="flex items-center gap-4">
                <x-heroicon-o-user class="w-8 h-8 text-primary-500"/>
                <div>
                    {{-- Ubah teks di bawah ini menjadi dinamis --}}
                    <p class="text-sm text-gray-500 uppercase font-bold tracking-wider">
                        Total IKM Periode: {{ $labelPeriode == 'Semua' ? 'Keseluruhan' : $labelPeriode }}
                    </p>
                    <p class="text-2xl font-bold">{{ number_format($totalIkm, 0, ',', '.') }}</p>
                </div>
            </div>
        </x-filament::card>

        <x-filament::card>
            <div class="flex items-center gap-4">
                <x-heroicon-o-user class="w-8 h-8 text-primary-500"/>
                <div>
                    {{-- Label berubah jadi IKM Baru dan Tahunnya dinamis --}}
                    <p class="text-sm text-gray-500 uppercase font-bold tracking-wider leading-tight">
                        IKM Baru (Tahun {{ $tahunTerbaruLabel }})
                    </p>
                    <p class="text-2xl font-bold">{{ number_format($totalTerbaru, 0, ',', '.') }}</p>
                </div>
            </div>
        </x-filament::card>

        <x-filament::card>
            <div class="flex items-center gap-4">
                <x-heroicon-o-map class="w-8 h-8 text-primary-500"/>
                <div>
                    <p class="text-sm text-gray-500">Jumlah Kecamatan</p>
                    <p class="text-2xl font-bold">{{ $jmlKec }}</p>
                </div>
            </div>
        </x-filament::card>

        <x-filament::card>
            <div class="flex items-center gap-4">
                <x-heroicon-o-building-office class="w-8 h-8 text-primary-500"/>
                <div>
                    <p class="text-sm text-gray-500">Jumlah Jenis Industri</p>
                    <p class="text-2xl font-bold">{{ $jmlInd }}</p>
                </div>
            </div>
        </x-filament::card>
    </div>

    {{-- BARIS 1: DIAGRAM LINGKARAN (BERJEJER 2 KOLOM) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <x-filament::card>
            <h3 class="text-sm font-bold mb-4 text-gray-700 dark:text-white uppercase tracking-wider text-center">Sebaran IKM Per Kecamatan</h3>
            <div class="relative h-[300px] w-full">
                <canvas id="chartKecamatan"></canvas>
            </div>
        </x-filament::card>

        <x-filament::card>
            <h3 class="text-sm font-bold mb-4 text-gray-700 dark:text-white uppercase tracking-wider text-center">Presentase Skala Usaha</h3>
            <div class="relative h-[300px] w-full">
                <canvas id="chartSkala"></canvas>
            </div>
        </x-filament::card>
    </div>

    {{-- BARIS 2: 10 JENIS INDUSTRI (1 KOLOM FULL - LELUASA) --}}
    <div class="w-full mb-6">
        <x-filament::card>
            <div class="p-6">
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-8 pb-4 border-b border-gray-100 dark:border-white/5 text-center">
                    10 Jenis Industri dengan IKM Terbanyak
                </h3>

                {{-- PAKSA TINGGI DI SINI --}}
                <div id="containerIndustri" style="height: 650px; width: 100%; position: relative;">
                    <canvas id="chartIndustri"></canvas>
                </div>
            </div>
        </x-filament::card>
    </div>

    {{-- BARIS 3: PERBANDINGAN BADAN USAHA (1 KOLOM FULL) --}}
    <x-filament::card class="mb-6">
        <h3 class="text-sm font-bold mb-6 text-gray-700 dark:text-white uppercase tracking-wider text-center">Perbandingan Badan Usaha (Jumlah IKM)</h3>
        <div class="relative h-[250px] w-full">
            <canvas id="chartBadanUsaha"></canvas>
        </div>
    </x-filament::card>

    {{-- TABEL RINGKASAN DOMINASI --}}
    <x-filament::card>
        <div class="text-center mb-6">
            <h3 class="text-lg font-bold text-primary-700 dark:text-primary-500">
                Ringkasan Dominasi IKM per Kecamatan
            </h3>
            <p class="text-xs text-gray-500 font-medium">
                Periode: {{ $labelPeriode == 'Semua' ? 'Keseluruhan' : $labelPeriode }}
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        <th class="px-4 py-3 text-left font-bold text-gray-400 uppercase tracking-wider text-[11px] w-1/4">
                            Kecamatan
                        </th>
                        {{-- Judul Detail Dominasi sekarang sejajar dengan isinya --}}
                        <th class="px-4 py-3 text-left font-bold text-gray-400 uppercase tracking-wider text-[11px]">
                            Detail Dominasi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach($tabelDominasi as $data)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-white/5 transition duration-150">
                        {{-- Kolom Nama Kecamatan di Kiri --}}
                        <td class="px-4 py-6 font-black text-gray-800 dark:text-gray-200 align-top uppercase tracking-tight">
                            {{ $data['kecamatan'] }}
                        </td>

                        {{-- Kolom Detail Dominasi tepat di bawah judulnya --}}
                        <td class="px-4 py-6 text-[12px] leading-relaxed text-gray-600 dark:text-gray-400">
                            <div class="space-y-1.5">
                                <div class="flex">
                                    <span class="w-48 inline-block">Jenis Industri Dominan</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold text-gray-900 dark:text-white">{{ $data['industri'] }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-48 inline-block">Badan Usaha Dominan</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold text-gray-900 dark:text-white">{{ $data['badan_usaha'] }}</span>
                                </div>
                                <div class="flex">
                                    <span class="w-48 inline-block">Skala Usaha Dominan</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-bold text-gray-900 dark:text-white">{{ $data['skala'] }}</span>
                                </div>
                                <div class="flex mt-2 pt-2 border-t border-dashed border-gray-200 dark:border-white/10">
                                    <span class="w-48 inline-block">Jumlah IKM Dominan</span>
                                    <span class="mr-2">:</span>
                                    <span class="font-black text-primary-600 dark:text-primary-400 text-sm">
                                        {{ number_format($data['jumlah'], 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::card>
</x-filament-panels::page>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<script>
    var cKec, cInd, cBU, cSka;
    Chart.register(ChartDataLabels);

    function initDashboardCharts() {
        if(cKec instanceof Chart) cKec.destroy();
        if(cInd instanceof Chart) cInd.destroy();
        if(cBU instanceof Chart) cBU.destroy();
        if(cSka instanceof Chart) cSka.destroy();

        const commonPie = {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, font: { size: 10 } } },
                datalabels: { color: '#fff', font: { weight: 'bold' }, formatter: (v, ctx) => {
                    let sum = ctx.dataset.data.reduce((a, b) => a + b, 0);
                    return (v * 100 / sum).toFixed(1) + "%";
                }}
            }
        };

        const commonBar = {
            indexAxis: 'y', responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                datalabels: { anchor: 'end', align: 'right', color: '#1e293b', font: { weight: 'bold' }, offset: 10 }
            },
            scales: { x: { display: false }, y: { grid: { display: false }, ticks: { font: { size: 10 } } } }
        };

        // Inisialisasi menggunakan data dari PHP hasil filter
        cKec = new Chart(document.getElementById('chartKecamatan'), {
            type: 'pie',
            data: { labels: @json($dataKec['labels']), datasets: [{ data: @json($dataKec['data']), backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'] }] },
            options: commonPie
        });

        cInd = new Chart(document.getElementById('chartIndustri'), {
            type: 'bar',
            data: {
                labels: @json($dataInd['labels']),
                datasets: [{
                    data: @json($dataInd['data']),
                    backgroundColor: '#3b82f6',
                    borderRadius: 4,
                    barThickness: 35 // Sedikit lebih tebal agar proporsional dengan tinggi 850px
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    datalabels: {
                        anchor: 'end',
                        align: 'right',
                        color: '#1e293b',
                        font: { weight: 'bold', size: 11 },
                        offset: 10
                    }
                },
                scales: {
                    x: {
                        display: false,
                        grid: { display: false }
                    },
                    y: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            font: { size: 10, weight: '600' },
                            padding: 20,
                            autoSkip: false, // Pastikan semua 10 industri muncul
                            // LOGIKA WRAP TEKS:
                            callback: function(value) {
                                let label = this.getLabelForValue(value);
                                if (label.length > 30) {
                                    // Memecah teks setiap 30 karakter tanpa memotong kata
                                    return label.match(/.{1,30}(\s|$)/g);
                                }
                                return label;
                            }
                        }
                    }
                },
                layout: {
                    padding: {
                        right: 80, // Ruang lega untuk angka di ujung bar agar tidak kepotong card
                        left: 10,
                        top: 20,
                        bottom: 20
                    }
                }
            }
        });

        cBU = new Chart(document.getElementById('chartBadanUsaha'), {
            type: 'bar',
            data: { labels: @json($dataBU['labels']), datasets: [{ data: @json($dataBU['data']), backgroundColor: ['#7dd3fc', '#1e3a8a', '#bae6fd'], borderRadius: 4, barThickness: 30 }] },
            options: commonBar
        });

        cSka = new Chart(document.getElementById('chartSkala'), {
            type: 'pie',
            data: { labels: @json($dataSkala['labels']), datasets: [{ data: @json($dataSkala['data']), backgroundColor: ['#3b82f6', '#10b981', '#f59e0b'] }] },
            options: commonPie
        });
    }

    document.addEventListener('DOMContentLoaded', () => initDashboardCharts());
    window.addEventListener('reinitChart', () => initDashboardCharts());
</script>
@endpush
