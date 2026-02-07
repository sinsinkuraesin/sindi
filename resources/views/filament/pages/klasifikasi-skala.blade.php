<x-filament-panels::page>
    {{-- BARIS ATAS: TIGA CARD SEJAJAR --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">

        {{-- CARD 1: TOTAL IKM --}}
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

        {{-- CARD 3: FILTER GRUP --}}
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

    {{-- 2. DIAGRAM --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 rounded-xl shadow-sm p-4 text-left">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-4">Perbandingan Skala Usaha</h2>
            <div style="height: 300px;">
                <canvas id="skalaBarChart"></canvas>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 rounded-xl shadow-sm p-4 text-left">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-4">Persentase Skala (%)</h2>
            <div style="height: 300px;">
                <canvas id="skalaPieChart"></canvas>
            </div>
        </div>
    </div>

    {{-- 3. DETAIL LIST --}}
    <div class="mt-4 bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 rounded-xl shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-200 bg-gray-50/50 dark:bg-white/5 font-bold uppercase text-sm">Detail Data IKM Berdasarkan Skala</div>
        <div class="p-4 space-y-3">
            @foreach($stats as $stat)
                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-white/5 rounded-xl border border-gray-100 dark:border-white/10">
                    <span class="text-sm font-semibold uppercase">{{ $stat['label'] }}</span>
                    <div class="flex items-center gap-x-4">
                        <span class="text-xl font-black">{{ $stat['count'] }}</span>
                        <x-filament::icon-button
                            icon="heroicon-m-magnifying-glass-plus"
                            color="primary"
                            tag="a"
                            href="{{ \App\Filament\Pages\DataSkalaIkm::getUrl(['skala' => $stat['label'], 'tahun' => $filterTahun, 'kecamatan' => $filterKecamatan]) }}"
                        />
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <script>
        var myBarChart, myPieChart;
        function initCharts() {
            Chart.register(ChartDataLabels);
            const labels = @json($chartLabels);
            const dataValues = @json($chartData);
            const total = {{ $totalSemua ?: 1 }};

            // Bar Chart
            const barCtx = document.getElementById('skalaBarChart');
            if (myBarChart) myBarChart.destroy();
            myBarChart = new Chart(barCtx, {
                type: 'bar',
                data: { labels: labels, datasets: [{ data: dataValues, backgroundColor: '#3b82f6', borderRadius: 4 }] },
                options: {
                    indexAxis: 'y',
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false }, datalabels: { anchor: 'end', align: 'right', color: '#4b5563', font: { weight: 'bold' } } },
                    scales: { x: { display: false }, y: { grid: { display: false }, ticks: { font: { size: 11 } } } }
                }
            });

            // Pie Chart
            const pieCtx = document.getElementById('skalaPieChart');
            if (myPieChart) myPieChart.destroy();
            myPieChart = new Chart(pieCtx, {
                type: 'pie',
                data: { labels: labels, datasets: [{ data: dataValues, backgroundColor: ['#3b82f6', '#10b981', '#f59e0b'] }] },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, padding: 15, font: { size: 10 } } },
                        datalabels: {
                            color: '#fff', font: { weight: 'bold', size: 12 },
                            formatter: (value) => (value * 100 / total).toFixed(1) + "%"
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
