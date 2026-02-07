<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ikms', function (Blueprint $table) {
            $table->id();
            $table->date('tgl_input')->nullable();
            $table->string('nm_pemilik')->nullable();
            $table->text('alamatpm')->nullable(); // Alamat Pemilik
            $table->string('telp')->nullable();
            $table->string('email')->nullable();
            $table->string('nm_perusahaan')->nullable();
            $table->text('alamatpr')->nullable(); // Alamat Perusahaan

            // Pilihan Statis (Akan jadi dropdown di sistem)
            $table->string('nama_kec')->nullable();   // Harjamukti, Kesambi, dll
            $table->string('skala')->nullable();      // Kecil, Menengah, Besar
            $table->string('nama_usaha')->nullable(); // PR, PT, CV

            // Relasi ke tabel Industri
            $table->foreignId('industri_id')->nullable()->constrained('industris')->nullOnDelete();

            // Data Teknis & Perizinan
            $table->string('produk')->nullable();
            $table->integer('jml_tk')->nullable();
            $table->string('nib')->nullable();
            $table->string('npwp')->nullable();
            $table->string('kbli')->nullable();
            $table->string('merk')->nullable();
            $table->string('halal')->nullable();
            $table->string('sni')->nullable();
            $table->string('sppirt')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ikms');
    }
};
