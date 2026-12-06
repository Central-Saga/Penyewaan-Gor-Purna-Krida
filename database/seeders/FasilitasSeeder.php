<?php

namespace Database\Seeders;

use App\Models\Fasilitas;
use Illuminate\Database\Seeder;

class FasilitasSeeder extends Seeder
{
    /**
     * Data master 17 fasilitas GOR Purnakrida beserta tarif resmi dari klien.
     *
     * Setiap entri merepresentasikan satu pilihan pada dropdown fasilitas
     * lengkap dengan mode sewa masing-masing (sesi 3 jam, per jam, harian,
     * atau tiket masuk per orang untuk Kolam Renang).
     */
    public function run(): void
    {
        $fasilitas = [
            [
                'nama' => 'Tenis Meja',
                'jenis' => 'indoor',
                'kapasitas' => 12,
                'deskripsi' => 'Lapangan tenis meja dengan 4 meja standar nasional, disewakan per sesi 3 jam.',
                'tarif' => [
                    ['tipe' => 'reguler', 'satuan' => 'sesi', 'durasi_jam' => 3, 'nominal' => 200000],
                ],
            ],
            [
                'nama' => 'Badminton',
                'jenis' => 'indoor',
                'kapasitas' => 20,
                'deskripsi' => 'Lapangan badminton indoor dengan lantai mat standar dan pencahayaan memadai, disewakan per sesi 3 jam.',
                'tarif' => [
                    ['tipe' => 'reguler', 'satuan' => 'sesi', 'durasi_jam' => 3, 'nominal' => 250000],
                ],
            ],
            [
                'nama' => 'Lapangan Tembak',
                'jenis' => 'outdoor',
                'kapasitas' => 10,
                'deskripsi' => 'Lapangan tembak dengan area aman dan pengawasan petugas, disewakan per jam.',
                'tarif' => [
                    ['tipe' => 'reguler', 'satuan' => 'jam', 'durasi_jam' => 1, 'nominal' => 250000],
                ],
            ],
            [
                'nama' => 'GOR',
                'jenis' => 'indoor',
                'kapasitas' => 200,
                'deskripsi' => 'Gedung olahraga utama untuk kegiatan olahraga dan serbaguna, disewakan per jam.',
                'tarif' => [
                    ['tipe' => 'reguler', 'satuan' => 'jam', 'durasi_jam' => 1, 'nominal' => 200000],
                ],
            ],
            [
                'nama' => 'Lapangan Sepak Bola',
                'jenis' => 'outdoor',
                'kapasitas' => 44,
                'deskripsi' => 'Lapangan sepak bola outdoor dengan rumput standar dan area penonton, disewakan per jam.',
                'tarif' => [
                    ['tipe' => 'reguler', 'satuan' => 'jam', 'durasi_jam' => 1, 'nominal' => 100000],
                ],
            ],
            [
                'nama' => 'Lapangan Panjat Tebing',
                'jenis' => 'outdoor',
                'kapasitas' => 15,
                'deskripsi' => 'Dinding panjat tebing outdoor berstandar keamanan untuk latihan dan rekreasi, disewakan per jam.',
                'tarif' => [
                    ['tipe' => 'reguler', 'satuan' => 'jam', 'durasi_jam' => 1, 'nominal' => 150000],
                ],
            ],
            [
                'nama' => 'Kolam Renang',
                'jenis' => 'outdoor',
                'kapasitas' => 80,
                'deskripsi' => 'Kolam renang umum dengan tiket masuk harian untuk kategori Anak Anak dan Dewasa.',
                'tarif' => [
                    ['tipe' => 'masuk', 'satuan' => 'orang', 'durasi_jam' => null, 'nominal' => 7000, 'keterangan' => 'Usia 2-14 Tahun'],
                    ['tipe' => 'masuk', 'satuan' => 'orang', 'durasi_jam' => null, 'nominal' => 10000, 'keterangan' => 'Usia Diatas 15 Tahun'],
                ],
            ],
            [
                'nama' => 'Pertandingan Tenis Meja',
                'jenis' => 'indoor',
                'kapasitas' => 60,
                'deskripsi' => 'Area pertandingan tenis meja berstandar turnamen, disewakan per jam.',
                'tarif' => [
                    ['tipe' => 'pertandingan', 'satuan' => 'jam', 'durasi_jam' => 1, 'nominal' => 150000],
                ],
            ],
            [
                'nama' => 'Pertandingan Tenis Meja',
                'jenis' => 'indoor',
                'kapasitas' => 60,
                'deskripsi' => 'Area pertandingan tenis meja berstandar turnamen untuk sewa 1 hari penuh.',
                'tarif' => [
                    ['tipe' => 'harian', 'satuan' => 'hari', 'durasi_jam' => null, 'nominal' => 1500000],
                ],
            ],
            [
                'nama' => 'Pertandingan Badminton',
                'jenis' => 'indoor',
                'kapasitas' => 60,
                'deskripsi' => 'Lapangan pertandingan badminton indoor untuk turnamen, disewakan per jam.',
                'tarif' => [
                    ['tipe' => 'pertandingan', 'satuan' => 'jam', 'durasi_jam' => 1, 'nominal' => 100000],
                ],
            ],
            [
                'nama' => 'GOR untuk Pertandingan',
                'jenis' => 'indoor',
                'kapasitas' => 300,
                'deskripsi' => 'Gedung olahraga utama khusus pelaksanaan pertandingan atau kejuaraan, disewakan per jam.',
                'tarif' => [
                    ['tipe' => 'pertandingan', 'satuan' => 'jam', 'durasi_jam' => 1, 'nominal' => 250000],
                ],
            ],
            [
                'nama' => 'GOR untuk Pertandingan',
                'jenis' => 'indoor',
                'kapasitas' => 300,
                'deskripsi' => 'Gedung olahraga utama khusus pelaksanaan pertandingan atau kejuaraan untuk sewa 1 hari penuh.',
                'tarif' => [
                    ['tipe' => 'harian', 'satuan' => 'hari', 'durasi_jam' => null, 'nominal' => 2500000],
                ],
            ],
            [
                'nama' => 'Pertandingan Lapangan Sepak Bola',
                'jenis' => 'outdoor',
                'kapasitas' => 100,
                'deskripsi' => 'Lapangan sepak bola outdoor untuk pertandingan resmi, disewakan per jam.',
                'tarif' => [
                    ['tipe' => 'pertandingan', 'satuan' => 'jam', 'durasi_jam' => 1, 'nominal' => 200000],
                ],
            ],
            [
                'nama' => 'Pertandingan Lapangan Sepak Bola',
                'jenis' => 'outdoor',
                'kapasitas' => 100,
                'deskripsi' => 'Lapangan sepak bola outdoor untuk pertandingan resmi sewa 1 hari penuh.',
                'tarif' => [
                    ['tipe' => 'harian', 'satuan' => 'hari', 'durasi_jam' => null, 'nominal' => 2000000],
                ],
            ],
            [
                'nama' => 'Pertandingan Panjat Tebing',
                'jenis' => 'outdoor',
                'kapasitas' => 50,
                'deskripsi' => 'Arena panjat tebing outdoor untuk kompetisi dan kejuaraan, disewakan per jam.',
                'tarif' => [
                    ['tipe' => 'pertandingan', 'satuan' => 'jam', 'durasi_jam' => 1, 'nominal' => 200000],
                ],
            ],
            [
                'nama' => 'Pertandingan Panjat Tebing',
                'jenis' => 'outdoor',
                'kapasitas' => 50,
                'deskripsi' => 'Arena panjat tebing outdoor untuk kompetisi dan kejuaraan sewa 1 hari penuh.',
                'tarif' => [
                    ['tipe' => 'harian', 'satuan' => 'hari', 'durasi_jam' => null, 'nominal' => 1000000],
                ],
            ],
            [
                'nama' => 'Pertandingan Kolam Renang',
                'jenis' => 'outdoor',
                'kapasitas' => 150,
                'deskripsi' => 'Kolam renang khusus pelaksanaan lomba atau kejuaraan renang untuk sewa 1 hari penuh.',
                'tarif' => [
                    ['tipe' => 'harian', 'satuan' => 'hari', 'durasi_jam' => null, 'nominal' => 3000000],
                ],
            ],
        ];

        foreach ($fasilitas as $data) {
            $tarif = $data['tarif'];
            unset($data['tarif']);

            $tarifUtama = $tarif[0];

            // Cocokkan berdasarkan nama + tipe + satuan agar 4 pasangan nama
            // identik (versi 1 jam vs 1 Hari) tidak saling menimpa.
            $model = Fasilitas::query()
                ->where('nama', $data['nama'])
                ->whereHas('tarif', function ($query) use ($tarifUtama): void {
                    $query->where('tipe', $tarifUtama['tipe'])
                        ->where('satuan', $tarifUtama['satuan']);
                })
                ->first();

            if ($model instanceof Fasilitas) {
                $model->update($data);
            } else {
                $model = Fasilitas::create($data);
            }

            $model->tarif()->delete();

            foreach ($tarif as $urutan => $baris) {
                $model->tarif()->create($baris + ['urutan' => $urutan]);
            }
        }
    }
}
