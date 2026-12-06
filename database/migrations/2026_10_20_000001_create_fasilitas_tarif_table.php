<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tarif bertingkat per fasilitas: reguler, pertandingan, sewa harian,
     * dan tiket masuk. Satu fasilitas bisa punya banyak baris tarif.
     */
    public function up(): void
    {
        Schema::create('fasilitas_tarif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fasilitas_id')->constrained('fasilitas')->cascadeOnDelete();
            $table->string('tipe', 30);      // reguler | pertandingan | harian | masuk
            $table->string('satuan', 20);    // jam | sesi | hari | orang | bulan
            $table->unsignedTinyInteger('durasi_jam')->nullable();
            $table->unsignedInteger('nominal');
            $table->string('keterangan', 150)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['fasilitas_id', 'tipe']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fasilitas_tarif');
    }
};
