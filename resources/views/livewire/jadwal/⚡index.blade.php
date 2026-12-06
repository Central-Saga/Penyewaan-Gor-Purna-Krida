<?php

use App\Models\BlokirSlot;
use App\Models\Fasilitas;
use App\Models\Peminjaman;
use App\Models\SlotSesi;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Jadwal')] class extends Component
{
    public int $fasilitasId = 0;

    public string $tanggal = '';

    public function mount(): void
    {
        $this->fasilitasId = (int) (Fasilitas::aktif()->orderBy('id')->first()?->id ?? 0);
        $this->tanggal = today()->toDateString();
    }

    #[Computed]
    public function fasilitasTerpilih(): ?Fasilitas
    {
        if ($this->fasilitasId === 0) {
            return null;
        }

        return Fasilitas::with('tarif')->find($this->fasilitasId);
    }

    /**
     * Status tiap slot untuk tanggal terpilih:
     * tersedia / terisi (booking aktif) / diblokir.
     *
     * @return array<int, array{id: int, nama: string, label: string, jam_singkat: string, rentang_jam: string, keterangan: ?string, nominal: ?int, satuan: ?string, status: string}>
     */
    #[Computed]
    public function slotGrid(): array
    {
        if ($this->fasilitasId === 0 || $this->tanggal === '') {
            return [];
        }

        $slots = SlotSesi::query()
            ->with('tarif')
            ->where('fasilitas_id', $this->fasilitasId)
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->get();

        $terisi = Peminjaman::query()
            ->where('fasilitas_id', $this->fasilitasId)
            ->whereDate('tanggal', $this->tanggal)
            ->whereIn('status', Peminjaman::STATUS_AKTIF)
            ->pluck('slot_sesi_id')
            ->all();

        $diblokir = BlokirSlot::query()
            ->where('fasilitas_id', $this->fasilitasId)
            ->whereDate('tanggal', $this->tanggal)
            ->pluck('slot_sesi_id')
            ->all();

        return $slots->map(fn (SlotSesi $slot): array => [
            'id' => $slot->id,
            'nama' => $slot->nama,
            'label' => $slot->label,
            'jam_singkat' => $slot->jam_singkat,
            'rentang_jam' => $slot->rentang_jam,
            'keterangan' => $slot->tarif?->keterangan,
            'nominal' => $slot->tarif?->nominal,
            'satuan' => $slot->tarif?->satuan_label,
            'status' => in_array($slot->id, $diblokir, true) ? 'diblokir'
                : (in_array($slot->id, $terisi, true) ? 'terisi' : 'tersedia'),
        ])->all();
    }

    public function pilihSlot(int $slotSesiId): void
    {
        $grid = collect($this->slotGrid)->firstWhere('id', $slotSesiId);

        if ($grid === null || $grid['status'] !== 'tersedia') {
            return;
        }

        $this->redirectRoute('peminjaman.create', [
            'fasilitas' => $this->fasilitasId,
            'slot' => $slotSesiId,
            'tanggal' => $this->tanggal,
        ], navigate: true);
    }

    public function render()
    {
        return $this->view([
            'daftarFasilitas' => Fasilitas::aktif()->with('tarif')->orderBy('id')->get(),
        ])->layout('layouts.app');
    }
}; ?>

<div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">{{ __('Jadwal & Ketersediaan Slot') }}</h1>
            <p class="text-secondary mb-0">{{ __('Pilih fasilitas dan tanggal untuk melihat ketersediaan jadwal.') }}</p>
        </div>
    </div>

    {{-- Highlight: Tata Cara + Unduh Template Surat Resmi (syarat utama pengajuan) --}}
    <div class="rounded-4 border border-primary border-opacity-50 bg-primary-subtle shadow-sm p-4 mb-4 d-flex flex-wrap gap-3 align-items-center">
        <div class="flex-grow-1">
            <h6 class="fw-bold text-primary-emphasis mb-1">
                <i class="bi bi-file-earmark-text me-1"></i> {{ __('Tata Cara Menyewa & Template Surat Resmi') }}
            </h6>
            <p class="text-secondary small mb-0">
                {{ __('Pengajuan sewa wajib dilampiri surat peminjaman resmi berkop instansi. Baca tata caranya dan unduh template surat terlebih dahulu.') }}
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('panduan') }}#alur" target="_blank" class="btn btn-outline-primary rounded-pill fw-semibold">
                <i class="bi bi-list-ol me-1"></i> {{ __('Tata Cara Menyewa') }}
            </a>
            <a href="{{ asset(config('gor.template_surat')) }}" download class="btn btn-primary rounded-pill fw-semibold">
                <i class="bi bi-download me-1"></i> {{ __('Unduh Template Surat (.docx)') }}
            </a>
        </div>
    </div>

    <div class="card border-0 rounded-4 shadow-sm mb-4">
        <div class="card-body p-4">
            <form wire:submit.prevent class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold" for="fasilitas">
                        <i class="bi bi-grid-3x3-gap me-1 text-primary"></i> {{ __('Fasilitas Gelanggang') }}
                    </label>
                    <select id="fasilitas" class="form-select" wire:model.live="fasilitasId">
                        @foreach ($daftarFasilitas as $f)
                            <option value="{{ $f->id }}">{{ $f->label_dropdown }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold" for="tanggal">
                        <i class="bi bi-calendar-date me-1 text-primary"></i> {{ __('Pilih Tanggal Sewa') }}
                    </label>
                    <input id="tanggal" type="date" class="form-control" wire:model.live="tanggal"
                           min="{{ today()->toDateString() }}">
                </div>
            </form>
        </div>
    </div>

    @if ($fasilitasId === 0)
        <div class="alert alert-light border rounded-4 text-center py-4">{{ __('Pilih fasilitas untuk melihat jadwal.') }}</div>
    @else
        @php($terpilih = $this->fasilitasTerpilih)
        @php($tanggalFormatted = \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y'))

        <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-header bg-transparent border-0 p-4 pb-2">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <h5 class="fw-bold text-dark mb-0">
                        @if ($terpilih?->isTiketMasuk())
                            {{ __('Pilihan Kategori (:tgl)', ['tgl' => $tanggalFormatted]) }}
                        @elseif ($terpilih?->isPerJam())
                            {{ __('Pilihan Jam Sewa (:tgl)', ['tgl' => $tanggalFormatted]) }}
                        @else
                            {{ __('Daftar Sesi (:tgl)', ['tgl' => $tanggalFormatted]) }}
                        @endif
                    </h5>
                    <div class="d-flex flex-wrap gap-2 small">
                        <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 rounded-pill px-2.5 py-1">
                            <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Tersedia (Bisa Disewa)
                        </span>
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary border-opacity-25 rounded-pill px-2.5 py-1">
                            <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Terisi / Dibooking
                        </span>
                        <span class="badge bg-danger-subtle text-danger border border-danger border-opacity-25 rounded-pill px-2.5 py-1">
                            <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Diblokir / Perawatan
                        </span>
                    </div>
                </div>
            </div>

            <div class="card-body p-4 pt-2" wire:key="grid-{{ $fasilitasId }}-{{ $tanggal }}">
                @if (count($this->slotGrid) === 0)
                    <div class="alert alert-light border rounded-4 text-center py-4 text-secondary mb-0">
                        <i class="bi bi-calendar-x fs-2 text-muted d-block mb-1"></i>
                        {{ __('Belum ada slot sesi yang dikonfigurasi untuk fasilitas ini.') }}
                    </div>
                @elseif ($terpilih?->isTiketMasuk())
                    {{-- Mode Kolam Renang: 2 kolom (Anak Anak & Dewasa) --}}
                    <div class="row g-3">
                        @foreach ($this->slotGrid as $slot)
                            <div class="col-md-6" wire:key="tiket-{{ $slot['id'] }}">
                                @if ($slot['status'] === 'tersedia')
                                    <button wire:click="pilihSlot({{ $slot['id'] }})"
                                            class="btn btn-outline-primary border-2 rounded-4 w-100 p-4 text-start shadow-sm d-flex flex-column justify-content-between h-100">
                                        <div class="d-flex justify-content-between align-items-center mb-3 w-100">
                                            <span class="badge bg-primary text-white rounded-pill px-3 py-1">{{ __('Tersedia') }}</span>
                                            <i class="bi bi-arrow-right-circle fs-4"></i>
                                        </div>
                                        <div class="mb-2">
                                            <div class="fw-bold fs-4 text-dark">{{ $slot['nama'] }}</div>
                                            @if ($slot['keterangan'])
                                                <div class="text-secondary small">{{ $slot['keterangan'] }}</div>
                                            @endif
                                        </div>
                                        <div class="d-flex justify-content-between align-items-end pt-2 border-top border-primary border-opacity-10 w-100">
                                            <div class="fw-bold fs-5 text-primary">
                                                Rp {{ number_format($slot['nominal'] ?? 0, 0, ',', '.') }}
                                                <span class="fw-normal small text-secondary">/ {{ $slot['satuan'] ?? 'orang' }}</span>
                                            </div>
                                            <div class="small text-primary fw-medium">{{ __('Klik untuk pesan') }}</div>
                                        </div>
                                    </button>
                                @elseif ($slot['status'] === 'terisi')
                                    <div class="p-4 border rounded-4 bg-light text-secondary d-flex flex-column justify-content-between h-100 opacity-75">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="badge bg-secondary text-white rounded-pill px-3 py-1">{{ __('Sudah Dipesan') }}</span>
                                            <i class="bi bi-lock-fill fs-5"></i>
                                        </div>
                                        <div class="mb-2">
                                            <div class="fw-bold fs-4 text-dark">{{ $slot['nama'] }}</div>
                                            @if ($slot['keterangan'])
                                                <div class="text-muted small">{{ $slot['keterangan'] }}</div>
                                            @endif
                                        </div>
                                        <div class="fw-semibold text-secondary">
                                            Rp {{ number_format($slot['nominal'] ?? 0, 0, ',', '.') }} / {{ $slot['satuan'] ?? 'orang' }}
                                        </div>
                                    </div>
                                @else
                                    <div class="p-4 border border-danger border-opacity-25 rounded-4 bg-danger-subtle text-danger d-flex flex-column justify-content-between h-100 opacity-75">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="badge bg-danger text-white rounded-pill px-3 py-1">{{ __('Diblokir') }}</span>
                                            <i class="bi bi-slash-circle-fill fs-5"></i>
                                        </div>
                                        <div class="mb-2">
                                            <div class="fw-bold fs-4 text-danger-emphasis">{{ $slot['nama'] }}</div>
                                            @if ($slot['keterangan'])
                                                <div class="small text-danger">{{ $slot['keterangan'] }}</div>
                                            @endif
                                        </div>
                                        <div class="small text-danger">{{ __('Tidak dapat dipesan') }}</div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @elseif ($terpilih?->isPerJam())
                    {{-- Mode Per Jam (09:00–15:00): grid tombol jam ringkas --}}
                    <p class="small text-secondary mb-3">
                        <i class="bi bi-clock me-1 text-primary"></i>
                        {{ __('Pilih jam mulai sewa (durasi 1 jam per slot, pukul 09:00–15:00 WITA):') }}
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($this->slotGrid as $slot)
                            @if ($slot['status'] === 'tersedia')
                                <button wire:click="pilihSlot({{ $slot['id'] }})"
                                        wire:key="jam-{{ $slot['id'] }}"
                                        class="btn btn-outline-primary border-2 rounded-3 px-3 py-2 text-center shadow-sm"
                                        style="min-width: 112px;">
                                    <div class="fw-bold fs-6 lh-sm">{{ $slot['jam_singkat'] }}</div>
                                    <div class="small opacity-75" style="font-size: 0.72rem;">{{ $slot['rentang_jam'] }}</div>
                                </button>
                            @elseif ($slot['status'] === 'terisi')
                                <button type="button" disabled
                                        wire:key="jam-{{ $slot['id'] }}"
                                        title="{{ __('Tidak Tersedia') }}"
                                        class="btn btn-secondary rounded-3 px-3 py-2 text-center opacity-75"
                                        style="min-width: 112px;">
                                    <div class="fw-bold fs-6 lh-sm">{{ $slot['jam_singkat'] }}</div>
                                    <div class="small" style="font-size: 0.72rem;">{{ __('Tidak Tersedia') }}</div>
                                </button>
                            @else
                                <button type="button" disabled
                                        wire:key="jam-{{ $slot['id'] }}"
                                        title="{{ __('Diblokir / Perawatan') }}"
                                        class="btn btn-danger rounded-3 px-3 py-2 text-center opacity-75"
                                        style="min-width: 112px;">
                                    <div class="fw-bold fs-6 lh-sm">{{ $slot['jam_singkat'] }}</div>
                                    <div class="small" style="font-size: 0.72rem;">{{ __('Diblokir') }}</div>
                                </button>
                            @endif
                        @endforeach
                    </div>
                @else
                    {{-- Mode Per Sesi (Tenis Meja & Badminton 3 jam) & Harian --}}
                    @php($colClass = count($this->slotGrid) === 4 ? 'col-sm-6 col-lg-3' : 'col-sm-6 col-lg-4')
                    <div class="row g-3">
                        @foreach ($this->slotGrid as $slot)
                            <div class="{{ $colClass }}" wire:key="sesi-{{ $slot['id'] }}">
                                @if ($slot['status'] === 'tersedia')
                                    <button wire:click="pilihSlot({{ $slot['id'] }})"
                                            class="btn btn-outline-primary border-2 rounded-4 w-100 p-3 text-start shadow-sm d-flex flex-column justify-content-between h-100">
                                        <div class="d-flex justify-content-between align-items-center mb-2 w-100">
                                            <span class="badge bg-primary text-white rounded-pill px-2.5">{{ __('Tersedia') }}</span>
                                            <i class="bi bi-arrow-right-circle fs-5"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold fs-6 text-dark">{{ $slot['label'] }}</div>
                                            <div class="small text-primary fw-medium">{{ __('Klik untuk pesan slot ini') }}</div>
                                        </div>
                                    </button>
                                @elseif ($slot['status'] === 'terisi')
                                    <div class="p-3 border rounded-4 bg-light text-secondary d-flex flex-column justify-content-between h-100 opacity-75">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-secondary text-white rounded-pill px-2.5">{{ __('Sudah Dipesan') }}</span>
                                            <i class="bi bi-lock-fill"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold fs-6 text-dark">{{ $slot['label'] }}</div>
                                            <div class="small text-muted">{{ __('Slot sedang terisi') }}</div>
                                        </div>
                                    </div>
                                @else
                                    <div class="p-3 border border-danger border-opacity-25 rounded-4 bg-danger-subtle text-danger d-flex flex-column justify-content-between h-100 opacity-75">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-danger text-white rounded-pill px-2.5">{{ __('Diblokir') }}</span>
                                            <i class="bi bi-slash-circle-fill"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold fs-6 text-danger-emphasis">{{ $slot['label'] }}</div>
                                            <div class="small text-danger">{{ __('Tidak dapat disewa') }}</div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
