<?php

namespace App\Filament\Pages;

use App\Models\Ikm;
use App\Models\Industri;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class KlasifikasiIndustri extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationLabel = 'Data Klasifikasi Jenis Industri';
    protected static ?string $navigationGroup = 'Kelola Data Klasifikasi';
    protected static ?int $navigationSort = 3;
    protected static ?string $title = 'Data Klasifikasi Jenis Industri';
    protected static string $view = 'filament.pages.klasifikasi-industri';

    public $filterTahun = 'Semua';
    public $filterKecamatan = 'Semua Kecamatan'; // Tambahan sesuai permintaan

    public function mount(): void
    {
        $this->filterTahun = request()->query('tahun', 'Semua');
        $this->filterKecamatan = request()->query('kecamatan', 'Semua Kecamatan');
    }

    public function getViewData(): array
    {
        $industris = Industri::all();
        $stats = [];

        // --- LOGIKA RENTANG TAHUN DINAMIS (IDENTIK WILAYAH) ---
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
        $rataRata = count($industris) > 0 ? round($totalSemua / count($industris)) : 0;

        foreach ($industris as $ind) {
            $jumlah = (clone $queryBase)->where('industri_id', $ind->id)->count();
            $stats[] = [
                'id' => $ind->id,
                'label' => $ind->nama_industri,
                'count' => $jumlah,
                'is_above_avg' => $jumlah >= $rataRata,
            ];
        }

        // Urutkan List Detail Berdasarkan Abjad A-Z (Sesuai Permintaan Wilayah)
        usort($stats, fn($a, $b) => strcmp($a['label'], $b['label']));

        // Urutkan Chart Berdasarkan Jumlah Terbanyak
        $sortedForChart = collect($stats)->sortByDesc('count');

        // --- LOGIKA CARD 2: DATA TAHUN TERAKHIR ---
        if (!$tahunTerakhir) {
            $maxData = Ikm::selectRaw('MAX(YEAR(tgl_input)) as tahun')->first();
            $tahunTerakhir = $maxData->tahun ?? date('Y');
        }
        $totalTahunTerakhir = Ikm::whereYear('tgl_input', $tahunTerakhir)->count();

        return [
            'stats' => $stats,
            'totalSemua' => $totalSemua,
            'totalTahunTerakhir' => $totalTahunTerakhir,
            'tahunTerakhirLabel' => $tahunTerakhir,
            'kecamatanOptions' => Ikm::distinct()->pluck('nama_kec', 'nama_kec')->toArray(),
            'opsiRentang' => $opsiRentang,
            'chartLabels' => $sortedForChart->pluck('label')->toArray(),
            'chartData' => $sortedForChart->pluck('count')->toArray(),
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
