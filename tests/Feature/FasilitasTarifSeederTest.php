<?php

use App\Models\Fasilitas;
use App\Models\FasilitasTarif;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\SlotSesiSeeder;

/**
 * Daftar 17 fasilitas & tarif resmi hasil revisi klien GOR Purnakrida.
 *
 * @return list<array{label: string, nama: string, tarif: list<array{0: string, 1: string, 2: int|null, 3: int, 4: string|null}>}>
 */
function daftarResmiGorPurnakrida(): array
{
    return [
        [
            'label' => 'Tenis Meja (Rp 200.000 / 3 jam)',
            'nama' => 'Tenis Meja',
            'tarif' => [['reguler', 'sesi', 3, 200000, null]],
        ],
        [
            'label' => 'Badminton (Rp 250.000 / 3 jam)',
            'nama' => 'Badminton',
            'tarif' => [['reguler', 'sesi', 3, 250000, null]],
        ],
        [
            'label' => 'Lapangan Tembak (Rp 250.000 / 1 jam)',
            'nama' => 'Lapangan Tembak',
            'tarif' => [['reguler', 'jam', 1, 250000, null]],
        ],
        [
            'label' => 'GOR (Rp 200.000 / 1 jam)',
            'nama' => 'GOR',
            'tarif' => [['reguler', 'jam', 1, 200000, null]],
        ],
        [
            'label' => 'Lapangan Sepak Bola (Rp 100.000 / 1 jam)',
            'nama' => 'Lapangan Sepak Bola',
            'tarif' => [['reguler', 'jam', 1, 100000, null]],
        ],
        [
            'label' => 'Lapangan Panjat Tebing (Rp 150.000 / 1 jam)',
            'nama' => 'Lapangan Panjat Tebing',
            'tarif' => [['reguler', 'jam', 1, 150000, null]],
        ],
        [
            'label' => 'Kolam Renang',
            'nama' => 'Kolam Renang',
            'tarif' => [
                ['masuk', 'orang', null, 7000, 'Usia 2-14 Tahun'],
                ['masuk', 'orang', null, 10000, 'Usia Diatas 15 Tahun'],
            ],
        ],
        [
            'label' => 'Pertandingan Tenis Meja (Rp 150.000 / 1 jam)',
            'nama' => 'Pertandingan Tenis Meja',
            'tarif' => [['pertandingan', 'jam', 1, 150000, null]],
        ],
        [
            'label' => 'Pertandingan Tenis Meja (Rp 1.500.000 / 1 Hari)',
            'nama' => 'Pertandingan Tenis Meja',
            'tarif' => [['harian', 'hari', null, 1500000, null]],
        ],
        [
            'label' => 'Pertandingan Badminton (Rp 100.000 / 1 jam)',
            'nama' => 'Pertandingan Badminton',
            'tarif' => [['pertandingan', 'jam', 1, 100000, null]],
        ],
        [
            'label' => 'GOR untuk Pertandingan (Rp 250.000 / 1 jam)',
            'nama' => 'GOR untuk Pertandingan',
            'tarif' => [['pertandingan', 'jam', 1, 250000, null]],
        ],
        [
            'label' => 'GOR untuk Pertandingan (Rp 2.500.000 / 1 Hari)',
            'nama' => 'GOR untuk Pertandingan',
            'tarif' => [['harian', 'hari', null, 2500000, null]],
        ],
        [
            'label' => 'Pertandingan Lapangan Sepak Bola (Rp 200.000 / 1 jam)',
            'nama' => 'Pertandingan Lapangan Sepak Bola',
            'tarif' => [['pertandingan', 'jam', 1, 200000, null]],
        ],
        [
            'label' => 'Pertandingan Lapangan Sepak Bola (Rp 2.000.000 / 1 Hari)',
            'nama' => 'Pertandingan Lapangan Sepak Bola',
            'tarif' => [['harian', 'hari', null, 2000000, null]],
        ],
        [
            'label' => 'Pertandingan Panjat Tebing (Rp 200.000 / 1 jam)',
            'nama' => 'Pertandingan Panjat Tebing',
            'tarif' => [['pertandingan', 'jam', 1, 200000, null]],
        ],
        [
            'label' => 'Pertandingan Panjat Tebing (Rp 1.000.000 / 1 Hari)',
            'nama' => 'Pertandingan Panjat Tebing',
            'tarif' => [['harian', 'hari', null, 1000000, null]],
        ],
        [
            'label' => 'Pertandingan Kolam Renang (Rp 3.000.000 / 1 Hari)',
            'nama' => 'Pertandingan Kolam Renang',
            'tarif' => [['harian', 'hari', null, 3000000, null]],
        ],
    ];
}

test('menanam 17 fasilitas dan tarif resmi sesuai revisi klien secara idempoten', function () {
    $this->seed(FasilitasSeeder::class);
    $this->seed(FasilitasSeeder::class);
    $this->seed(SlotSesiSeeder::class);

    $resmi = daftarResmiGorPurnakrida();
    $aktual = Fasilitas::with('tarif')->orderBy('id')->get();

    expect($aktual)->toHaveCount(17);
    expect(FasilitasTarif::count())->toBe(18);

    foreach ($resmi as $index => $expected) {
        $fasilitas = $aktual->get($index);

        expect($fasilitas->nama)->toBe($expected['nama']);
        expect($fasilitas->label_dropdown)->toBe($expected['label']);

        $barisAktual = $fasilitas->tarif
            ->map(fn (FasilitasTarif $tarif): array => [
                $tarif->tipe,
                $tarif->satuan,
                $tarif->durasi_jam,
                $tarif->nominal,
                $tarif->keterangan,
            ])
            ->all();

        expect($barisAktual)->toBe($expected['tarif'], "Tarif [{$expected['label']}] tidak sesuai.");
    }
});

test('menanam empat sesi tiga jam untuk tenis meja dan badminton', function () {
    $this->seed(FasilitasSeeder::class);
    $this->seed(SlotSesiSeeder::class);

    foreach (['Tenis Meja', 'Badminton'] as $nama) {
        $slot = Fasilitas::where('nama', $nama)->firstOrFail()
            ->slotSesi()
            ->orderBy('jam_mulai')
            ->get()
            ->map(fn ($sesi): array => [
                $sesi->nama,
                substr($sesi->jam_mulai, 0, 5),
                substr($sesi->jam_selesai, 0, 5),
            ])
            ->all();

        expect($slot)->toBe([
            ['Pagi', '06:00', '09:00'],
            ['Siang', '09:00', '12:00'],
            ['Sore', '15:00', '18:00'],
            ['Malam', '18:00', '21:00'],
        ], "Slot sesi [{$nama}] tidak sesuai.");
    }
});

test('menanam slot per jam 09:00 sampai 15:00 untuk fasilitas per jam', function () {
    $this->seed(FasilitasSeeder::class);
    $this->seed(SlotSesiSeeder::class);

    $gor = Fasilitas::where('nama', 'GOR')->firstOrFail();

    $slot = $gor->slotSesi()
        ->orderBy('jam_mulai')
        ->get()
        ->map(fn ($sesi): array => [
            $sesi->nama,
            substr($sesi->jam_mulai, 0, 5),
            substr($sesi->jam_selesai, 0, 5),
        ])
        ->all();

    expect($slot)->toBe([
        ['09:00', '09:00', '10:00'],
        ['10:00', '10:00', '11:00'],
        ['11:00', '11:00', '12:00'],
        ['12:00', '12:00', '13:00'],
        ['13:00', '13:00', '14:00'],
        ['14:00', '14:00', '15:00'],
    ]);

    expect($gor->nominalUntukSlot($gor->slotSesi()->first()))->toBe(200000);
});

test('menanam dua kategori tiket kolam renang dengan nominal masing-masing', function () {
    $this->seed(FasilitasSeeder::class);
    $this->seed(SlotSesiSeeder::class);

    $kolam = Fasilitas::with('tarif', 'slotSesi.tarif')->where('nama', 'Kolam Renang')->firstOrFail();

    expect($kolam->label_dropdown)->toBe('Kolam Renang');
    expect($kolam->slotSesi)->toHaveCount(2);

    $anak = $kolam->slotSesi->firstWhere('nama', 'Anak Anak');
    $dewasa = $kolam->slotSesi->firstWhere('nama', 'Dewasa');

    expect($anak)->not->toBeNull();
    expect($dewasa)->not->toBeNull();
    expect($kolam->nominalUntukSlot($anak))->toBe(7000);
    expect($anak->tarif?->keterangan)->toBe('Usia 2-14 Tahun');
    expect($kolam->nominalUntukSlot($dewasa))->toBe(10000);
    expect($dewasa->tarif?->keterangan)->toBe('Usia Diatas 15 Tahun');
});
