<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ikm extends Model
{
    use HasFactory;

    /**
     * Nama tabel yang digunakan oleh model ini.
     */
    protected $table = 'ikms';

    /**
     * Atribut yang dapat diisi (mass assignable).
     * Disesuaikan dengan kolom di migration Anda.
     */
    protected $fillable = [
        'tgl_input',
        'nm_pemilik',
        'alamatpm',
        'telp',
        'email',
        'nm_perusahaan',
        'alamatpr',
        'nama_kec',
        'skala',
        'nama_usaha',
        'industri_id',
        'produk',
        'jml_tk',
        'nib',
        'npwp',
        'kbli',
        'merk',
        'halal',
        'sni',
        'sppirt',
    ];

    /**
     * Casting tipe data kolom.
     */
    protected $casts = [
        'tgl_input' => 'date',
        'jml_tk' => 'integer',
    ];

    /**
     * Relasi ke model Industri.
     * IKM ini dimiliki oleh satu Jenis Industri.
     */
    public function industri(): BelongsTo
    {
        return $this->belongsTo(Industri::class, 'industri_id');
    }
}
