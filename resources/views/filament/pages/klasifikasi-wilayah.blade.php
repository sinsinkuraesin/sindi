<x-filament-panels::page>
    {{-- BARIS ATAS: TIGA CARD DENGAN UKURAN SAMA --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">

        {{-- CARD 1: TOTAL IKM (MENGIKUTI FILTER) --}}
        <x-filament::section class="h-full flex items-center">
            <div class="flex items-center gap-4">
                <div class="p-3 bg-primary-100 dark:bg-primary-900/50 rounded-lg text-primary-600">
                    <x-filament::icon icon="heroicon-o-building-office-2" class="w-8 h-8" />
                </div>
                <div>
                    <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">
                        TOTAL IKM {{ $filterTahun == 'Semua' ? 'KESELURUHAN' : 'PERIODE ' . $filterTahun }}
                    </p>
                    <h2 class="text-3xl font-semibold text-gray-800 dark:text-white leading-tight">
                        {{ number_format($totalSemua, 0, ',', '.') }}
                    </h2>
                </div>
            </div>
        </x-filament::section>

        {{-- CARD 2: DATA TAHUN TERAKHIR (DINAMIS) --}}
        <x-filament::section class="h-full flex items-center">
            <div class="flex items-center gap-4">
                <div class="p-3 bg-primary-100 dark:bg-primary-900/50 rounded-lg text-primary-600">
                    <x-filament::icon icon="heroicon-o-building-office-2" class="w-8 h-8" />
                </div>
                <div>
                    <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Total IKM</p>
                    <div class="flex items-baseline gap-2">
                        <h2 class="text-3xl font-semibold text-gray-800 dark:text-white leading-tight">
                            {{ number_format($totalTahunTerakhir, 0, ',', '.') }}
                        </h2>
                        <span class="text-[10px] font-medium text-gray-400">
                            (Data Tahun {{ $tahunTerakhirLabel }})
                        </span>
                    </div>
                </div>
            </div>
        </x-filament::section>

        {{-- CARD 3: FILTER RENTANG TAHUN --}}
        <x-filament::section class="h-full flex flex-col justify-center">
            <label for="filterTahun" class="block text-[10px] font-semibold text-gray-500 uppercase tracking-widest mb-2">Pilih Rentang Tahun</label>
            <select wire:model.live="filterTahun" id="filterTahun" class="w-full border-none rounded-lg shadow-sm ring-1 ring-gray-950/10 dark:ring-white/20 dark:bg-gray-800 focus:ring-2 focus:ring-primary-600 transition text-sm font-normal py-1.5">
                <option value="Semua">Semua Tahun</option>
                @foreach($opsiRentang as $opsi)
                    <option value="{{ $opsi['value'] }}">{{ $opsi['label'] }}</option>
                @endforeach
            </select>
        </x-filament::section>
    </div>

    {{-- BARIS TENGAH: DUA DIAGRAM BERSEBELAHAN --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
        {{-- BAR CHART --}}
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 rounded-xl shadow-sm p-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-4">Perbandingan IKM per Wilayah (Jumlah)</h2>
            <div style="height: 300px;">
                <canvas id="wilayahBarChart"></canvas>
            </div>
        </div>

        {{-- PIE CHART --}}
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 rounded-xl shadow-sm p-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-4">Persentase Wilayah (%)</h2>
            <div style="height: 300px;">
                <canvas id="wilayahPieChart"></canvas>
            </div>
        </div>
    </div>

    {{-- BARIS BAWAH: LIST DETAIL --}}
    <div class="mt-4">
        <x-filament::section>
            <x-slot name="heading">Detail Data IKM Berdasarkan Wilayah</x-slot>
            <div class="space-y-4 mt-4">
                @foreach($stats as $stat)
                    <div class="flex items-center justify-between p-3 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800">
                        <div class="flex items-center gap-3">
                            <div @class([
                                'w-2 h-2 rounded-full',
                                'bg-green-500' => $stat['is_above_avg'],
                                'bg-amber-500' => !$stat['is_above_avg'],
                            ])></div>
                            <span class="font-medium">Kec. {{ $stat['label'] }}</span>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="text-xl font-bold">{{ $stat['count'] }}</span>
                            <a href="{{ \App\Filament\Pages\DataWilayahIkm::getUrl(['kecamatan' => $stat['label'], 'tahun' => $filterTahun]) }}"
                               class="p-1 hover:bg-white dark:hover:bg-gray-800 rounded transition shadow-sm border border-transparent hover:border-gray-200">
                                <x-filament::icon icon="heroicon-m-magnifying-glass-plus" class="w-5 h-5 text-primary-600" />
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    </div>

    {{-- CHART SCRIPT --}}
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <script>
        var myBarChart, myPieChart;

        function initCharts() {
            // Pastikan plugin terdaftar
            Chart.register(ChartDataLabels);

            const labels = @json($chartLabels);
            const dataValues = @json($chartData);
            const total = {{ $totalSemua ?: 1 }};

            // 1. BAR CHART (Gunakan ID yang sesuai: wilayahBarChart)
            const barCtx = document.getElementById('wilayahBarChart');
            if (barCtx) {
                if (myBarChart) myBarChart.destroy();
                myBarChart = new Chart(barCtx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{ data: dataValues, backgroundColor: '#3b82f6', borderRadius: 4 }]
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
                                color: '#4b5563',
                                font: { weight: 'bold' }
                            }
                        },
                        scales: {
                            x: { display: false },
                            y: { grid: { display: false }, ticks: { font: { size: 11 } } }
                        }
                    }
                });
            }

            // 2. PIE CHART (Gunakan ID yang sesuai: wilayahPieChart)
            const pieCtx = document.getElementById('wilayahPieChart');
            if (pieCtx) {
                if (myPieChart) myPieChart.destroy();
                myPieChart = new Chart(pieCtx, {
                    type: 'pie',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: dataValues,
                            backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'],
                            hoverOffset: 15
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'bottom',
                                align: 'center', // Keterangan tepat di tengah bawah
                                labels: {
                                    usePointStyle: true,
                                    padding: 20,
                                    font: { size: 10, weight: 'bold' }
                                }
                            },
                            datalabels: {
                                color: '#fff',
                                font: { weight: 'bold', size: 11 },
                                formatter: (value) => {
                                    // Hanya menampilkan persentase saja sesuai permintaan sebelumnya
                                    let percentage = (value * 100 / total).toFixed(1) + "%";
                                    return value > 0 ? percentage : "";
                                },
                                textAlign: 'center'
                            }
                        }
                    }
                });
            }
        }

        // Jalankan inisialisasi
        document.addEventListener('DOMContentLoaded', () => initCharts());
        window.addEventListener('reinitChart', () => initCharts());
        document.addEventListener('livewire:navigated', () => initCharts());
    </script>
    @endpush
</x-filament-panels::page>
