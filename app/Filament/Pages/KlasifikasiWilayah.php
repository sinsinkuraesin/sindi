<?php

namespace App\Filament\Pages;

use App\Models\Ikm;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class KlasifikasiWilayah extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-map';
    protected static ?string $navigationLabel = 'Data Klasifikasi Wilayah';
    protected static ?string $navigationGroup = 'Kelola Data Klasifikasi';
    protected static ?int $navigationSort = 2;
    protected static ?string $title = 'Data Klasifikasi Wilayah';
    protected static string $view = 'filament.pages.klasifikasi-wilayah';

    public $filterTahun = 'Semua';

    public function mount(): void
    {
        $this->filterTahun = request()->query('tahun', 'Semua');
    }

    public function getViewData(): array
    {
        $kecamtansDefault = ['Harjamukti', 'Kesambi', 'Pekalipan', 'Lemahwungkuk', 'Kejaksan'];
        $stats = [];
        $chartDataRaw = [];

        // --- LOGIKA RENTANG TAHUN (Sama seperti sebelumnya) ---
        $tahunMin = Ikm::selectRaw('MIN(YEAR(tgl_input)) as tahun')->first()->tahun;
        $tahunMax = Ikm::selectRaw('MAX(YEAR(tgl_input)) as tahun')->first()->tahun;
        $opsiRentang = [];
        if ($tahunMin && $tahunMax) {
            $opsiRentang[] = ['value' => (string)$tahunMin, 'label' => (string)$tahunMin];
            for ($i = $tahunMin + 1; $i <= $tahunMax; $i++) {
                $opsiRentang[] = ['value' => $tahunMin . '-' . $i, 'label' => $tahunMin . ' - ' . $i];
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

        $totalSemua = (clone $queryBase)->count();
        $rataRata = $totalSemua > 0 ? round($totalSemua / count($kecamtansDefault)) : 0;

        // Ambil data mentah untuk diproses
        foreach ($kecamtansDefault as $kec) {
            $jumlah = (clone $queryBase)->where('nama_kec', $kec)->count();

            // Simpan untuk List Data (Akan diurutkan Abjad)
            $stats[] = [
                'label' => $kec,
                'count' => $jumlah,
                'is_above_avg' => $jumlah >= $rataRata,
            ];

            // Simpan untuk Chart (Akan diurutkan Terbanyak)
            $chartDataRaw[$kec] = $jumlah;
        }

        // --- PROSES URUTAN LIST DATA (Berdasarkan Abjad A-Z) ---
        usort($stats, function($a, $b) {
            return strcmp($a['label'], $b['label']);
        });

        // --- PROSES URUTAN CHART (Berdasarkan Jumlah Terbanyak) ---
        arsort($chartDataRaw); // Mengurutkan value dari terbesar ke terkecil (descending)

        $chartLabels = [];
        $chartData = [];
        foreach ($chartDataRaw as $nama => $nilai) {
            $chartLabels[] = "Kec. " . $nama;
            $chartData[] = $nilai;
        }

        // --- DATA CARD 2 (Sama seperti sebelumnya) ---
        if (!$tahunTerakhir) {
            $maxData = Ikm::selectRaw('MAX(YEAR(tgl_input)) as tahun')->first();
            $tahunTerakhir = $maxData->tahun ?? date('Y');
        }
        $totalTahunTerakhir = Ikm::whereYear('tgl_input', $tahunTerakhir)->count();

        return [
            'stats' => $stats, // Sudah urut Abjad
            'totalSemua' => $totalSemua,
            'totalTahunTerakhir' => $totalTahunTerakhir,
            'tahunTerakhirLabel' => $tahunTerakhir,
            'chartLabels' => $chartLabels, // Sudah urut Terbanyak
            'chartData' => $chartData,     // Sudah urut Terbanyak
            'opsiRentang' => $opsiRentang,
            'totalDataForPie' => $totalSemua ?: 1,
        ];
    }

    public function updatedFilterTahun($value)
    {
        $this->dispatch('reinitChart');
        return redirect()->to(static::getUrl(['tahun' => $value]));
    }
}
