<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Fasilitas;
use App\Models\FasilitasTarif;

new #[Title('Form Fasilitas')] class extends Component
{
    use WithFileUploads;

    public ?Fasilitas $fasilitas = null;

    public string $nama = '';
    public string $jenis = 'indoor';
    public string $deskripsi = '';
    public int|string $kapasitas = 20;
    public bool $statusAktif = true;

    /**
     * Baris tarif yang sedang diedit.
     *
     * @var list<array{tipe: string, satuan: string, durasi_jam: int|string|null, nominal: int|string, keterangan: string}>
     */
    public array $tarif = [];

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $foto;

    public function mount(?Fasilitas $fasilitas = null): void
    {
        if ($fasilitas?->exists) {
            $this->fasilitas = $fasilitas;
            $this->nama = $fasilitas->nama;
            $this->jenis = $fasilitas->jenis;
            $this->deskripsi = $fasilitas->deskripsi ?? '';
            $this->kapasitas = $fasilitas->kapasitas;
            $this->statusAktif = $fasilitas->status_aktif;

            $this->tarif = $fasilitas->tarif
                ->map(fn (FasilitasTarif $baris): array => [
                    'tipe' => $baris->tipe,
                    'satuan' => $baris->satuan,
                    'durasi_jam' => $baris->durasi_jam,
                    'nominal' => $baris->nominal,
                    'keterangan' => $baris->keterangan ?? '',
                ])
                ->all();

            return;
        }

        // Fasilitas baru: satu baris tarif reguler per sesi sebagai awalan.
        $this->tarif = [$this->barisKosong()];
    }

    /**
     * @return array{tipe: string, satuan: string, durasi_jam: int|string|null, nominal: int|string, keterangan: string}
     */
    private function barisKosong(): array
    {
        return [
            'tipe' => FasilitasTarif::TIPE_REGULER,
            'satuan' => FasilitasTarif::SATUAN_JAM,
            'durasi_jam' => null,
            'nominal' => 50000,
            'keterangan' => '',
        ];
    }

    public function tambahTarif(): void
    {
        $this->tarif[] = $this->barisKosong();
    }

    public function hapusTarif(int $index): void
    {
        unset($this->tarif[$index]);
        $this->tarif = array_values($this->tarif);
    }

    public function simpan(): void
    {
        $this->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'in:indoor,outdoor'],
            'deskripsi' => ['nullable', 'string'],
            'kapasitas' => ['required', 'integer', 'min:1'],
            'statusAktif' => ['boolean'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'tarif' => ['required', 'array', 'min:1'],
            'tarif.*.tipe' => ['required', 'in:reguler,pertandingan,harian,masuk'],
            'tarif.*.satuan' => ['required', 'in:jam,sesi,hari,orang,bulan'],
            'tarif.*.durasi_jam' => ['nullable', 'integer', 'min:1', 'max:24'],
            'tarif.*.nominal' => ['required', 'integer', 'min:0'],
            'tarif.*.keterangan' => ['nullable', 'string', 'max:150'],
        ], [], [
            'tarif.*.tipe' => __('tipe tarif'),
            'tarif.*.satuan' => __('satuan'),
            'tarif.*.nominal' => __('nominal'),
        ]);

        // Nominal tagihan peminjaman dibaca dari tarif reguler, atau tiket
        // masuk bila fasilitas tidak menjual sesi (mis. kolam renang).
        // Cukup pastikan ada minimal satu baris bertipe reguler atau masuk.
        $punyaDasar = collect($this->tarif)->contains(
            fn (array $baris): bool => in_array($baris['tipe'], [
                FasilitasTarif::TIPE_REGULER,
                FasilitasTarif::TIPE_MASUK,
            ], true)
        );

        if (! $punyaDasar) {
            $this->addError('tarif', __('Minimal satu baris tarif bertipe reguler atau tiket masuk diperlukan.'));

            return;
        }

        $data = [
            'nama' => $this->nama,
            'jenis' => $this->jenis,
            'deskripsi' => $this->deskripsi ?: null,
            'kapasitas' => $this->kapasitas,
            'status_aktif' => $this->statusAktif,
        ];

        if ($this->fasilitas?->exists) {
            $this->fasilitas->update($data);
            $fasilitas = $this->fasilitas;
            $pesan = __('Fasilitas berhasil diperbarui.');
        } else {
            $fasilitas = Fasilitas::create($data);
            $pesan = __('Fasilitas berhasil ditambahkan.');
        }

        // Tulis ulang seluruh baris tarif agar konsisten dengan form.
        $fasilitas->tarif()->delete();

        foreach ($this->tarif as $urutan => $baris) {
            $fasilitas->tarif()->create([
                'tipe' => $baris['tipe'],
                'satuan' => $baris['satuan'],
                'durasi_jam' => filled($baris['durasi_jam']) ? (int) $baris['durasi_jam'] : null,
                'nominal' => (int) $baris['nominal'],
                'keterangan' => filled($baris['keterangan']) ? $baris['keterangan'] : null,
                'urutan' => $urutan,
            ]);
        }

        if ($this->foto) {
            $fasilitas->clearMediaCollection('foto');
            $fasilitas->addMedia($this->foto->getRealPath())
                ->usingName($this->nama)
                ->usingFileName($this->foto->hashName())
                ->toMediaCollection('foto', 'public');
        }

        session()->flash('status', $pesan);

        $this->redirectRoute('panel.fasilitas.index', navigate: true);
    }

    public function render()
    {
        return $this->view()
            ->layout('layouts.app');
    }
}; ?>

<div>
    <h1 class="h4 fw-bold mb-4">
        {{ $fasilitas?->exists ? __('Ubah Fasilitas') : __('Tambah Fasilitas') }}
    </h1>

    <form wire:submit="simpan" class="row g-3" style="max-width: 860px;">
        <div class="col-md-6">
            <label for="nama" class="form-label">{{ __('Nama') }}</label>
            <input id="nama" type="text" class="form-control @error('nama') is-invalid @enderror"
                   wire:model="nama" required>
            @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6">
            <label for="jenis" class="form-label">{{ __('Jenis') }}</label>
            <select id="jenis" class="form-select" wire:model="jenis">
                <option value="indoor">{{ __('Indoor') }}</option>
                <option value="outdoor">{{ __('Outdoor') }}</option>
            </select>
        </div>

        <div class="col-12">
            <label for="deskripsi" class="form-label">{{ __('Deskripsi') }}</label>
            <textarea id="deskripsi" class="form-control" rows="3" wire:model="deskripsi"></textarea>
            @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6">
            <label for="kapasitas" class="form-label">{{ __('Kapasitas (orang)') }}</label>
            <input id="kapasitas" type="number" min="1" class="form-control @error('kapasitas') is-invalid @enderror"
                   wire:model="kapasitas" required>
            @error('kapasitas')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
            <hr class="my-2">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h2 class="h6 fw-bold mb-1">{{ __('Tarif') }}</h2>
                    <p class="small text-secondary mb-0">
                        {{ __('Satu fasilitas bisa punya beberapa tarif: reguler, pertandingan, sewa harian, atau tiket masuk. Tarif reguler dipakai sebagai nominal tagihan peminjaman.') }}
                    </p>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="tambahTarif">
                    <i class="bi bi-plus-lg me-1"></i> {{ __('Tambah Baris') }}
                </button>
            </div>

            @error('tarif')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror

            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th style="width: 20%;">{{ __('Tipe') }}</th>
                            <th style="width: 20%;">{{ __('Satuan') }}</th>
                            <th style="width: 15%;">{{ __('Durasi (jam)') }}</th>
                            <th style="width: 20%;">{{ __('Nominal (Rp)') }}</th>
                            <th style="width: 20%;">{{ __('Keterangan') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tarif as $index => $baris)
                            <tr wire:key="tarif-{{ $index }}">
                                <td>
                                    <select class="form-select form-select-sm" wire:model="tarif.{{ $index }}.tipe">
                                        <option value="reguler">{{ __('Reguler') }}</option>
                                        <option value="pertandingan">{{ __('Pertandingan') }}</option>
                                        <option value="harian">{{ __('Sewa Harian') }}</option>
                                        <option value="masuk">{{ __('Tiket Masuk') }}</option>
                                    </select>
                                    @error("tarif.$index.tipe")<div class="text-danger small">{{ $message }}</div>@enderror
                                </td>
                                <td>
                                    <select class="form-select form-select-sm" wire:model="tarif.{{ $index }}.satuan">
                                        <option value="jam">{{ __('per jam') }}</option>
                                        <option value="sesi">{{ __('per sesi') }}</option>
                                        <option value="hari">{{ __('per hari') }}</option>
                                        <option value="orang">{{ __('per orang') }}</option>
                                        <option value="bulan">{{ __('per bulan') }}</option>
                                    </select>
                                    @error("tarif.$index.satuan")<div class="text-danger small">{{ $message }}</div>@enderror
                                </td>
                                <td>
                                    <input type="number" min="1" max="24" class="form-control form-control-sm"
                                           placeholder="{{ __('opsional') }}"
                                           wire:model="tarif.{{ $index }}.durasi_jam">
                                    @error("tarif.$index.durasi_jam")<div class="text-danger small">{{ $message }}</div>@enderror
                                </td>
                                <td>
                                    <input type="number" min="0" step="1000" class="form-control form-control-sm"
                                           wire:model="tarif.{{ $index }}.nominal">
                                    @error("tarif.$index.nominal")<div class="text-danger small">{{ $message }}</div>@enderror
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm" maxlength="150"
                                           placeholder="{{ __('mis. 4 kali per bulan') }}"
                                           wire:model="tarif.{{ $index }}.keterangan">
                                    @error("tarif.$index.keterangan")<div class="text-danger small">{{ $message }}</div>@enderror
                                </td>
                                <td class="text-end">
                                    @if (count($tarif) > 1)
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                wire:click="hapusTarif({{ $index }})"
                                                wire:confirm="{{ __('Hapus baris tarif ini?') }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-12">
            <label for="foto" class="form-label">{{ __('Foto (JPG/PNG, maks 2MB)') }}</label>
            <input id="foto" type="file" accept="image/jpeg,image/png"
                   class="form-control @error('foto') is-invalid @enderror" wire:model="foto">
            @error('foto')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12 form-check form-switch">
            <input id="statusAktif" type="checkbox" class="form-check-input" role="switch" wire:model="statusAktif">
            <label class="form-check-label" for="statusAktif">{{ __('Fasilitas aktif (tampil di daftar publik)') }}</label>
        </div>

        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                {{ __('Simpan') }}
            </button>
            <a href="{{ route('panel.fasilitas.index') }}" class="btn btn-secondary">{{ __('Batal') }}</a>
        </div>
    </form>
</div>
