<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hubungkan slot sesi ke baris tarif tertentu (mis. tiket masuk Kolam Renang:
     * Anak Anak Rp7.000/orang vs Dewasa Rp10.000/orang).
     */
    public function up(): void
    {
        Schema::table('slot_sesi', function (Blueprint $table) {
            $table->foreignId('fasilitas_tarif_id')
                ->nullable()
                ->after('fasilitas_id')
                ->constrained('fasilitas_tarif')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('slot_sesi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fasilitas_tarif_id');
        });
    }
};
