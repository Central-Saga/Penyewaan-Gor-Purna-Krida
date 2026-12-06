<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\FasilitasTarif;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fasilitas>
 */
class FasilitasFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'Lapangan '.fake()->word(),
            'jenis' => fake()->randomElement(['indoor', 'outdoor']),
            'deskripsi' => fake()->sentence(),
            'kapasitas' => fake()->numberBetween(10, 100),
            'status_aktif' => true,
        ];
    }

    /**
     * Setiap fasilitas wajib punya minimal satu tarif reguler, karena
     * nominal tagihan peminjaman dibaca dari tabel tarif.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Fasilitas $fasilitas): void {
            if ($fasilitas->tarif()->exists()) {
                return;
            }

            $fasilitas->tarif()->create([
                'tipe' => FasilitasTarif::TIPE_REGULER,
                'satuan' => FasilitasTarif::SATUAN_SESI,
                'nominal' => fake()->randomElement([50000, 75000, 100000, 150000]),
                'urutan' => 0,
            ]);
        });
    }

    /**
     * Tetapkan tarif reguler per sesi (menggantikan kolom tarif_per_sesi lama).
     */
    public function tarifReguler(int $nominal): static
    {
        return $this->afterCreating(function (Fasilitas $fasilitas) use ($nominal): void {
            $fasilitas->tarif()->updateOrCreate(
                ['tipe' => FasilitasTarif::TIPE_REGULER],
                [
                    'satuan' => FasilitasTarif::SATUAN_SESI,
                    'nominal' => $nominal,
                    'urutan' => 0,
                ],
            );
        });
    }

    /**
     * Fasilitas nonaktif (tidak tampil di daftar publik).
     */
    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_aktif' => false,
        ]);
    }

    /**
     * Fasilitas outdoor.
     */
    public function outdoor(): static
    {
        return $this->state(fn (array $attributes) => [
            'jenis' => 'outdoor',
        ]);
    }

    /**
     * Fasilitas indoor.
     */
    public function indoor(): static
    {
        return $this->state(fn (array $attributes) => [
            'jenis' => 'indoor',
        ]);
    }
}
