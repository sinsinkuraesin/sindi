<?php

namespace App\Filament\Pages;

use App\Models\Ikm;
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

class DataWilayahIkm extends Page implements HasTable
{
    use InteractsWithTable;

    public ?string $kecamatan = null;
    public ?string $tahun = null;

    protected static string $view = 'filament.pages.data-wilayah-ikm';

    protected static bool $shouldRegisterNavigation = false;

    public function mount(): void
    {
        $this->kecamatan = request()->query('kecamatan');
        $this->tahun = request()->query('tahun');

        if (! $this->kecamatan) {
            redirect()->to(KlasifikasiWilayah::getUrl());
        }
    }

    protected function getTableQueryStringIdentifier(): string
    {
        return 'data-wilayah';
    }

    public function getTitle(): string
    {
        return "Data IKM Kecamatan: " . ($this->kecamatan ?? '');
    }

    /**
     * Skema Infolist Mandiri (Tanpa tombol Edit/Hapus)
     */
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
                    // BAGIAN 1: IDENTITAS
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

                    // BAGIAN 2: ALAMAT & USAHA
                    \Filament\Infolists\Components\Grid::make(4)->schema([
                        \Filament\Infolists\Components\TextEntry::make('nm_perusahaan')->label('Nama Merek/Perusahaan')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('nama_usaha')->label('Jenis Badan Usaha')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('alamatpm')->label('Alamat Domisili')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('alamatpr')->label('Alamat Usaha')->default('-'),
                    ]),

                    // BAGIAN 3: KATEGORI & SKALA
                    \Filament\Infolists\Components\Grid::make(4)->schema([
                        \Filament\Infolists\Components\TextEntry::make('nama_kec')->label('Kecamatan')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('produk')->label('Jenis Produk')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('industri.nama_industri')->label('Kategori Industri')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('skala')->label('Skala Usaha')->default('-'),
                        \Filament\Infolists\Components\TextEntry::make('jml_tk')->label('Tenaga Kerja')->suffix(' Orang')->default('-'),
                    ]),

                    // BAGIAN 4: DOKUMEN PENDUKUNG
                    \Filament\Infolists\Components\Section::make('No. Dokumen Pendukung')
                        ->schema([
                            \Filament\Infolists\Components\Grid::make(4)->schema([
                                \Filament\Infolists\Components\TextEntry::make('nib')->label('NIB')->copyable()->color('primary')->weight('bold')->default('-'),
                                \Filament\Infolists\Components\TextEntry::make('npwp')->label('NPWP')->default('-'),
                                \Filament\Infolists\Components\TextEntry::make('kbli')->label('KBLI')->default('-'),
                                \Filament\Infolists\Components\TextEntry::make('merk')->label('No Sertifikat Merek')->default('-'),
                                \Filament\Infolists\Components\TextEntry::make('halal')->label('Sertifikat Halal')->default('-'),
                                \Filament\Infolists\Components\TextEntry::make('sni')->label('Sertifikat SNI')->default('-'),
                                \Filament\Infolists\Components\TextEntry::make('sppirt')->label('Sertifikat SPP-IRT')->default('-'),
                            ]),
                        ])->compact(),
                ])
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                $query = Ikm::query()->where('nama_kec', $this->kecamatan);

                if ($this->tahun && $this->tahun !== 'Semua') {
                    // LOGIKA UNTUK HANDLE RENTANG (CONTOH: 2024-2025)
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
            ->paginated([10, 25, 50, 100, 200, 300, 500])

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

                Tables\Columns\TextColumn::make('alamatpm')
                    ->label('Alamat Domisili')
                    ->wrap()
                    ->default('-'),

                Tables\Columns\TextColumn::make('alamatpr')
                    ->label('Alamat Perusahaan')
                    ->wrap()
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
                                    'produk' => 'Jenis Produk',
                                    'industri_id' => 'Jenis Industri',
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

                            Forms\Components\Select::make('industri_id_pilih')
                                ->label('Pilih Jenis Industri')
                                ->placeholder('Pilih salah satu...')
                                ->options(\App\Models\Industri::pluck('nama_industri', 'id'))
                                ->native(false)
                                ->searchable()
                                ->live()
                                ->visible(fn ($get) =>
                                    $get('kategori') === 'industri_id' &&
                                    in_array($get('status_data'), ['semua', 'terisi'])
                                ),

                            Forms\Components\Select::make('nama_usaha_pilih')
                                ->label('Pilih Badan Usaha')
                                ->options([
                                    'Perorangan' => 'Perorangan',
                                    'CV' => 'CV',
                                    'PT' => 'PT',
                                ])
                                ->native(false)->live()
                                ->visible(fn ($get) => $get('kategori') === 'nama_usaha' && in_array($get('status_data'), ['semua', 'terisi'])),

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
                                    !in_array($get('kategori'), ['industri_id', 'nama_usaha', 'skala']) &&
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
                            'industri_id' => $query->when($data['industri_id_pilih'] ?? null, fn ($q, $id) => $q->where('industri_id', $id)),
                            'nama_usaha'  => $query->when($data['nama_usaha_pilih'] ?? null, fn ($q, $val) => $q->where('nama_usaha', $val)),
                            'skala'       => $query->when($data['skala_pilih'] ?? null, fn ($q, $val) => $q->where('skala', $val)),
                            default       => $query->when($data['kata_kunci'] ?? null, fn ($q, $key) => $q->where($kolom, 'like', "%{$key}%")),
                        };
                    }),
            ])
            ->filtersLayout(FiltersLayout::AboveContent) // Form muncul di atas tabel
            ->filtersFormColumns(1)
            ->persistFiltersInSession() // Agar hasil cari tidak hilang saat refresh
            ->filtersTriggerAction(
                fn (Tables\Actions\Action $action) => $action
                    ->button()
                    ->label('CARI')
                    ->color('primary')
            )
            ->headerActions([
                Tables\Actions\Action::make('total')
                    ->label(function ($livewire) {
                        // Mengambil jumlah data yang sudah terfilter
                        $count = $livewire->getFilteredTableQuery()->count();

                        // Logika label dinamis berdasarkan pilihan tahun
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
                    ->modalDescription(function ($livewire, array $data) {
                        $count = match ($data['scope'] ?? 'all_pages') {
                            'current_page' => count($livewire->getTableRecords()->toArray()),
                            'all_pages' => $livewire->getFilteredTableQuery()->count(),
                            default => 0,
                        };
                        return "Data yang diunduh akan otomatis mengikuti filter yang sedang aktif. Total data: " . $count . " baris.";
                    })
                    ->modalSubmitActionLabel('Unduh Excel')
                    ->action(function (array $data, $livewire) {
                        $query = $livewire->getFilteredTableQuery();
                        $sortColumn = $livewire->getTableSortColumn() ?? 'tgl_input';
                        $sortDirection = $livewire->getTableSortDirection() ?? 'desc';
                        $query->orderBy($sortColumn, $sortDirection);

                        $exportData = match ($data['scope']) {
                            'current_page' => $livewire->getTableRecords(),
                            'all_pages' => $query->get(),
                        };

                        return Excel::download(new IkmExport($exportData), "data-ikm-{$this->kecamatan}.xlsx");
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('')
                    ->tooltip('Lihat Detail')
                    ->modalHeading(false)
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false)
                    ->modalWidth('5xl')
                    ->infolist(function (Infolist $infolist): Infolist {
                        return $infolist->schema(static::getDetilInfolistSchema());
                    }),

                Tables\Actions\Action::make('edit_table')
                    ->label('')
                    ->icon('heroicon-m-pencil-square')
                    ->color('warning')
                    ->tooltip('Edit Data')
                    ->url(function ($record) {
                        // Jangan gunakan request()->fullUrl() karena rentan mengambil /livewire/update
                        // Gunakan url()->current() atau tentukan rutenya secara spesifik
                        return route('filament.admin.pages.edit-ikm-wilayah', [
                            'id' => $record->id,
                            'return_to' => url()->current() . '?' . http_build_query(request()->query()),
                        ]);
                    }),

                Tables\Actions\DeleteAction::make()
                    ->label('')
                    ->tooltip('Hapus Data')
                    // Mengubah judul modal konfirmasi
                    ->modalHeading(fn ($record) => "Hapus data {$record->nm_pemilik}?")
                    // Mengubah isi pesan deskripsi (opsional)
                    ->modalDescription('Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.')
                    // Mengubah pesan notifikasi setelah berhasil hapus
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
                        ->action(function (Collection $records) {
                            return Excel::download(new IkmExport($records), 'data-ikm-terpilih.xlsx');
                        }),
                ])->label('Tindakan'),
            ]);
    }
}
