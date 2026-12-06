<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pindahkan `fasilitas.tarif_per_sesi` menjadi baris tarif reguler,
     * lalu hapus kolom lama agar tarif hanya punya satu sumber kebenaran.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('fasilitas', 'tarif_per_sesi')) {
            return;
        }

        $sekarang = now();

        $baris = DB::table('fasilitas')
            ->select('id', 'tarif_per_sesi')
            ->get()
            ->map(fn ($fasilitas): array => [
                'fasilitas_id' => $fasilitas->id,
                'tipe' => 'reguler',
                'satuan' => 'sesi',
                'durasi_jam' => null,
                'nominal' => $fasilitas->tarif_per_sesi,
                'keterangan' => null,
                'urutan' => 0,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ])
            ->all();

        if ($baris !== []) {
            DB::table('fasilitas_tarif')->insert($baris);
        }

        Schema::table('fasilitas', function (Blueprint $table) {
            $table->dropColumn('tarif_per_sesi');
        });
    }

    public function down(): void
    {
        Schema::table('fasilitas', function (Blueprint $table) {
            $table->unsignedInteger('tarif_per_sesi')->default(0);
        });

        DB::table('fasilitas')->update([
            'tarif_per_sesi' => DB::table('fasilitas_tarif')
                ->select('nominal')
                ->whereColumn('fasilitas_tarif.fasilitas_id', 'fasilitas.id')
                ->where('tipe', 'reguler')
                ->orderBy('urutan')
                ->limit(1),
        ]);
    }
};
