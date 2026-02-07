<?php

namespace App\Filament\Resources;


use App\Filament\Resources\IkmResource\Pages;
use App\Models\Ikm;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Forms\Components\Wizard;
use Illuminate\Support\HtmlString;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Grid;
use Filament\Tables\Enums\FiltersLayout;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Actions\ExportAction;
use Filament\Tables\Actions\ImportAction;
use Filament\Tables\Actions\BulkAction;
use Illuminate\Database\Eloquent\Collection;
use App\Imports\IkmImport;
use Illuminate\Support\Facades\DB;
use App\Exports\IkmExport;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Notifications\Notification;

class IkmResource extends Resource
{
    protected static ?string $model = Ikm::class;
    protected static ?string $navigationIcon = 'heroicon-o-user';
    protected static ?string $navigationLabel = 'Kelola Data IKM';
    protected static ?string $navigationGroup = null;
    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'IKM';
    protected static ?string $pluralModelLabel = 'Data IKM';
    // Tambahkan 'static' di sini
   protected static function generateWaLink($record): ?string
    {
        if (!$record->telp || $record->telp === '-') return null;

        // Bersihkan nomor dari karakter non-angka
        $phoneNumber = preg_replace('/[^0-9]/', '', $record->telp);

        // Konversi 08 ke 62
        if (str_starts_with($phoneNumber, '0')) {
            $phoneNumber = '62' . substr($phoneNumber, 1);
        }

        // Menggunakan double quote ("") agar \n (baris baru) berfungsi
        $pesan = "Salam Hormat, Bapak/Ibu *" . ($record->nm_pemilik ?? '') . "*\n\n" .
                "Kami dari *Bidang Perindustrian DKUKMPP Kota Cirebon*. Apakah usaha/perusahaan *" . ($record->nm_perusahaan ?? '') . "* " .
                "milik Bapak/Ibu sudah melakukan registrasi dan laporan ke *SIINas*?\n\n" .
                "Jika belum, silakan klik link berikut untuk panduan :\n" .
                "https://linktr.ee/SIINasKotaCirebon";

        return "https://wa.me/{$phoneNumber}?text=" . urlencode($pesan);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->extraAttributes([
                'novalidate' => true, // Menghilangkan pesan "Please fill out this field"
            ])
            ->schema([
                Forms\Components\Group::make()
                ->schema(function (string $operation) {
                    // --- SECTION 1: PROFIL PEMILIK ---
                    $profilSection = Forms\Components\Section::make('Profil Pemilik')
                        ->description('Lengkapi data identitas pemilik IKM di bawah ini.')
                        ->icon('heroicon-m-user')
                        ->schema([
                            Forms\Components\DatePicker::make('tgl_input')
                                ->label('Tanggal Input')
                                ->default(now())
                                ->required()
                                ->validationMessages([
                                    'required' => 'Tanggal input wajib diisi.',
                                ]),
                            Forms\Components\TextInput::make('nm_pemilik')
                                ->label('Nama Lengkap Pemilik')
                                ->placeholder('Masukkan nama sesuai KTP') // Placeholder tetap ada
                                ->required()
                                ->validationMessages([
                                    'required' => 'Nama pemilik wajib diisi.',
                                ]),
                            Forms\Components\Textarea::make('alamatpm')
                                ->label('Alamat Pemilik')
                                ->placeholder('Alamat lengkap rumah pemilik') // Placeholder tetap ada
                                ->required()
                                ->validationMessages([
                                    'required' => 'Alamat pemilik wajib diisi.',
                                ]),
                            Forms\Components\Grid::make(2)->schema([
                                Forms\Components\TextInput::make('telp')
                                    ->label('Nomor Telepon/WA')
                                    // Numeric dihapus agar bisa input "-"
                                    ->placeholder('Contoh: 08123456789 atau -')
                                    ->required()
                                    ->validationMessages([
                                        'required' => 'Nomor telepon wajib diisi. Isi "-" jika tidak ada.',
                                    ]),
                                Forms\Components\TextInput::make('email')
                                    ->label('Email')
                                    // Email rule dihapus agar bisa input "-"
                                    ->placeholder('contoh@email.com atau -')
                                    ->required()
                                    ->validationMessages([
                                        'required' => 'Email wajib diisi. Isi "-" jika tidak ada.',
                                    ]),
                            ]),
                        ]);

                    // --- SECTION 2: PERUSAHAAN & LOKASI ---
                    $usahaSection = Forms\Components\Section::make('Perusahaan & Lokasi')
                        ->description('Informasi mengenai lokasi usaha dan skala produksi.')
                        ->icon('heroicon-m-building-office')
                        ->schema([
                            Forms\Components\TextInput::make('produk')
                                ->label('Jenis Produk')
                                ->placeholder('Contoh: Keripik Pisang')
                                ->required()
                                ->validationMessages([
                                    'required' => 'Jenis produk wajib diisi.',
                                ]),
                            Forms\Components\TextInput::make('nm_perusahaan')
                                ->label('Nama Usaha/Perusahaan')
                                ->placeholder('Nama merek atau badan usaha')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->validationMessages([
                                    'required' => 'Nama perusahaan wajib diisi.',
                                    'unique' => 'Nama perusahaan sudah terdaftar.',
                                ]),
                            Forms\Components\Select::make('nama_kec')
                                ->label('Kecamatan')
                                ->options([
                                    'Harjamukti' => 'Harjamukti',
                                    'Kesambi' => 'Kesambi',
                                    'Pekalipan' => 'Pekalipan',
                                    'Lemahwungkuk' => 'Lemahwungkuk',
                                    'Kejaksan' => 'Kejaksan',
                                ])
                                ->required()
                                ->native(false)
                                ->validationMessages([
                                    'required' => 'Silakan pilih kecamatan.',
                                ]),
                            Forms\Components\Textarea::make('alamatpr')
                                ->label('Alamat Lengkap Perusahaan')
                                ->placeholder('Lokasi tempat produksi/usaha')
                                ->required()
                                ->rows(3)
                                ->validationMessages([
                                    'required' => 'Alamat perusahaan wajib diisi.',
                                ]),
                            Forms\Components\Grid::make(2)->schema([
                                Forms\Components\Select::make('skala')
                                    ->label('Skala Usaha')
                                    ->options(['Kecil' => 'Kecil', 'Menengah' => 'Menengah', 'Besar' => 'Besar'])
                                    ->required()
                                    ->native(false)
                                    ->validationMessages([
                                        'required' => 'Skala usaha wajib dipilih.',
                                    ]),
                                Forms\Components\Select::make('nama_usaha')
                                    ->label('Jenis Badan Usaha')
                                    ->options(['Perorangan' => 'Perorangan', 'CV' => 'CV', 'PT' => 'PT'])
                                    ->required()
                                    ->native(false)
                                    ->validationMessages([
                                        'required' => 'Jenis badan usaha wajib dipilih.',
                                    ]),
                                Forms\Components\Select::make('industri_id')
                                    ->label('Jenis Industri')
                                    ->relationship('industri', 'nama_industri')
                                    ->required()
                                    ->validationMessages([
                                        'required' => 'Kategori industri wajib dipilih.',
                                    ]),
                                Forms\Components\TextInput::make('jml_tk')
                                    ->label('Jumlah Tenaga Kerja')
                                    ->numeric()
                                    ->default(0)
                                    ->required()
                                    ->validationMessages([
                                        'required' => 'Jumlah tenaga kerja wajib diisi.',
                                        'numeric' => 'Harus berupa angka.',
                                    ]),
                            ]),
                        ]);

                        // --- SECTION 3: LEGALITAS & TEKNIS ---
                        $legalitasSection = Forms\Components\Section::make('Legalitas & Teknis')
                            ->description('Input nomor dokumen legalitas. Pastikan digit sesuai dengan ketentuan.')
                            ->icon('heroicon-m-clipboard-document-check')
                            ->schema([
                                Forms\Components\Grid::make(2)->schema([
                                    self::createLegalitasField(
                                        'has_kbli',
                                        'kbli',
                                        'KBLI',
                                        false,
                                        null,
                                        'Gunakan koma (,) jika lebih dari satu. Contoh: 21345, 35261'
                                    ),
                                    self::createLegalitasField(
                                        'has_nib',
                                        'nib',
                                        'NIB',
                                        true,
                                        null,
                                        'Contoh: 2201019925876'
                                    ),
                                    self::createLegalitasField(
                                        'has_npwp',
                                        'npwp',
                                        'NPWP',
                                        true,
                                        null,
                                        'Contoh: 0091123024397000'
                                    ),
                                    self::createLegalitasField(
                                        'has_merk',
                                        'merk',
                                        'No Sertifikat Merek',
                                        false,
                                        null,
                                        'Isi dengan nomor alfanumerik. Contoh: IDM000123456'
                                    ),
                                    self::createLegalitasField(
                                        'has_halal',
                                        'halal',
                                        'Sertifikat Halal',
                                        false,
                                        null,
                                        'Contoh: ID11210000010000824'
                                    ),
                                    self::createLegalitasField(
                                        'has_sni',
                                        'sni',
                                        'SNI',
                                        false,
                                        null,
                                        'Contoh: SNI 01-2345-2006'
                                    ),
                                    self::createLegalitasField(
                                        'has_sppirt',
                                        'sppirt',
                                        'SPP-IRT',
                                        false,
                                        null,
                                        'Contoh: P-IRT No. 2063278010001-26'
                                    ),
                                ]),
                            ]);

                        if ($operation === 'edit') {
                            return [$profilSection, $usahaSection, $legalitasSection];
                        }

                        return [
                            Wizard::make([
                                Wizard\Step::make('Profil Pemilik')
                                    ->icon('heroicon-m-user')
                                    ->schema([$profilSection]),
                                Wizard\Step::make('Perusahaan & Lokasi')
                                    ->icon('heroicon-m-building-office')
                                    ->schema([$usahaSection]),
                                Wizard\Step::make('Legalitas & Teknis')
                                    ->icon('heroicon-m-clipboard-document-check')
                                    ->schema([$legalitasSection]),
                            ])
                            ->columnSpanFull()
                            ->persistStepInQueryString()
                            ->submitAction(new HtmlString('
                                <div class="flex items-center justify-end">
                                    <button type="submit" class="fi-btn fi-btn-size-md relative grid-flow-col items-center justify-center font-semibold outline-none transition duration-75 focus-visible:ring-2 rounded-lg bg-primary-600 px-3 py-2 text-sm text-white hover:bg-primary-500 shadow-sm">
                                        Simpan Data IKM
                                    </button>
                                </div>
                            '))
                        ];
                    })
                    ->columnSpanFull()
            ]);
    }

    protected static function createLegalitasField($checkboxName, $inputName, $label, $isNumeric, $length = null, $helper = '')
    {
        return Forms\Components\Group::make([
            Forms\Components\Checkbox::make($checkboxName)
                ->label("Memiliki $label?")
                ->live()
                // PERBAIKAN: Tambahkan $checkboxName ke dalam use()
                ->afterStateHydrated(function ($set, $record) use ($inputName, $checkboxName) {
                    $value = $record?->$inputName;

                    // Kondisi: Checkbox OFF jika data null, kosong, atau tanda strip "-"
                    $set($checkboxName, !($value === null || $value === '' || $value === '-'));
                }),

            Forms\Components\TextInput::make($inputName)
                ->label($label)
                ->helperText($helper)
                ->visible(fn ($get) => $get($checkboxName))
                ->required(fn ($get) => $get($checkboxName))
                ->numeric(fn () => $inputName === 'kbli' ? false : $isNumeric)
                ->minLength(fn () => $inputName === 'kbli' ? null : $length)
                ->maxLength(fn () => $inputName === 'kbli' ? null : $length)
                ->placeholder(fn () => $inputName === 'kbli' ? 'Contoh: 21345, 35261' : null)
                ->validationMessages([
                    'required' => "$label wajib diisi jika Anda mencentang pilihan tersebut.",
                    'numeric' => "$label harus berupa angka.",
                    'min' => "$label harus tepat $length digit.",
                    'max' => "$label harus tepat $length digit.",
                    'minLength' => "$label harus tepat $length digit.", // Penting untuk Edit Mode
                    'maxLength' => "$label harus tepat $length digit.", // Penting untuk Edit Mode
                ]),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Detail Data IKM')
                    ->headerActions([
                        Infolists\Components\Actions\Action::make('close')
                            ->label('')
                            ->icon('heroicon-m-x-mark')
                            ->color('gray')
                            ->extraAttributes(['x-on:click' => 'close()'])
                            ->action(fn ($livewire) => $livewire->dispatch('close-modal')),
                    ])
                    ->schema([
                        Infolists\Components\Grid::make(4)->schema([
                            Infolists\Components\TextEntry::make('tgl_input')->label('Tanggal Input Data')->date('d F Y')->default('-')->color('black')->weight('normal'),
                            Infolists\Components\TextEntry::make('nm_pemilik')->label('Nama IKM/Pemilik')->default('-')->color('black')->weight('normal'),
                            Infolists\Components\TextEntry::make('telp')
                                ->label('No. Telpon')
                                ->color('primary')
                                ->weight('bold')
                                ->icon('heroicon-m-phone')
                                // PERBAIKAN: Gunakan self:: bukan $this->
                                ->url(fn ($record) => self::generateWaLink($record))
                                ->openUrlInNewTab()
                                ->default('-'),

                            Infolists\Components\TextEntry::make('email')
                                ->label('Email')
                                ->icon('heroicon-m-envelope')
                                ->color('primary')
                                ->default('-')
                                ->copyable() // Fitur bawaan Filament untuk salin teks
                                ->copyMessage('Alamat email berhasil disalin') // Pesan notifikasi
                                ->copyMessageDuration(1500)
                                ->tooltip('Klik untuk menyalin email'),
                        ]),
                        Infolists\Components\Grid::make(4)->schema([
                            Infolists\Components\TextEntry::make('nm_perusahaan')->label('Nama Merek/Perusahaan')->default('-')->color('black')->weight('normal'),
                            Infolists\Components\TextEntry::make('nama_usaha')->label('Jenis Badan Usaha')->default('-')->color('black')->weight('normal'),
                            Infolists\Components\TextEntry::make('alamatpm')->label('Alamat Domisili')->default('-')->color('black')->weight('normal'),
                            Infolists\Components\TextEntry::make('alamatpr')->label('Alamat Usaha')->default('-')->color('black')->weight('normal'),
                        ]),
                        Infolists\Components\Grid::make(4)->schema([
                            Infolists\Components\TextEntry::make('nama_kec')->label('Kecamatan')->default('-')->color('black')->weight('normal'),
                            Infolists\Components\TextEntry::make('produk')->label('Jenis Produk')->default('-')->color('black')->weight('normal'),
                            Infolists\Components\TextEntry::make('industri.nama_industri')->label('Kategori Industri')->default('-')->color('black')->weight('normal'),
                            Infolists\Components\TextEntry::make('skala')->label('Skala Usaha')->default('-')->color('black')->weight('normal'),
                            Infolists\Components\TextEntry::make('jml_tk')->label('Tenaga Kerja')->suffix(' Orang')->default('-')->color('black')->weight('normal'),
                        ]),
                        Infolists\Components\Section::make('No. Dokumen Pendukung')
                            ->schema([
                                Infolists\Components\Grid::make(4)->schema([
                                    Infolists\Components\TextEntry::make('nib')
                                        ->label('NIB')
                                        ->copyable()
                                        ->color('primary')
                                        ->weight('bold')
                                        ->url('https://pemrosesan.oss.go.id/#/dashboard', true)
                                        ->default('-')
                                        ->extraAttributes([
                                            'onclick' => "window.open('https://pemrosesan.oss.go.id/#/dashboard', '_blank')",
                                            'style' => 'cursor: pointer;',
                                        ]),
                                    Infolists\Components\TextEntry::make('npwp')->label('NPWP')->default('-')->color('black')->weight('normal'),
                                    Infolists\Components\TextEntry::make('kbli')->label('KBLI')->default('-')->color('black')->weight('normal'),
                                    Infolists\Components\TextEntry::make('merk')->label('No Sertifikat Merek')->default('-')->color('black')->weight('normal'),
                                    Infolists\Components\TextEntry::make('halal')->label('Sertifikat Halal')->default('-')->color('black')->weight('normal'),
                                    Infolists\Components\TextEntry::make('sni')->label('Sertifikat SNI')->default('-')->color('black')->weight('normal'),
                                    Infolists\Components\TextEntry::make('sppirt')->label('Sertifikat SPP-IRT')->default('-')->color('black')->weight('normal'),
                                ]),
                            ]),
                        Infolists\Components\Actions::make([
                            Infolists\Components\Actions\Action::make('delete')
                                ->label('Hapus')
                                ->icon('heroicon-m-trash')
                                ->color('danger')
                                ->action(function ($record, $livewire) {
                                    $livewire->dispatch('close-modal');
                                    $record->delete();
                                    \Filament\Notifications\Notification::make()
                                        ->title("Data {$record->nm_pemilik} berhasil dihapus")
                                        ->success()
                                        ->send();
                                    $livewire->redirect(
                                        Pages\ListIkms::getUrl()
                                    );
                                }),

                            Infolists\Components\Actions\Action::make('edit')
                                ->label('Edit')
                                ->icon('heroicon-m-pencil-square')
                                ->color('warning')
                                ->url(fn ($record) => Pages\EditIkm::getUrl(['record' => $record])),
                        ])->alignEnd(),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
        ->recordUrl(null)
        ->recordAction(null)
        ->selectCurrentPageOnly()
            ->defaultSort('tgl_input', 'desc')
            ->headerActions([
                Tables\Actions\Action::make('total')
                    ->label(fn ($livewire) => "Total data: " . $livewire->getFilteredTableQuery()->count())
                    ->color('gray')->disabled(),
            ])
            ->defaultPaginationPageOption(10)
            ->paginated([10, 25, 50, 100, 500])
            ->columns([
                Tables\Columns\TextColumn::make('No')
                    ->rowIndex()
                    ->label('No.')
                    ->alignment('center')
                    ->width('50px'),

                Tables\Columns\TextColumn::make('tgl_input')
                    ->label('Tanggal Input')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('nm_perusahaan')
                    ->label('Nama Perusahaan')
                    ->sortable()
                    ->wrap()
                    ->default('-'),

                Tables\Columns\TextColumn::make('nm_pemilik')
                    ->label('Nama Pemilik')
                    ->sortable()
                    ->default('-'),

                Tables\Columns\TextColumn::make('produk')
                    ->label('Jenis Produk')
                    ->sortable()
                    ->default('-')
                    ->wrap(),

                Tables\Columns\TextColumn::make('nib')
                    ->label('NIB')
                    ->default('-')
                    ->color('primary')
                    ->weight('bold')
                    // Kita tetap pakai copyable agar ada notifikasi suksesnya
                    ->copyable()
                    ->copyMessage('NIB disalin & membuka OSS...')
                    ->tooltip('Klik untuk salin & buka Dashboard OSS')
                    // Link tetap didefinisikan di sini
                    ->url('https://pemrosesan.oss.go.id/#/dashboard', true)
                    // TAMBAHKAN INI: Paksa browser menjalankan link meskipun copyable aktif
                    ->extraAttributes([
                        'onclick' => "window.open('https://pemrosesan.oss.go.id/#/dashboard', '_blank')",
                        'style' => 'cursor: pointer;',
                    ]),
            ])
            ->filters([
                // AREA PENCARIAN UTAMA BERDASARKAN KATEGORI
                Filter::make('pencarian_kategori')
                    ->form([
                        Forms\Components\Grid::make(4)->schema([
                            // --- FILTER TAHUN ---
                            Forms\Components\Select::make('tahun')
                                ->label('Filter Tahun')
                                ->options(function () {
                                    $years = Ikm::selectRaw('YEAR(tgl_input) as year')
                                        ->distinct()
                                        ->whereNotNull('tgl_input')
                                        ->orderBy('year', 'desc')
                                        ->pluck('year', 'year')
                                        ->map(fn ($year) => "Sampai Tahun $year") // Mengubah label agar jelas
                                        ->toArray();

                                    return ['all' => 'Semua Data'] + $years;
                                })
                                ->default('all')
                                ->native(false),
                            Forms\Components\Select::make('kategori')
                                ->label('Pilih Kategori')
                                ->options([
                                    'nm_perusahaan' => 'Nama Perusahaan',
                                    'nm_pemilik' => 'Nama Pemilik',
                                    'alamatpm' => 'Alamat Domisili',
                                    'alamatpr' => 'Alamat Perusahaan',
                                    'nama_kec' => 'Kecamatan',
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
                                    !in_array($get('kategori'), ['industri_id', 'nama_usaha', 'skala', 'nama_kec']) &&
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
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('')
                    ->tooltip('Lihat Detail')
                    ->modalHeading(false)
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false)
                    ->modalWidth('5xl'),

                Tables\Actions\EditAction::make()
                    ->label('')
                    ->color('warning')
                    ->tooltip('Edit Data')
                    ->slideOver()
                    ->modalHeading(false)
                    ->modalWidth('5xl'),

                Tables\Actions\DeleteAction::make()
                    ->label('')
                    ->tooltip('Hapus Data')
                    ->modalHeading(fn ($record) => "Hapus Data IKM: {$record->nm_pemilik}?")
                    ->successNotificationTitle(fn ($record) => "Data {$record->nm_pemilik} berhasil dihapus"),
            ])
            ->headerActions([
                // 1. TOMBOL TOTAL DATA
                Tables\Actions\Action::make('total')
                    ->label(fn ($livewire) => "Total data: " . $livewire->getFilteredTableQuery()->count())
                    ->color('gray')->disabled(),

                // 2. TOMBOL IMPORT DATA
                Tables\Actions\Action::make('import')
                    ->label('Import Data')
                    ->icon('heroicon-m-arrow-up-tray')
                    ->color('success')
                    ->form([
                        Forms\Components\FileUpload::make('file')
                            ->label('Pilih File Excel/CSV')
                            ->disk('public') // Pastikan disk sesuai konfigurasi Anda
                            ->directory('imports')
                            ->required(),
                        ])
                    ->action(function (array $data) {

                        $filePath = storage_path('app/public/' . $data['file']);

                        DB::beginTransaction();

                        try {
                            Excel::import(new \App\Imports\IkmImport(), $filePath);

                            DB::commit();

                            Notification::make()
                                ->title('Proses Import Selesai')
                                ->success()
                                ->send();

                        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
                            DB::rollBack();

                            $failures = $e->failures();

                            $messages = collect($failures)
                                ->take(3)
                                ->map(function ($f) {
                                    $row = $f->row();
                                    $error = $f->errors()[0] ?? 'Error validasi.';
                                    return "Baris {$row}: {$error}";
                                })
                                ->implode("\n");

                            Notification::make()
                                ->title('Gagal Import')
                                ->body($messages)
                                ->danger()
                                ->send();

                        } catch (\Exception $e) {
                            DB::rollBack();

                            Notification::make()
                                ->title('Gagal Import')
                                ->body('Error: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                // 3. TOMBOL EXPORT DATA (DENGAN 3 PILIHAN JANGKAUAN)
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
                        // Menampilkan jumlah data secara otomatis (mengikuti filter jika ada)
                        $count = match ($data['scope'] ?? 'all_pages') {
                            'current_page' => count($livewire->getTableRecords()->toArray()),
                            'all_pages' => $livewire->getFilteredTableQuery()->count(),
                            default => 0,
                        };

                        return "Data yang diunduh akan otomatis mengikuti filter yang sedang aktif. Total data: " . $count . " baris.";
                    })
                    ->modalSubmitActionLabel('Unduh Excel')
                    ->action(function (array $data, $livewire) {
                    // 1. Ambil kueri dasar yang sudah terfilter
                    $query = $livewire->getFilteredTableQuery();

                    // 2. Ambil informasi kolom yang sedang di-klik (sort) dan arahnya (asc/desc)
                    // Jika user tidak klik apapun, Filament biasanya punya default sort
                    $sortColumn = $livewire->getTableSortColumn() ?? 'tgl_input';
                    $sortDirection = $livewire->getTableSortDirection() ?? 'desc';

                    // 3. Terapkan sortir tersebut ke kueri sebelum ditarik datanya
                    $query->orderBy($sortColumn, $sortDirection);

                    // 4. Eksekusi ekspor
                    $exportData = match ($data['scope']) {
                        'current_page' => $livewire->getTableRecords(),
                        'all_pages' => $query->get(),
                    };

                    return Excel::download(new IkmExport($exportData), 'data-ikm.xlsx');
                }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('Hapus data terpilih'),

                    // LOGIKA EXPORT BARIS TERPILIH
                    Tables\Actions\BulkAction::make('export_selected')
                        ->label('Export Baris Terpilih')
                        ->icon('heroicon-m-check-badge')
                        ->color('success')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            // $records berisi data yang hanya Anda centang di tabel
                            return \Maatwebsite\Excel\Facades\Excel::download(
                                new \App\Exports\IkmExport($records),
                                'data-ikm-terpilih.xlsx'
                            );
                        }),
                ])
                ->label('Tindakan'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIkms::route('/'),
            'create' => Pages\CreateIkm::route('/create'),
            'edit' => Pages\EditIkm::route('/{record}/edit'),
        ];
    }
}
