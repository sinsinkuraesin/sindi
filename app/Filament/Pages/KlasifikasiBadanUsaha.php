<?php

namespace App\Filament\Pages;

use App\Models\Ikm;
use App\Models\Industri;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class KlasifikasiBadanUsaha extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-briefcase';
    protected static ?string $navigationLabel = 'Data Klasifikasi Badan Usaha';
    protected static ?string $navigationGroup = 'Kelola Data Klasifikasi';
    protected static ?int $navigationSort = 4;
    protected static ?string $title = 'Data Klasifikasi Badan Usaha';
    protected static string $view = 'filament.pages.klasifikasi-badan-usaha';

    public $filterTahun = 'Semua';
    public $filterKecamatan = 'Semua Kecamatan';
    public $filterIndustri = 'Semua Industri';

    public function mount(): void
    {
        $this->filterTahun = request()->query('tahun', 'Semua');
        $this->filterKecamatan = request()->query('kecamatan', 'Semua Kecamatan');
        $this->filterIndustri = request()->query('industri', 'Semua Industri');
    }

    public function getViewData(): array
    {
        $listBadanUsaha = ['Perorangan', 'PT', 'CV'];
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

        // Filter Rentang Tahun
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

        // Filter Kecamatan
        if ($this->filterKecamatan !== 'Semua Kecamatan') {
            $queryBase->where('nama_kec', $this->filterKecamatan);
        }

        // Filter Industri
        if ($this->filterIndustri !== 'Semua Industri') {
            $queryBase->where('industri_id', $this->filterIndustri);
        }

        $totalSemua = (clone $queryBase)->whereIn('nama_usaha', $listBadanUsaha)->count();
        $rataRata = count($listBadanUsaha) > 0 ? $totalSemua / count($listBadanUsaha) : 0;

        foreach ($listBadanUsaha as $bu) {
            $jumlah = (clone $queryBase)->where('nama_usaha', $bu)->count();
            $stats[] = [
                'label' => $bu,
                'count' => $jumlah,
                'is_above_avg' => $jumlah >= $rataRata,
            ];
        }

        // Urutkan List Detail Berdasarkan Jumlah Terbanyak (Sesuai Permintaan)
        usort($stats, fn($a, $b) => $b['count'] <=> $a['count']);

        // Data untuk Chart mengikuti urutan stats
        $sortedStats = collect($stats);

        // --- LOGIKA CARD 2: TOTAL DATA TAHUN TERAKHIR ---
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
            'industriOptions' => Industri::pluck('nama_industri', 'id')->toArray(),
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
            'kecamatan' => $this->filterKecamatan,
            'industri' => $this->filterIndustri // Tambahkan ini
        ]));
    }
}
