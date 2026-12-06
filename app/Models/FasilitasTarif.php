<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris tarif fasilitas. Satu fasilitas dapat memiliki banyak baris
 * (reguler, pertandingan, sewa harian, tiket masuk) dengan satuan berbeda.
 *
 * @property int $id
 * @property int $fasilitas_id
 * @property string $tipe
 * @property string $satuan
 * @property int|null $durasi_jam
 * @property int $nominal
 * @property string|null $keterangan
 * @property int $urutan
 */
#[Fillable(['fasilitas_id', 'tipe', 'satuan', 'durasi_jam', 'nominal', 'keterangan', 'urutan'])]
class FasilitasTarif extends Model
{
    public const TIPE_REGULER = 'reguler';

    public const TIPE_PERTANDINGAN = 'pertandingan';

    public const TIPE_HARIAN = 'harian';

    public const TIPE_MASUK = 'masuk';

    public const SATUAN_JAM = 'jam';

    public const SATUAN_SESI = 'sesi';

    public const SATUAN_HARI = 'hari';

    public const SATUAN_ORANG = 'orang';

    public const SATUAN_BULAN = 'bulan';

    protected $table = 'fasilitas_tarif';

    protected $casts = [
        'durasi_jam' => 'integer',
        'nominal' => 'integer',
        'urutan' => 'integer',
    ];

    /**
     * @return BelongsTo<Fasilitas, $this>
     */
    public function fasilitas(): BelongsTo
    {
        return $this->belongsTo(Fasilitas::class);
    }

    /**
     * Label siap tampil, mis. "Rp200.000 / 3 jam", "Rp1.500.000 / 1 Hari", atau "Rp10.000 / orang".
     */
    public function getLabelAttribute(): string
    {
        $nominal = 'Rp'.number_format($this->nominal, 0, ',', '.');

        return "{$nominal} / {$this->satuan_label}";
    }

    /**
     * Satuan siap tampil untuk label singkat, mis. "3 jam", "1 jam", "1 Hari", atau "orang".
     */
    public function getSatuanLabelAttribute(): string
    {
        if ($this->durasi_jam !== null) {
            return "{$this->durasi_jam} jam";
        }

        if ($this->satuan === self::SATUAN_HARI) {
            return '1 Hari';
        }

        return $this->satuan;
    }

    /**
     * Nama tipe siap tampil.
     */
    public function getTipeLabelAttribute(): string
    {
        return match ($this->tipe) {
            self::TIPE_REGULER => __('Reguler'),
            self::TIPE_PERTANDINGAN => __('Pertandingan'),
            self::TIPE_HARIAN => __('Sewa Harian'),
            self::TIPE_MASUK => __('Tiket Masuk'),
            default => ucfirst($this->tipe),
        };
    }

    /**
     * @param  Builder<FasilitasTarif>  $query
     * @return Builder<FasilitasTarif>
     */
    public function scopeTipe(Builder $query, string $tipe): Builder
    {
        return $query->where('tipe', $tipe);
    }
}
