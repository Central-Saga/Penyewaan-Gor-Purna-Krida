<?php

namespace Database\Seeders;

use App\Models\Fasilitas;
use App\Models\FasilitasTarif;
use App\Models\SlotSesi;
use Illuminate\Database\Seeder;

class SlotSesiSeeder extends Seeder
{
    /**
     * Slot sesi per fasilitas sesuai mode sewa:
     * - Per sesi 3 jam (Tenis Meja & Badminton): 06:00–09:00, 09:00–12:00, 15:00–18:00, 18:00–21:00.
     * - Per jam: 6 slot berdurasi 1 jam mulai 09:00 sampai 15:00 (09:00–10:00 s.d. 14:00–15:00).
     * - Harian: 1 slot harian penuh (06:00–21:00).
     * - Tiket masuk (Kolam Renang): 2 pilihan (Anak Anak & Dewasa) terikat ke baris tarif masing-masing.
     */
    public function run(): void
    {
        $slotPerSesi = [
            ['nama' => 'Pagi', 'jam_mulai' => '06:00:00', 'jam_selesai' => '09:00:00'],
            ['nama' => 'Siang', 'jam_mulai' => '09:00:00', 'jam_selesai' => '12:00:00'],
            ['nama' => 'Sore', 'jam_mulai' => '15:00:00', 'jam_selesai' => '18:00:00'],
            ['nama' => 'Malam', 'jam_mulai' => '18:00:00', 'jam_selesai' => '21:00:00'],
        ];

        $slotPerJam = [
            ['nama' => '09:00', 'jam_mulai' => '09:00:00', 'jam_selesai' => '10:00:00'],
            ['nama' => '10:00', 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00'],
            ['nama' => '11:00', 'jam_mulai' => '11:00:00', 'jam_selesai' => '12:00:00'],
            ['nama' => '12:00', 'jam_mulai' => '12:00:00', 'jam_selesai' => '13:00:00'],
            ['nama' => '13:00', 'jam_mulai' => '13:00:00', 'jam_selesai' => '14:00:00'],
            ['nama' => '14:00', 'jam_mulai' => '14:00:00', 'jam_selesai' => '15:00:00'],
        ];

        $slotHarian = [
            ['nama' => '1 Hari Penuh', 'jam_mulai' => '06:00:00', 'jam_selesai' => '21:00:00'],
        ];

        foreach (Fasilitas::with('tarif')->get() as $fasilitas) {
            $dasar = $fasilitas->tarifDasar();

            if ($dasar?->tipe === FasilitasTarif::TIPE_MASUK) {
                $tarifAnak = $fasilitas->tarif->firstWhere('nominal', 7000) ?? $fasilitas->tarif->get(0);
                $tarifDewasa = $fasilitas->tarif->firstWhere('nominal', 10000) ?? $fasilitas->tarif->get(1);

                $sesi = [
                    [
                        'nama' => 'Anak Anak',
                        'jam_mulai' => '06:00:00',
                        'jam_selesai' => '21:00:00',
                        'fasilitas_tarif_id' => $tarifAnak?->id,
                    ],
                    [
                        'nama' => 'Dewasa',
                        'jam_mulai' => '06:00:00',
                        'jam_selesai' => '21:00:00',
                        'fasilitas_tarif_id' => $tarifDewasa?->id,
                    ],
                ];
            } elseif ($dasar?->satuan === FasilitasTarif::SATUAN_SESI) {
                $sesi = $slotPerSesi;
            } elseif ($dasar?->satuan === FasilitasTarif::SATUAN_HARI) {
                $sesi = $slotHarian;
            } else {
                $sesi = $slotPerJam;
            }

            foreach ($sesi as $sesiData) {
                SlotSesi::updateOrCreate(
                    ['fasilitas_id' => $fasilitas->id, 'nama' => $sesiData['nama']],
                    $sesiData,
                );
            }
        }
    }
}
