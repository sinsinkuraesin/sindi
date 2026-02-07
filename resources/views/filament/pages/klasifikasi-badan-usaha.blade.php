<x-filament-panels::page>
    {{-- BARIS ATAS: TIGA CARD SEJAJAR PRESISI --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">

        {{-- CARD 1: TOTAL IKM SESUAI FILTER --}}
        <x-filament::section class="h-full flex items-center">
            <div class="flex items-center gap-4">
                <div class="p-3 bg-primary-100 dark:bg-primary-900/50 rounded-lg text-primary-600">
                    <x-filament::icon icon="heroicon-o-building-office-2" class="w-8 h-8" />
                </div>
                <div>
                    <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider leading-none">
                        TOTAL IKM {{ $filterTahun == 'Semua' ? 'KESELURUHAN' : 'PERIODE ' . $filterTahun }}
                    </p>
                    <h2 class="text-3xl font-semibold text-gray-800 dark:text-white leading-tight mt-1">
                        {{ number_format($totalSemua, 0, ',', '.') }}
                    </h2>
                </div>
            </div>
        </x-filament::section>

        {{-- CARD 2: UPDATE DATA TAHUN TERAKHIR --}}
        <x-filament::section class="h-full flex items-center">
            <div class="flex items-center gap-4">
                <div class="p-3 bg-primary-100 dark:bg-primary-900/50 rounded-lg text-primary-600">
                    <x-filament::icon icon="heroicon-o-building-office-2" class="w-8 h-8" />
                </div>
                <div>
                    <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider leading-none">Total IKM</p>
                    <div class="flex items-baseline gap-2 mt-1">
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

        {{-- CARD 3: GRUP FILTER (KECAMATAN, INDUSTRI, TAHUN) --}}
        <x-filament::section class="h-full">
            <div class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-semibold text-gray-500 uppercase tracking-widest mb-1">Kecamatan</label>
                        <select wire:model.live="filterKecamatan" class="w-full border-none rounded-lg shadow-sm ring-1 ring-gray-950/10 dark:ring-white/20 dark:bg-gray-800 text-[11px] py-1 focus:ring-2 focus:ring-primary-600 transition">
                            <option value="Semua Kecamatan">Semua</option>
                            @foreach($kecamatanOptions as $kec)
                                <option value="{{ $kec }}">{{ $kec }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-gray-500 uppercase tracking-widest mb-1">Rentang Tahun</label>
                        <select wire:model.live="filterTahun" class="w-full border-none rounded-lg shadow-sm ring-1 ring-gray-950/10 dark:ring-white/20 dark:bg-gray-800 text-[11px] py-1 focus:ring-2 focus:ring-primary-600 transition">
                            <option value="Semua">Semua</option>
                            @foreach($opsiRentang as $opsi)
                                <option value="{{ $opsi['value'] }}">{{ $opsi['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-semibold text-gray-500 uppercase tracking-widest mb-1">Jenis Industri</label>
                    <select wire:model.live="filterIndustri" class="w-full border-none rounded-lg shadow-sm ring-1 ring-gray-950/10 dark:ring-white/20 dark:bg-gray-800 text-[11px] py-1 focus:ring-2 focus:ring-primary-600 transition">
                        <option value="Semua Industri">Semua Industri</option>
                        @foreach($industriOptions as $id => $nama)
                            <option value="{{ $id }}">{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </x-filament::section>
    </div>

    {{-- 2. DIAGRAM BERSEBELAHAN --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
        {{-- BAR CHART --}}
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 rounded-xl shadow-sm p-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-4">Perbandingan Badan Usaha (Jumlah IKM)</h2>
            <div style="height: 300px;">
                <canvas id="buBarChart"></canvas>
            </div>
        </div>

        {{-- PIE CHART --}}
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 rounded-xl shadow-sm p-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-4">Persentase Badan Usaha (%)</h2>
            <div style="height: 300px;">
                <canvas id="buPieChart"></canvas>
            </div>
        </div>
    </div>

    {{-- 3. DETAIL DATA LIST CARD (UKURAN TEKS DISAMAKAN DENGAN INDUSTRI) --}}
    <div class="mt-4 bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 rounded-xl shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-200 bg-gray-50/50 dark:bg-white/5">
            <h2 class="text-sm font-bold">Detail Data IKM Berdasarkan Badan Usaha</h2>
        </div>
        <div class="p-4 space-y-3">
            @foreach($stats as $stat)
                {{-- Padding p-4 dan font text-sm/text-xl agar identik dengan menu Industri --}}
                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-white/5 rounded-xl border border-gray-100 dark:border-white/10">
                    <div class="flex items-center gap-3">
                        <div @class([
                            'w-2 h-2 rounded-full',
                            'bg-green-500 shadow-sm' => $stat['is_above_avg'],
                            'bg-amber-500 shadow-sm' => !$stat['is_above_avg'],
                        ])></div>
                        <span class="text-sm font-semibold text-gray-700 dark:text-gray-300 uppercase leading-none">{{ $stat['label'] }}</span>
                    </div>
                    <div class="flex items-center gap-x-4">
                        <span class="text-xl font-black text-gray-950 dark:text-white leading-none">{{ $stat['count'] }}</span>
                        <x-filament::icon-button
                            icon="heroicon-m-magnifying-glass-plus"
                            color="primary"
                            tag="a"
                            href="{{ \App\Filament\Pages\DataBadanUsahaIkm::getUrl(['badan_usaha' => $stat['label'], 'tahun' => $filterTahun, 'kecamatan' => $filterKecamatan, 'industri' => $filterIndustri]) }}"
                        />
                    </div>
                </div>
            @endforeach
        </div>
    </div>

   {{-- CHART SCRIPT --}}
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

            // 1. BAR CHART (Horizontal)
            const barCtx = document.getElementById('buBarChart');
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
                        responsive: true, maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            datalabels: { anchor: 'end', align: 'right', color: '#4b5563', font: { weight: 'bold' } }
                        },
                        scales: {
                            x: { display: false },
                            y: { grid: { display: false }, ticks: { font: { size: 11 } } }
                        }
                    }
                });
            }

            // 2. PIE CHART
            const pieCtx = document.getElementById('buPieChart');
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
                                position: 'bottom',
                                labels: { usePointStyle: true, padding: 15, font: { size: 10 } }
                            },
                            datalabels: {
                                color: '#fff',
                                font: { weight: 'bold', size: 11 },
                                formatter: (value) => {
                                    // Hanya menghitung dan menampilkan persentase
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

        document.addEventListener('DOMContentLoaded', () => initCharts());
        window.addEventListener('reinitChart', () => initCharts());
        document.addEventListener('livewire:navigated', () => initCharts());
    </script>
    @endpush
</x-filament-panels::page>
