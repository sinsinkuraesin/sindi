<?php

namespace App\Filament\Pages;

use App\Models\Ikm;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class KlasifikasiSkala extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationLabel = 'Data Klasifikasi Skala Usaha';
    protected static ?string $navigationGroup = 'Kelola Data Klasifikasi';
    protected static ?int $navigationSort = 5;
    protected static ?string $title = 'Data Klasifikasi Skala Usaha';
    protected static string $view = 'filament.pages.klasifikasi-skala';

    public $filterTahun = 'Semua';
    public $filterKecamatan = 'Semua Kecamatan';

    public function mount(): void
    {
        $this->filterTahun = request()->query('tahun', 'Semua');
        $this->filterKecamatan = request()->query('kecamatan', 'Semua Kecamatan');
    }

    public function getViewData(): array
    {
        $skalaOptions = ['Kecil', 'Menengah', 'Besar'];
        $stats = [];

        // --- LOGIKA RENTANG TAHUN DINAMIS ---
        $tahunMin = Ikm::selectRaw('MIN(YEAR(tgl_input)) as tahun')->first()->tahun;
        $tahunMax = Ikm::selectRaw('MAX(YEAR(tgl_input)) as tahun')->first()->tahun;

        $opsiRentang = [];
        if ($tahunMin && $tahunMax) {
            $opsiRentang[] = ['value' => (string)$tahunMin, 'label' => (string)$tahunMin];
            for ($i = $tahunMin + 1; $i <= $tahunMax; $i++) {
                $opsiRentang[] = [
                    'value' => $tahunMin . '-' . $i,
                    'label' => $tahunMin . ' - ' . $i
                ];
            }
        }

        $queryBase = Ikm::query();
        $tahunTerakhir = null;

        if ($this->filterTahun !== 'Semua') {
            if (str_contains($this->filterTahun, '-')) {
                [$tahunAwal, $tahunAkhir] = explode('-', $this->filterTahun);
                $queryBase->whereRaw("YEAR(tgl_input) BETWEEN ? AND ?", [$tahunAwal, $tahunAkhir]);
                $tahunTerakhir = $tahunAkhir;
            } else {
                $queryBase->whereYear('tgl_input', $this->filterTahun);
                $tahunTerakhir = $this->filterTahun;
            }
        }

        if ($this->filterKecamatan !== 'Semua Kecamatan') {
            $queryBase->where('nama_kec', $this->filterKecamatan);
        }

        $totalSemua = (clone $queryBase)->count();
        $rataRata = count($skalaOptions) > 0 ? round($totalSemua / count($skalaOptions)) : 0;

        foreach ($skalaOptions as $skala) {
            $jumlah = (clone $queryBase)->where('skala', $skala)->count();
            $stats[] = [
                'label' => $skala,
                'count' => $jumlah,
                'is_above_avg' => $jumlah >= $rataRata,
            ];
        }

        // Urutkan List Berdasarkan Abjad (Besar, Kecil, Menengah)
        usort($stats, function($a, $b) {
            return $b['count'] <=> $a['count']; // Mengurutkan dari besar ke kecil
        });

        // Karena List Detail sudah urut terbanyak, Chart tinggal mengikuti saja
        $sortedStats = collect($stats);

        // --- LOGIKA CARD 2: TOTAL DATA TAHUN TERAKHIR ---
        if (!$tahunTerakhir) {
            $maxData = Ikm::selectRaw('MAX(YEAR(tgl_input)) as tahun')->first();
            $tahunTerakhir = $maxData->tahun ?? date('Y');
        }
        $totalTahunTerakhir = Ikm::whereYear('tgl_input', $tahunTerakhir)->count();

        return [
            'stats' => $stats, // Sekarang list di bawah akan tampil dari yang paling banyak datanya
            'totalSemua' => $totalSemua,
            'totalTahunTerakhir' => $totalTahunTerakhir,
            'tahunTerakhirLabel' => $tahunTerakhir,
            'kecamatanOptions' => Ikm::distinct()->pluck('nama_kec', 'nama_kec')->toArray(),
            'opsiRentang' => $opsiRentang,
            'chartLabels' => $sortedStats->pluck('label')->toArray(),
            'chartData' => $sortedStats->pluck('count')->toArray(),
            'totalDataForPie' => $totalSemua ?: 1,
        ];
    }

    public function updated($propertyName)
    {
        $this->dispatch('reinitChart');
        return redirect()->to(static::getUrl([
            'tahun' => $this->filterTahun,
            'kecamatan' => $this->filterKecamatan
        ]));
    }
}
