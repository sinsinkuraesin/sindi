<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Industri extends Model
{
    protected $fillable = ['nama_industri', 'deskripsi'];

    // Relasi: Satu jenis industri bisa dimiliki oleh banyak IKM
    public function ikms(): HasMany
    {
        return $this->hasMany(Ikm::class);
    }
}
