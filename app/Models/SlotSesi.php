<?php

namespace App\Models;

use Database\Factories\SlotSesiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $fasilitas_id
 * @property int|null $fasilitas_tarif_id
 * @property string $nama
 * @property string $jam_mulai
 * @property string $jam_selesai
 * @property-read FasilitasTarif|null $tarif
 */
#[Fillable(['fasilitas_id', 'fasilitas_tarif_id', 'nama', 'jam_mulai', 'jam_selesai'])]
class SlotSesi extends Model
{
    /** @use HasFactory<SlotSesiFactory> */
    use HasFactory;

    protected $table = 'slot_sesi';

    /**
     * @return BelongsTo<Fasilitas, $this>
     */
    public function fasilitas(): BelongsTo
    {
        return $this->belongsTo(Fasilitas::class);
    }

    /**
     * Tarif spesifik yang terikat pada slot ini (mis. kategori tiket masuk Kolam Renang).
     *
     * @return BelongsTo<FasilitasTarif, $this>
     */
    public function tarif(): BelongsTo
    {
        return $this->belongsTo(FasilitasTarif::class, 'fasilitas_tarif_id');
    }

    /**
     * Jam mulai singkat format HH:MM (mis. "09:00").
     */
    public function getJamSingkatAttribute(): string
    {
        return substr($this->jam_mulai, 0, 5);
    }

    /**
     * Rentang jam singkat format HH:MM–HH:MM (mis. "06:00–09:00").
     */
    public function getRentangJamAttribute(): string
    {
        return substr($this->jam_mulai, 0, 5).'–'.substr($this->jam_selesai, 0, 5);
    }

    /**
     * Label siap tampil, mis. "Pagi (06:00–09:00)" atau "Anak Anak" untuk tiket masuk.
     */
    public function getLabelAttribute(): string
    {
        if ($this->fasilitas_tarif_id !== null && $this->tarif?->tipe === FasilitasTarif::TIPE_MASUK) {
            return $this->nama;
        }

        return "{$this->nama} ({$this->rentang_jam})";
    }
}
