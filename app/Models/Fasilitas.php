<?php

namespace App\Models;

use Database\Factories\FasilitasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $nama
 * @property string $jenis
 * @property string|null $deskripsi
 * @property int $kapasitas
 * @property bool $status_aktif
 * @property int|null $total_peminjaman
 * @property int|null $peminjaman_aktif
 * @property int|float $pendapatan_terverifikasi
 * @property-read Collection<int, FasilitasTarif> $tarif
 */
#[Fillable(['nama', 'jenis', 'deskripsi', 'kapasitas', 'status_aktif'])]
class Fasilitas extends Model implements HasMedia
{
    /** @use HasFactory<FasilitasFactory> */
    use HasFactory, InteractsWithMedia, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['nama', 'jenis', 'kapasitas', 'status_aktif'])
            ->logOnlyDirty()
            ->useLogName('fasilitas');
    }

    /**
     * Tarif bertingkat (reguler, pertandingan, harian, masuk).
     *
     * @return HasMany<FasilitasTarif, $this>
     */
    public function tarif(): HasMany
    {
        return $this->hasMany(FasilitasTarif::class)->orderBy('urutan')->orderBy('id');
    }

    /**
     * Tarif reguler yang dipakai sebagai nominal tagihan peminjaman.
     */
    public function tarifReguler(): ?FasilitasTarif
    {
        return $this->tarif
            ->firstWhere('tipe', FasilitasTarif::TIPE_REGULER);
    }

    /**
     * Tarif dasar untuk tagihan: reguler, lalu tiket masuk (kolam renang),
     * lalu baris pertama sebagai upaya terakhir.
     */
    public function tarifDasar(): ?FasilitasTarif
    {
        return $this->tarifReguler()
            ?? $this->tarif->firstWhere('tipe', FasilitasTarif::TIPE_MASUK)
            ?? $this->tarif->first();
    }

    /**
     * Nominal tagihan untuk satu sesi peminjaman.
     * Fallback 0 agar tidak pernah mengirim null ke kolom nominal.
     */
    public function getTarifPerSesiAttribute(): int
    {
        $dasar = $this->tarifDasar();

        return $dasar instanceof FasilitasTarif ? (int) $dasar->nominal : 0;
    }

    /**
     * Apakah fasilitas ini menggunakan skema tiket masuk per orang (mis. Kolam Renang).
     */
    public function isTiketMasuk(): bool
    {
        return $this->tarifDasar()?->tipe === FasilitasTarif::TIPE_MASUK;
    }

    /**
     * Apakah fasilitas ini disewakan per jam (tampilan grid jam 09:00–15:00).
     */
    public function isPerJam(): bool
    {
        return $this->tarifDasar()?->satuan === FasilitasTarif::SATUAN_JAM;
    }

    /**
     * Label siap tampil pada dropdown pemilihan fasilitas di halaman jadwal.
     *
     * Kolam Renang ditampilkan tanpa harga dan tanpa keterangan satuan,
     * sedangkan fasilitas lain menampilkan nominal beserta satuannya.
     */
    public function getLabelDropdownAttribute(): string
    {
        if ($this->isTiketMasuk()) {
            return $this->nama;
        }

        $dasar = $this->tarifDasar();

        // `??` sudah menangani $dasar null, jadi nullsafe `?->` di sini redundan
        // dan ditolak PHPStan (nullsafe.neverNull).
        return sprintf(
            '%s (Rp %s / %s)',
            $this->nama,
            number_format($dasar->nominal ?? 0, 0, ',', '.'),
            $dasar->satuan_label ?? 'sesi',
        );
    }

    /**
     * Nominal tagihan untuk slot tertentu.
     *
     * Jika slot terikat langsung ke baris tarif tertentu (mis. Anak Anak / Dewasa
     * pada Kolam Renang), nominal diambil dari tarif slot tersebut. Untuk tarif
     * bersatuan `jam`, nominal dikalikan durasi slot.
     */
    public function nominalUntukSlot(SlotSesi $slot): int
    {
        $tarif = $slot->fasilitas_tarif_id !== null
            ? ($slot->relationLoaded('tarif') ? $slot->tarif : $slot->tarif()->first())
            : $this->tarifDasar();

        if (! $tarif instanceof FasilitasTarif) {
            return 0;
        }

        if ($tarif->satuan !== FasilitasTarif::SATUAN_JAM) {
            return (int) $tarif->nominal;
        }

        return (int) $tarif->nominal * $this->durasiSlotJam($slot);
    }

    /**
     * Durasi slot dalam jam, minimal 1 agar tidak pernah menagih nol.
     */
    private function durasiSlotJam(SlotSesi $slot): int
    {
        $mulai = Carbon::parse($slot->jam_mulai);
        $selesai = Carbon::parse($slot->jam_selesai);

        return max(1, (int) $mulai->diffInHours($selesai));
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('foto')
            ->singleFile()
            ->useDisk('public');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->performOnCollections('foto')
            ->width(400)
            ->height(300);
    }

    /**
     * URL foto fasilitas, fallback ke foto Unsplash bertema olahraga jika belum ada unggahan.
     */
    public function getFotoUrlAttribute(): string
    {
        if ($this->hasMedia('foto')) {
            return $this->getFirstMediaUrl('foto');
        }

        $nama = strtolower($this->nama);

        return match (true) {
            str_contains($nama, 'badminton') => 'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?q=80&w=800&auto=format&fit=crop',
            str_contains($nama, 'tenis meja') || str_contains($nama, 'pingpong') => 'https://images.unsplash.com/photo-1534158914592-062992fbe900?q=80&w=800&auto=format&fit=crop',
            str_contains($nama, 'kolam renang') => 'https://images.unsplash.com/photo-1576013551627-0cc20b96c2a7?q=80&w=800&auto=format&fit=crop',
            str_contains($nama, 'sepak bola') => 'https://images.unsplash.com/photo-1574629810360-7efbbe195018?q=80&w=800&auto=format&fit=crop',
            str_contains($nama, 'panjat tebing') => 'https://images.unsplash.com/photo-1522163182402-834f871fd851?q=80&w=800&auto=format&fit=crop',
            str_contains($nama, 'tembak') => 'https://images.unsplash.com/photo-1595590424283-b8f17842773f?q=80&w=800&auto=format&fit=crop',
            str_contains($nama, 'basket') => 'https://images.unsplash.com/photo-1546519638-68e109498ffc?q=80&w=800&auto=format&fit=crop',
            str_contains($nama, 'volley') || str_contains($nama, 'voli') => 'https://images.unsplash.com/photo-1612872087720-bb876e2e67d1?q=80&w=800&auto=format&fit=crop',
            $this->jenis === 'outdoor' => 'https://images.unsplash.com/photo-1612872087720-bb876e2e67d1?q=80&w=800&auto=format&fit=crop',
            default => 'https://images.unsplash.com/photo-1546519638-68e109498ffc?q=80&w=800&auto=format&fit=crop',
        };
    }

    /**
     * @return HasMany<SlotSesi, $this>
     */
    public function slotSesi(): HasMany
    {
        return $this->hasMany(SlotSesi::class);
    }

    /**
     * @return HasMany<Peminjaman, $this>
     */
    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }

    /**
     * @return HasMany<BlokirSlot, $this>
     */
    public function blokirSlot(): HasMany
    {
        return $this->hasMany(BlokirSlot::class);
    }

    /**
     * Scope fasilitas yang aktif tampil di daftar publik.
     *
     * @param  Builder<Fasilitas>  $query
     * @return Builder<Fasilitas>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }
}
