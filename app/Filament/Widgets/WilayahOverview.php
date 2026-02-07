<?php

namespace App\Filament\Widgets;

use App\Models\Ikm;
use App\Filament\Resources\IkmResource;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WilayahOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $kecamatans = ['Harjamukti', 'Kesambi', 'Pekalipan', 'Lemahwungkuk', 'Kejaksan'];
        $stats = [];

        foreach ($kecamatans as $kec) {
            $count = Ikm::where('nama_kec', $kec)->count();
            $stats[] = Stat::make("Kec. $kec", $count . ' IKM')
                ->description('Klik untuk detail wilayah')
                ->color('primary')
                ->url(url("/admin/data-wilayah-ikm?kecamatan=" . urlencode($kec)));
        }

        return $stats;
    }
}
