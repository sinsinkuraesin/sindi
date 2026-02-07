<x-filament-panels::page>
    {{-- BARIS ATAS: TIGA CARD IDENTIK WILAYAH --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
        {{-- CARD 1: TOTAL IKM (FILTER) --}}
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

        {{-- CARD 2: DATA TAHUN TERAKHIR --}}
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

        {{-- CARD 3: FILTER GRUP (Kecamatan & Rentang Tahun) --}}
        <x-filament::section class="h-full flex flex-col justify-center">
            <div class="space-y-3">
                <div>
                    <label class="block text-[10px] font-semibold text-gray-500 uppercase tracking-widest mb-1">Pilih Kecamatan</label>
                    <select wire:model.live="filterKecamatan" class="w-full border-none rounded-lg shadow-sm ring-1 ring-gray-950/10 dark:ring-white/20 dark:bg-gray-800 text-sm py-1.5 focus:ring-2 focus:ring-primary-600">
                        <option value="Semua Kecamatan">Semua Kecamatan</option>
                        @foreach($kecamatanOptions as $kec)
                            <option value="{{ $kec }}">{{ $kec }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-semibold text-gray-500 uppercase tracking-widest mb-1">Pilih Rentang Tahun</label>
                    <select wire:model.live="filterTahun" class="w-full border-none rounded-lg shadow-sm ring-1 ring-gray-950/10 dark:ring-white/20 dark:bg-gray-800 text-sm py-1.5 focus:ring-2 focus:ring-primary-600">
                        <option value="Semua">Semua Tahun</option>
                        @foreach($opsiRentang as $opsi)
                            <option value="{{ $opsi['value'] }}">{{ $opsi['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </x-filament::section>
    </div>

    {{-- 2. DIAGRAM BERSEBELAHAN DENGAN LABEL OTOMATIS --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 rounded-xl shadow-sm p-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-4">10 Industri Terbanyak</h2>
            <div style="height: 300px;">
                <canvas id="barChart"></canvas>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 rounded-xl shadow-sm p-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-4">Persentase Industri (%)</h2>
            <div style="height: 300px;">
                <canvas id="pieChart"></canvas>
            </div>
        </div>
    </div>

    {{-- 3. DETAIL DATA LIST CARD --}}
    <div class="mt-4 bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 rounded-xl shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-200 bg-gray-50/50 dark:bg-white/5">
            <h2 class="text-sm font-bold">Detail Data IKM Berdasarkan Industri</h2>
        </div>
        <div class="p-4 space-y-3">
            @foreach($stats as $stat)
                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-white/5 rounded-xl border border-gray-100 dark:border-white/10">
                    <div class="flex items-center gap-3">
                        <div @class([
                            'w-2 h-2 rounded-full',
                            'bg-green-500' => $stat['is_above_avg'],
                            'bg-amber-500' => !$stat['is_above_avg'],
                        ])></div>
                        <span class="text-sm font-semibold text-gray-700 dark:text-gray-300 uppercase">{{ $stat['label'] }}</span>
                    </div>
                    <div class="flex items-center gap-x-4">
                        <span class="text-xl font-black text-gray-950 dark:text-white">{{ $stat['count'] }}</span>
                        <x-filament::icon-button
                            icon="heroicon-m-magnifying-glass-plus"
                            color="primary"
                            tag="a"
                            href="{{ \App\Filament\Pages\DataJenisIndustriIkm::getUrl(['industri_id' => $stat['id'], 'tahun' => $filterTahun, 'kecamatan' => $filterKecamatan]) }}"
                        />
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- LOAD CHART JS --}}
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <script>
        var myBarChart, myPieChart;

        function initCharts() {
            // Ambil data lengkap dari PHP (semua industri)
            const allLabels = {!! json_encode($chartLabels) !!};
            const allDataValues = {!! json_encode($chartData) !!};
            const total = {{ $totalSemua ?: 1 }};

            Chart.register(ChartDataLabels);

            // --- BAR CHART: POTONG HANYA 10 TERBANYAK ---
            const barLabels = allLabels.slice(0, 10);
            const barData = allDataValues.slice(0, 10);

            if (myBarChart) myBarChart.destroy();
            myBarChart = new Chart(document.getElementById('barChart'), {
                type: 'bar',
                data: {
                    labels: barLabels,
                    datasets: [{ data: barData, backgroundColor: '#3b82f6', borderRadius: 4 }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true, maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        datalabels: { anchor: 'end', align: 'right', color: '#4b5563', font: { weight: 'bold', size: 10 } }
                    },
                    scales: {
                        x: { display: false },
                        y: { grid: { display: false }, ticks: { font: { size: 9 } } }
                    }
                }
            });

            // --- PIE CHART: GUNAKAN SELURUH DATA ---
            if (myPieChart) myPieChart.destroy();
            myPieChart = new Chart(document.getElementById('pieChart'), {
                type: 'pie',
                data: {
                    labels: allLabels, // Seluruh industri
                    datasets: [{
                        data: allDataValues, // Seluruh industri
                        backgroundColor: [
                            '#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6',
                            '#ec4899', '#06b6d4', '#f97316', '#14b8a6', '#6366f1',
                            '#94a3b8', '#475569', '#1e293b', '#f43f5e', '#84cc16'
                        ],
                        hoverOffset: 15
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: { boxWidth: 10, font: { size: 9 }, usePointStyle: true, padding: 8 }
                        },
                        datalabels: {
                            color: '#fff',
                            font: { weight: 'bold', size: 10 },
                            formatter: (value) => {
                                let percentage = ((value / total) * 100).toFixed(1);
                                // Hanya tampilkan angka jika > 2% agar tidak tumpang tindih
                                return percentage > 2 ? percentage + '%' : '';
                            }
                        }
                    }
                }
            });
        }

        document.addEventListener('DOMContentLoaded', () => initCharts());
        window.addEventListener('reinitChart', () => initCharts());
    </script>
    @endpush
</x-filament-panels::page>
