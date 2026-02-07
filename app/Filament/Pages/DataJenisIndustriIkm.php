<?php

namespace App\Filament\Pages;

use App\Models\Ikm;
use App\Models\Industri;
use App\Exports\IkmExport;
use App\Filament\Resources\IkmResource;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Infolists\Infolist;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Forms;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Enums\FiltersLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class DataJenisIndustriIkm extends Page implements HasTable
{
    use InteractsWithTable;

    public ?int $industri_id = null;
    public ?string $kecamatan = null;
    public ?string $tahun = null;

    protected static string $view = 'filament.pages.data-jenis-industri-ikm';
    protected static bool $shouldRegisterNavigation = false;

    public function mount(): void
    {
        $this->industri_id = request()->query('industri_id');
        $this->kecamatan = request()->query('kecamatan');
        $this->tahun = request()->query('tahun');

        if (! $this->industri_id) {
            redirect()->to(KlasifikasiIndustri::getUrl());
        }
    }

    protected function getTableQueryStringIdentifier(): string
    {
        return 'data-industri';
    }

    public function getTitle(): string
    {
        $industri = Industri::find($this->industri_id);
        return "Data IKM Industri: " . ($industri->nama_industri ?? '');
    }

    public static function getDetilInfolistSchema(): array
    {
        return [
            \Filament\Infolists\Components\Section::make('Detail Data IKM')
                ->headerActions([
                    \Filament\Infolists\Components\Actions\Action::make('close')
                        ->label('')
                        ->icon('heroicon-m-x-mark')
                        ->color('gray')
                        ->extraAttributes(['x-on:click' => 'close()'])
                        ->action(fn ($livewire) => $livewire->dispatch('close-modal')),
                ])
                ->schema([
                    \Filament\Infolists\Components\Grid::make(4)->schema([
                        \Filament\Infolists\Components\TextEntry::make('tgl_input')->label('Tanggal Input Data')->date('d F Y')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('nm_pemilik')->label('Nama IKM/Pemilik')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('telp')
                        ->label('No. Telpon')
                        ->color('primary')
                        ->weight('bold')
                        ->icon('heroicon-m-phone')
                        ->default('-')
                        ->url(function ($record) {
                            // 1. Validasi awal
                            if (!$record->telp || $record->telp === '-') return null;

                            // 2. Bersihkan nomor & konversi 08 ke 62
                            $phoneNumber = preg_replace('/[^0-9]/', '', $record->telp);
                            if (str_starts_with($phoneNumber, '0')) {
                                $phoneNumber = '62' . substr($phoneNumber, 1);
                            }

                            // 3. Susun pesan SIINas (Gunakan double quote agar \n jalan)
                            $pesan = "Salam Hormat, Bapak/Ibu *" . ($record->nm_pemilik ?? '') . "*\n\n" .
                                    "Kami dari *Bidang Perindustrian DKUKMPP Kota Cirebon*. Apakah usaha/perusahaan *" . ($record->nm_perusahaan ?? '') . "* " .
                                    "milik Bapak/Ibu sudah melakukan registrasi dan laporan ke *SIINas*?\n\n" .
                                    "Jika belum, silakan klik link berikut untuk panduan :\n" .
                                    "https://linktr.ee/SIINasKotaCirebon";

                            return "https://wa.me/{$phoneNumber}?text=" . urlencode($pesan);
                        })
                        ->openUrlInNewTab(),

                        \Filament\Infolists\Components\TextEntry::make('email')->label('Email')->icon('heroicon-m-envelope')->color('primary')->copyable()->default('-'),
                    ]),
                    \Filament\Infolists\Components\Grid::make(4)->schema([
                        \Filament\Infolists\Components\TextEntry::make('nm_perusahaan')->label('Nama Merek/Perusahaan')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('nama_usaha')->label('Jenis Badan Usaha')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('alamatpm')->label('Alamat Domisili')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('alamatpr')->label('Alamat Usaha')->default('-'),
                    ]),
                    \Filament\Infolists\Components\Grid::make(4)->schema([
                        \Filament\Infolists\Components\TextEntry::make('nama_kec')->label('Kecamatan')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('produk')->label('Jenis Produk')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('industri.nama_industri')->label('Kategori Industri')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('skala')->label('Skala Usaha')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('jml_tk')->label('Tenaga Kerja')->suffix(' Orang')->default('-'),
                    ]),
                    \Filament\Infolists\Components\Section::make('No. Dokumen Pendukung')->compact()->schema([
                        \Filament\Infolists\Components\Grid::make(4)->schema([
                            \Filament\Infolists\Components\TextEntry::make('nib')->label('NIB')->copyable()->color('primary')->weight('bold')->default('-'),
                            \Filament\Infolists\Components\TextEntry::make('npwp')->label('NPWP')->default('-'),
                            \Filament\Infolists\Components\TextEntry::make('kbli')->label('KBLI')->default('-'),
                            \Filament\Infolists\Components\TextEntry::make('merk')->label('No Sertifikat Merek')->default('-'),
                            \Filament\Infolists\Components\TextEntry::make('halal')->label('Sertifikat Halal')->default('-'),
                            \Filament\Infolists\Components\TextEntry::make('sni')->label('Sertifikat SNI')->default('-'),
                            \Filament\Infolists\Components\TextEntry::make('sppirt')->label('Sertifikat SPP-IRT')->default('-'),
                        ]),
                    ]),
                ])
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                $query = Ikm::query()->where('industri_id', $this->industri_id);

                if ($this->kecamatan && $this->kecamatan !== 'Semua Kecamatan') {
                    $query->where('nama_kec', $this->kecamatan);
                }

                if ($this->tahun && $this->tahun !== 'Semua') {
                    if (str_contains($this->tahun, '-')) {
                        [$tahunAwal, $tahunAkhir] = explode('-', $this->tahun);
                        $query->whereRaw("YEAR(tgl_input) BETWEEN ? AND ?", [$tahunAwal, $tahunAkhir]);
                    } else {
                        $query->whereYear('tgl_input', $this->tahun);
                    }
                }

                return $query;
            })
            ->defaultSort('tgl_input', 'desc')
            ->defaultPaginationPageOption(10)
            ->paginated([10, 25, 50, 100])
            ->columns([
                Tables\Columns\TextColumn::make('No')
                    ->rowIndex()
                    ->label('No.'),

                Tables\Columns\TextColumn::make('tgl_input')
                    ->label('Tanggal Input')
                    ->date('d/m/Y')
                    ->sortable()
                    ->default('-'),

                Tables\Columns\TextColumn::make('nm_perusahaan')
                    ->label('Perusahaan')
                    ->sortable()
                    ->wrap()
                    ->width('180px')
                    ->default('-'),

                Tables\Columns\TextColumn::make('nm_pemilik')
                    ->label('Nama Pemilik')
                    ->sortable()
                    ->wrap()
                    ->width('180px')
                    ->default('-'),

                Tables\Columns\TextColumn::make('produk')
                    ->label('Jenis Produk')
                    ->sortable()
                    ->wrap()
                    ->default('-'),

                Tables\Columns\TextColumn::make('telp')
                    ->label('Telepon')
                    ->default('-')
                    ->color('primary')
                    ->weight('bold')
                    ->url(function ($record) {
                        // 1. Validasi awal
                        if (!$record->telp || $record->telp === '-') return null;

                        // 2. Bersihkan dan format nomor ke standar internasional (62)
                        $phoneNumber = preg_replace('/[^0-9]/', '', $record->telp);
                        if (str_starts_with($phoneNumber, '0')) {
                            $phoneNumber = '62' . substr($phoneNumber, 1);
                        }

                        // 3. Susun pesan SIINas (Gunakan double quote "" agar \n berfungsi)
                        $pesan = "Salam Hormat, Bapak/Ibu *" . ($record->nm_pemilik ?? '') . "*\n\n" .
                                "Kami dari *Bidang Perindustrian DKUKMPP Kota Cirebon*. Apakah usaha/perusahaan *" . ($record->nm_perusahaan ?? '') . "* " .
                                "milik Bapak/Ibu sudah melakukan registrasi dan laporan ke *SIINas*?\n\n" .
                                "Jika belum, silakan klik link berikut untuk panduan :\n" .
                                "https://linktr.ee/SIINasKotaCirebon";

                        // 4. Return link WA me
                        return "https://wa.me/{$phoneNumber}?text=" . urlencode($pesan);
                    })
                    ->openUrlInNewTab(),

                Tables\Columns\TextColumn::make('nib')
                    ->label('NIB')
                    ->color('primary')
                    ->weight('bold')
                    ->default('-')
                    ->copyable()
                    ->url('https://pemrosesan.oss.go.id/#/dashboard', true)
                    ->extraAttributes([
                        'onclick' => "window.open('https://pemrosesan.oss.go.id/#/dashboard', '_blank')",
                        'style' => 'cursor: pointer;',
                    ]),
            ])
            ->filters([
                Filter::make('pencarian_kategori')
                    ->form([
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\Select::make('kategori')
                                ->label('Pilih Kategori')
                                ->options([
                                    'nm_perusahaan' => 'Nama Perusahaan',
                                    'nm_pemilik' => 'Nama Pemilik',
                                    'alamatpm' => 'Alamat Domisili',
                                    'alamatpr' => 'Alamat Perusahaan',
                                    'nama_kec' => 'Kecamatan',
                                    'produk' => 'Jenis Produk',
                                    'nama_usaha' => 'Badan Usaha',
                                    'skala' => 'Skala Usaha',
                                    'nib' => 'NIB',
                                    'npwp' => 'NPWP',
                                    'kbli' => 'KBLI',
                                    'merk' => 'No Sertifikat Merek',
                                    'halal' => 'Sertifikat Halal',
                                    'sni' => 'Sertifikat SNI',
                                    'sppirt' => 'Sertifikat SPP-IRT',
                                ])
                                ->native(false)
                                ->live(),

                            Forms\Components\Select::make('status_data')
                                ->label('Status Data')
                                ->options([
                                    'semua' => 'Semua Data',
                                    'terisi' => 'Data Terisi',
                                    'kosong' => 'Data Kosong',
                                ])
                                ->default('semua')
                                ->native(false)
                                ->live(),

                            Forms\Components\Select::make('nama_usaha_pilih')
                                ->label('Pilih Badan Usaha')
                                ->options([
                                    'Perorangan' => 'Perorangan',
                                    'CV' => 'CV',
                                    'PT' => 'PT',
                                ])
                                ->native(false)->live()
                                ->visible(fn ($get) => $get('kategori') === 'nama_usaha' && in_array($get('status_data'), ['semua', 'terisi'])),

                            Forms\Components\Select::make('nama_kec_pilih')
                                ->label('Pilih Kecamatan')
                                ->options([
                                    'Harjamukti' => 'Harjamukti',
                                    'Kejaksan' => 'Kejaksan',
                                    'Kesambi' => 'Kesambi',
                                    'Lemahwungkuk' => 'Lemahwungkuk',
                                    'Pekalipan' => 'Pekalipan',
                                ])
                                ->native(false)->live()
                                ->visible(fn ($get) => $get('kategori') === 'nama_kec' && in_array($get('status_data'), ['semua', 'terisi'])),

                            Forms\Components\Select::make('skala_pilih')
                                ->label('Pilih Skala Usaha')
                                ->options([
                                    'Kecil' => 'Kecil',
                                    'Menengah' => 'Menengah',
                                    'Besar' => 'Besar',
                                ])
                                ->native(false)->live()
                                ->visible(fn ($get) => $get('kategori') === 'skala' && in_array($get('status_data'), ['semua', 'terisi'])),

                            Forms\Components\TextInput::make('kata_kunci')
                                ->label('Kata Kunci')
                                ->placeholder('Masukkan nomor atau nama...')
                                ->suffixIcon('heroicon-m-magnifying-glass')
                                ->visible(fn ($get) =>
                                    !in_array($get('kategori'), ['nama_usaha', 'skala', 'nama_kec']) &&
                                    $get('kategori') !== null &&
                                    in_array($get('status_data'), ['semua', 'terisi'])
                                ),
                        ]),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        // 1. Logika Kumulatif Tahun (Tetap Pertahankan)
                        if (isset($data['tahun']) && $data['tahun'] !== 'all') {
                            $tahunDipilih = $data['tahun'];
                            $query->where('tgl_input', '<=', "{$tahunDipilih}-12-31");
                        }

                        // Jika kategori tidak dipilih, jangan lanjutkan filter lainnya
                        if (!$data['kategori']) return $query;

                        $kolom = $data['kategori'];
                        $status = $data['status_data'] ?? 'semua';

                        // 2. PERBAIKAN LOGIKA STATUS DATA BERDASARKAN KATEGORI
                        // "Kosong" mencakup: null, string kosong, atau tanda strip "-"
                        if ($status === 'kosong') {
                            $query->where(function ($q) use ($kolom) {
                                $q->whereNull($kolom)
                                    ->orWhere($kolom, '')
                                    ->orWhere($kolom, '-');
                            });
                        }
                        // "Terisi" mencakup: tidak null, bukan string kosong, dan bukan tanda strip "-"
                        elseif ($status === 'terisi') {
                            $query->whereNotNull($kolom)
                                ->where($kolom, '!=', '')
                                ->where($kolom, '!=', '-');
                        }

                        // 3. PENCARIAN DINAMIS (Tetap Pertahankan)
                        return match ($kolom) {
                            'nama_kec'    => $query->when($data['nama_kec_pilih'] ?? null, fn ($q, $val) => $q->where('nama_kec', $val)),
                            'nama_usaha'  => $query->when($data['nama_usaha_pilih'] ?? null, fn ($q, $val) => $q->where('nama_usaha', $val)),
                            'skala'       => $query->when($data['skala_pilih'] ?? null, fn ($q, $val) => $q->where('skala', $val)),
                            default       => $query->when($data['kata_kunci'] ?? null, fn ($q, $key) => $q->where($kolom, 'like', "%{$key}%")),
                        };
                    }),
            ])
            ->filtersLayout(FiltersLayout::AboveContent) // Form muncul di atas tabel
            ->filtersFormColumns(1)
            ->persistFiltersInSession()
            ->filtersTriggerAction(
                fn (Tables\Actions\Action $action) => $action
                    ->button()
                    ->label('CARI')
                    ->color('primary')
            )
            ->headerActions([
                Tables\Actions\Action::make('total')
                    ->label(function ($livewire) {
                        $count = $livewire->getFilteredTableQuery()->count();
                        // Logika label dinamis rentang tahun
                        $periodeText = ($this->tahun && $this->tahun !== 'Semua')
                            ? "PERIODE " . str_replace('-', ' - ', $this->tahun)
                            : "KESELURUHAN";

                        return "TOTAL DATA {$periodeText}: {$count}";
                    })
                    ->color('gray')
                    ->extraAttributes(['class' => 'cursor-default'])
                    ->disabled(),

                Tables\Actions\Action::make('export_excel')
                    ->label('Export Data')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->color('primary')
                    ->form([
                        Forms\Components\Select::make('scope')
                            ->label('Pilih Jangkauan Export')
                            ->options([
                                'current_page' => 'Halaman Tampil Saja',
                                'all_pages' => 'Seluruh Halaman',
                            ])
                            ->default('all_pages')
                            ->required()
                            ->native(false),
                    ])
                    ->modalHeading('Konfirmasi Ekspor Data')
                    ->modalSubmitActionLabel('Unduh Excel')
                    ->action(function (array $data, $livewire) {
                        $query = $livewire->getFilteredTableQuery();
                        $sortColumn = $livewire->getTableSortColumn() ?? 'tgl_input';
                        $sortDirection = $livewire->getTableSortDirection() ?? 'desc';
                        $query->orderBy($sortColumn, $sortDirection);

                        $exportData = $data['scope'] === 'current_page' ? $livewire->getTableRecords() : $query->get();
                        return Excel::download(new IkmExport($exportData), "data-industri.xlsx");
                    }),
            ])
            ->actions([
                // Di dalam Actions Table
                Tables\Actions\ViewAction::make()
                    ->label('')
                    ->tooltip('Lihat Detail')
                    ->modalHeading(false)
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false)
                    ->modalWidth('5xl')
                    ->infolist(fn (Infolist $infolist) => $infolist->schema(static::getDetilInfolistSchema())),
                Tables\Actions\Action::make('edit')
                    ->label('')
                    ->icon('heroicon-m-pencil-square')
                    ->color('warning')
                    ->tooltip('Edit Data')
                    ->url(function ($record) {
                        // Perbaikan URL return_to agar tidak kena error MethodNotAllowed
                        return route('filament.admin.pages.edit-ikm-industri', [
                            'id' => $record->id,
                            'return_to' => url()->current() . '?' . http_build_query(request()->query()),
                        ]);
                    }),

                Tables\Actions\DeleteAction::make()
                    ->label('')
                    ->tooltip('Hapus Data')
                    ->modalHeading(fn ($record) => "Hapus data {$record->nm_pemilik}?")
                    ->successNotificationTitle(fn ($record) => "Data milik {$record->nm_pemilik} berhasil dihapus"),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('Hapus data terpilih'),

                    Tables\Actions\BulkAction::make('export_selected')
                        ->label('Export Baris Terpilih')
                        ->icon('heroicon-m-check-badge')
                        ->color('success')
                        ->action(fn (Collection $records) => Excel::download(new IkmExport($records), 'data-ikm-terpilih.xlsx')),
                ])->label('Tindakan'),
            ]);
    }
}
