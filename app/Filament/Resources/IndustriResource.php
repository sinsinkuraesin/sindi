<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IndustriResource\Pages;
use App\Models\Industri;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist; // Pastikan import ini ada

class IndustriResource extends Resource
{
    protected static ?string $model = Industri::class;
    protected static ?string $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationLabel = 'Kelola Data Jenis Industri';
    protected static ?string $navigationGroup = null;
    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Industri';
    protected static ?string $pluralModelLabel = 'Data Jenis Industri';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Form Jenis Industri')
                    ->schema([
                        Forms\Components\TextInput::make('nama_industri')
                            ->label('Jenis Industri')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->validationMessages([
                                'unique' => 'Jenis industri :input sudah terdaftar.',
                                'required' => 'Jenis industri tidak boleh kosong.',
                            ])
                            ->maxLength(255),

                        Forms\Components\Textarea::make('deskripsi')
                            ->label('Deskripsi Industri')
                            ->placeholder('Masukkan deskripsi lengkap...')
                            ->rows(5)
                            ->columnSpanFull(),
                    ])
            ]);
    }

    // TAMBAHKAN FUNGSI INFOLIST UNTUK VIEW DETAIL
    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Detail Jenis Industri')
                    ->headerActions([
                        // Tombol Close (X) di pojok kanan atas Section
                        Infolists\Components\Actions\Action::make('close')
                            ->label('')
                            ->icon('heroicon-m-x-mark')
                            ->color('gray')
                            ->extraAttributes(['x-on:click' => 'close()'])
                            ->action(fn ($livewire) => $livewire->dispatch('close-modal')),
                    ])
                    ->schema([
                        Infolists\Components\Grid::make(2)
                            ->schema([
                                Infolists\Components\TextEntry::make('nama_industri')
                                    ->label('Jenis Industri')
                                    ->color('black')
                                    ->weight('normal'),

                                Infolists\Components\TextEntry::make('deskripsi')
                                    ->label('Deskripsi')
                                    ->color('black')
                                    ->weight('normal')
                                    ->default('-'),
                            ]),

                        // Action Buttons (Edit & Hapus) di pojok kanan bawah
                        Infolists\Components\Actions::make([
                            Infolists\Components\Actions\Action::make('delete')
                                ->label('Hapus')
                                ->icon('heroicon-m-trash')
                                ->color('danger')
                                ->requiresConfirmation()
                                ->action(fn ($record) => $record->delete())
                                ->after(fn ($livewire) => $livewire->dispatch('close-modal')),

                            Infolists\Components\Actions\Action::make('edit')
                                ->label('Edit')
                                ->icon('heroicon-m-pencil-square')
                                ->color('warning')
                                ->url(fn ($record) => Pages\EditIndustri::getUrl(['record' => $record])),
                        ])->alignEnd(),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nama_industri', 'asc')
            ->headerActions([
                Tables\Actions\Action::make('total')
                    ->label(fn ($livewire) => "Total data: " . $livewire->getFilteredTableQuery()->count())
                    ->color('gray')
                    ->disabled(),
            ])
            ->columns([
                Tables\Columns\TextColumn::make('No')
                    ->rowIndex()
                    ->label('No.')
                    ->alignment('center')
                    ->width('50px'),

                Tables\Columns\TextColumn::make('nama_industri')
                    ->label('Jenis Industri')
                    ->searchable()
                    ->sortable()
                    ->default('-')
                    ->width('200px')
                    ->grow(false)
                    ->wrap(),

                Tables\Columns\TextColumn::make('deskripsi')
                    ->label('Deskripsi')
                    ->searchable()
                    ->default('-')
                    ->wrap(),
            ])
            ->actions([
                // View Action Konsisten (Hanya Mata)
                Tables\Actions\ViewAction::make()
                    ->label('')
                    ->tooltip('Lihat Detail')
                    ->modalHeading(false)
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false)
                    ->modalWidth('4xl'),

                // Edit Action Konsisten
                Tables\Actions\EditAction::make()
                    ->label('')
                    ->color('warning')
                    ->tooltip('Edit Data'),

                // Delete Action Konsisten
                Tables\Actions\DeleteAction::make()
                    ->label('')
                    ->tooltip('Hapus Data')
                    ->modalHeading(fn ($record) => "Hapus Data {$record->nama_industri}?")
                    ->successNotificationTitle(fn ($record) => "Data {$record->nama_industri} berhasil dihapus"),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIndustris::route('/'),
            'create' => Pages\CreateIndustri::route('/create'),
            'edit' => Pages\EditIndustri::route('/{record}/edit'),
        ];
    }
}
