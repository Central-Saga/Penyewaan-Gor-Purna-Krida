<?php

use App\Models\Fasilitas;
use App\Models\User;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SlotSesiSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(FasilitasSeeder::class);
    $this->seed(SlotSesiSeeder::class);
});

test('dropdown jadwal menampilkan 17 fasilitas termasuk kolam renang tanpa harga', function () {
    $user = User::factory()->create();
    $user->assignRole('pengguna');

    $response = $this->actingAs($user)->get(route('jadwal.index'));

    $response->assertSuccessful()
        ->assertSee('Tenis Meja (Rp 200.000 / 3 jam)')
        ->assertSee('Badminton (Rp 250.000 / 3 jam)')
        ->assertSee('Lapangan Tembak (Rp 250.000 / 1 jam)')
        ->assertSee('GOR (Rp 200.000 / 1 jam)')
        ->assertSee('Lapangan Sepak Bola (Rp 100.000 / 1 jam)')
        ->assertSee('Lapangan Panjat Tebing (Rp 150.000 / 1 jam)')
        ->assertSee('>Kolam Renang</option>', false)
        ->assertSee('Pertandingan Kolam Renang (Rp 3.000.000 / 1 Hari)');
});

test('jadwal menampilkan 4 sesi 3 jam untuk tenis meja dan badminton', function () {
    $user = User::factory()->create();
    $user->assignRole('pengguna');

    $badminton = Fasilitas::where('nama', 'Badminton')->firstOrFail();

    Livewire::actingAs($user)
        ->test('jadwal.index')
        ->set('fasilitasId', $badminton->id)
        ->assertSee('Pagi (06:00–09:00)')
        ->assertSee('Siang (09:00–12:00)')
        ->assertSee('Sore (15:00–18:00)')
        ->assertSee('Malam (18:00–21:00)');
});

test('jadwal menampilkan grid tombol jam 09:00 sampai 15:00 untuk fasilitas per jam', function () {
    $user = User::factory()->create();
    $user->assignRole('pengguna');

    $gor = Fasilitas::where('nama', 'GOR')->firstOrFail();

    Livewire::actingAs($user)
        ->test('jadwal.index')
        ->set('fasilitasId', $gor->id)
        ->assertSee('Pilihan Jam Sewa')
        ->assertSee('09:00–10:00')
        ->assertSee('10:00–11:00')
        ->assertSee('11:00–12:00')
        ->assertSee('12:00–13:00')
        ->assertSee('13:00–14:00')
        ->assertSee('14:00–15:00');
});

test('jadwal kolam renang menampilkan dua pilihan anak anak dan dewasa dengan tarif masing-masing', function () {
    $user = User::factory()->create();
    $user->assignRole('pengguna');

    $kolam = Fasilitas::with('slotSesi')->where('nama', 'Kolam Renang')->firstOrFail();

    Livewire::actingAs($user)
        ->test('jadwal.index')
        ->set('fasilitasId', $kolam->id)
        ->assertSee('Anak Anak')
        ->assertSee('Usia 2-14 Tahun')
        ->assertSee('Rp 7.000')
        ->assertSee('Dewasa')
        ->assertSee('Usia Diatas 15 Tahun')
        ->assertSee('Rp 10.000');

    // Verifikasi form konfirmasi peminjaman menampilkan nominal tepat untuk masing-masing kategori.
    $slotAnak = $kolam->slotSesi->firstWhere('nama', 'Anak Anak');
    $slotDewasa = $kolam->slotSesi->firstWhere('nama', 'Dewasa');

    $this->actingAs($user)
        ->get(route('peminjaman.create', [
            'fasilitas' => $kolam->id,
            'slot' => $slotAnak->id,
            'tanggal' => today()->toDateString(),
        ]))
        ->assertSuccessful()
        ->assertSee('Anak Anak')
        ->assertSee('Usia 2-14 Tahun')
        ->assertSee('Rp 7.000');

    $this->actingAs($user)
        ->get(route('peminjaman.create', [
            'fasilitas' => $kolam->id,
            'slot' => $slotDewasa->id,
            'tanggal' => today()->toDateString(),
        ]))
        ->assertSuccessful()
        ->assertSee('Dewasa')
        ->assertSee('Usia Diatas 15 Tahun')
        ->assertSee('Rp 10.000');
});
