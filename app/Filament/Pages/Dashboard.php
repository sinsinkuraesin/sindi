<?php

namespace App\Filament\Pages;

use App\Models\Ikm;
use App\Models\Industri;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class Dashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    protected static ?string $navigationLabel = 'Beranda Utama';
    protected static ?string $title = 'Dashboard';
    protected static string $view = 'filament.pages.dashboard';

    public $filterTahun = 'Semua';
    public $filterKecamatan = 'Semua';
    public $filterJenisIndustri = 'Semua';
    public $filterBadanUsaha = 'Semua';
    public $filterSkalaUsaha = 'Semua';

    public function mount(): void
    {
        // Tangkap filter dari URL agar state terjaga saat refresh
        $this->filterTahun = request()->query('tahun', 'Semua');
        $this->filterKecamatan = request()->query('kecamatan', 'Semua');
        $this->filterJenisIndustri = request()->query('industri', 'Semua');
        $this->filterBadanUsaha = request()->query('usaha', 'Semua');
        $this->filterSkalaUsaha = request()->query('skala', 'Semua');
    }

    public function getViewData(): array
    {
        $tahunMin = Ikm::selectRaw('MIN(YEAR(tgl_input)) as tahun')->first()->tahun;
        $tahunMax = Ikm::selectRaw('MAX(YEAR(tgl_input)) as tahun')->first()->tahun;

        $opsiTahun = [];
        if ($tahunMin && $tahunMax) {
            $opsiTahun[] = ['value' => (string)$tahunMin, 'label' => (string)$tahunMin];
            for ($i = $tahunMin + 1; $i <= $tahunMax; $i++) {
                $opsiTahun[] = ['value' => $tahunMin . '-' . $i, 'label' => $tahunMin . ' - ' . $i];
            }
        }

        // --- QUERY UTAMA DENGAN FILTER ---
        $query = Ikm::query();
        if ($this->filterTahun !== 'Semua') {
            if (str_contains($this->filterTahun, '-')) {
                [$awal, $akhir] = explode('-', $this->filterTahun);
                $query->whereRaw("YEAR(tgl_input) BETWEEN ? AND ?", [$awal, $akhir]);
            } else {
                $query->whereYear('tgl_input', $this->filterTahun);
            }
        }
        if ($this->filterKecamatan !== 'Semua') $query->where('nama_kec', $this->filterKecamatan);
        if ($this->filterJenisIndustri !== 'Semua') $query->where('industri_id', $this->filterJenisIndustri);
        if ($this->filterBadanUsaha !== 'Semua') $query->where('nama_usaha', $this->filterBadanUsaha);
        if ($this->filterSkalaUsaha !== 'Semua') $query->where('skala', $this->filterSkalaUsaha);

        // --- DATA DIAGRAM (SINKRON) ---
        $chartKec = (clone $query)->select('nama_kec', DB::raw('count(*) as total'))->groupBy('nama_kec')->get();
        $chartInd = (clone $query)->join('industris', 'ikms.industri_id', '=', 'industris.id')
            ->select('industris.nama_industri as label', DB::raw('count(*) as total'))
            ->groupBy('industris.nama_industri')->orderBy('total', 'desc')->take(10)->get();
        $chartBU = (clone $query)->select('nama_usaha', DB::raw('count(*) as total'))->groupBy('nama_usaha')->get();
        $chartSkala = (clone $query)->select('skala', DB::raw('count(*) as total'))->groupBy('skala')->get();

        $tahunTarget = str_contains($this->filterTahun, '-') ? explode('-', $this->filterTahun)[1] : ($this->filterTahun === 'Semua' ? $tahunMax : $this->filterTahun);


        // -- Tabel Dominasi
        $kecamatans = ['Harjamukti', 'Kesambi', 'Kejaksan', 'Lemahwungkuk', 'Pekalipan'];
        $tabelDominasi = [];

        foreach ($kecamatans as $kec) {
            // Clone query dasar agar filter (Tahun, Industri, dll) tetap berpengaruh
            $baseKecQuery = (clone $query)->where('nama_kec', $kec);

            // Cari Industri Dominan
            $industriDominan = (clone $baseKecQuery)
                ->join('industris', 'ikms.industri_id', '=', 'industris.id')
                ->select('industris.nama_industri', DB::raw('count(*) as total'))
                ->groupBy('industris.nama_industri')
                ->orderBy('total', 'desc')
                ->first();

            // Cari Badan Usaha Dominan
            $buDominan = (clone $baseKecQuery)
                ->select('nama_usaha', DB::raw('count(*) as total'))
                ->groupBy('nama_usaha')
                ->orderBy('total', 'desc')
                ->first();

            // Cari Skala Dominan
            $skalaDominan = (clone $baseKecQuery)
                ->select('skala', DB::raw('count(*) as total'))
                ->groupBy('skala')
                ->orderBy('total', 'desc')
                ->first();

            $tabelDominasi[] = [
                'kecamatan' => $kec,
                'industri' => $industriDominan->nama_industri ?? '-',
                'badan_usaha' => $buDominan->nama_usaha ?? '-',
                'skala' => $skalaDominan->skala ?? '-',
                'jumlah' => $industriDominan->total ?? 0, // Jumlah IKM Dominan
            ];
        }
        return [
            'opsiTahun' => array_reverse($opsiTahun),
            'opsiKecamatan' => Ikm::distinct()->pluck('nama_kec'),
            'opsiIndustri' => Industri::all(),
            'totalIkm' => (clone $query)->count(),
            'totalTerbaru' => Ikm::whereYear('tgl_input', $tahunTarget)->count(),
            'tahunTerbaruLabel' => $tahunTarget,
            'labelPeriode' => str_replace('-', ' - ', $this->filterTahun),
            'jmlKec' => (clone $query)->distinct()->count('nama_kec'),
            'jmlInd' => (clone $query)->distinct()->count('industri_id'),
            // Data Chart
            'dataKec' => ['labels' => $chartKec->pluck('nama_kec'), 'data' => $chartKec->pluck('total')],
            'dataInd' => ['labels' => $chartInd->pluck('label'), 'data' => $chartInd->pluck('total')],
            'dataBU' => ['labels' => $chartBU->pluck('nama_usaha'), 'data' => $chartBU->pluck('total')],
            'dataSkala' => ['labels' => $chartSkala->pluck('skala'), 'data' => $chartSkala->pluck('total')],
            //Tabel Dominasi
            'tabelDominasi' => $tabelDominasi,
        ];
    }

    public function updated($propertyName)
    {
        $this->dispatch('reinitChart');
        return redirect()->to(static::getUrl([
            'tahun' => $this->filterTahun,
            'kecamatan' => $this->filterKecamatan,
            'industri' => $this->filterJenisIndustri,
            'usaha' => $this->filterBadanUsaha,
            'skala' => $this->filterSkalaUsaha,
        ]));
    }
}
