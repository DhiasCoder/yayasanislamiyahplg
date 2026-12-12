<?php

namespace App\Livewire\Superadmin;

use App\Models\Yayasan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

#[Layout('superadmin.layouts.app')]
class YayasanManager extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    // Seleksi Massal
    public array $selectedYayasans = [];
    public bool $selectAll = false;

    // State Modal
    public bool $showModal = false;
    public bool $editMode = false;
    public ?int $yayasanId = null;

    // State Konfirmasi Hapus
    public bool $confirmingDelete = false;
    public ?int $deleteId = null;
    public bool $confirmingBulkDelete = false;

    // Field Form
    public string $nama_yayasan = '';
    public string $email = '';
    public string $telepon = '';
    public string $alamat = '';
    public $logo;
    public ?string $existingLogo = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
        $this->selectedYayasans = [];
        $this->selectAll = false;
    }

    public function updatingPage(): void
    {
        $this->selectedYayasans = [];
        $this->selectAll = false;
    }

    public function updatedSelectedYayasans(): void
    {
        $currentIds = $this->getCurrentPageIds();
        $this->selectAll = count($currentIds) > 0
            && count(array_diff($currentIds, array_map('intval', $this->selectedYayasans))) === 0;
    }

    public function toggleSelectAll(): void
    {
        if ($this->selectAll) {
            $this->selectedYayasans = array_map('strval', $this->getCurrentPageIds());
        } else {
            $this->selectedYayasans = [];
        }
    }

    private function getCurrentPageIds(): array
    {
        return Yayasan::query()
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('nama_yayasan', 'like', '\%' . $this->search . '%')
                        ->orWhere('email', 'like', '%' . $this->search . '%')
                        ->orWhere('telepon', 'like', '%' . $this->search . '%')
                        ->orWhere('alamat', 'like', '%' . $this->search . '%');
                });
            })
            ->latest()
            ->paginate(10)
            ->pluck('id')
            ->map(fn($id) => (int)$id)
            ->toArray();
    }

    public function resetForm(): void
    {
        $this->reset([
            'yayasanId',
            'nama_yayasan',
            'email',
            'telepon',
            'alamat',
            'logo',
            'existingLogo',
            'editMode',
        ]);
        $this->resetValidation();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $this->logo = null;

        $yayasan = Yayasan::findOrFail($id);

        $this->yayasanId    = $yayasan->id;
        $this->nama_yayasan = $yayasan->nama_yayasan;
        $this->email        = $yayasan->email ?? '';
        $this->telepon      = $yayasan->telepon ?? '';
        $this->alamat       = $yayasan->alamat ?? '';
        $this->existingLogo = $yayasan->logo;

        $this->editMode  = true;
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'nama_yayasan' => ['required', 'string', 'max:255'],
            'email'        => [
                'nullable',
                'email',
                'max:255',
                Rule::unique(Yayasan::class, 'email')->ignore($this->yayasanId),
            ],
            'telepon'      => ['nullable', 'string', 'max:30'],
            'alamat'       => ['nullable', 'string', 'max:500'],
            'logo'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nama_yayasan.required' => 'Nama yayasan wajib diisi.',
            'email.email'           => 'Format email tidak valid.',
            'email.unique'          => 'Email ini sudah digunakan oleh yayasan lain.',
            'logo.image'            => 'File logo harus berupa gambar.',
            'logo.mimes'            => 'Format logo harus JPG, JPEG, PNG, atau WEBP.',
            'logo.max'              => 'Ukuran logo maksimal 2 MB.',
        ]);

        $logoPath = $this->existingLogo;

        if ($this->logo) {
            if ($this->existingLogo && Storage::disk('public')->exists($this->existingLogo)) {
                Storage::disk('public')->delete($this->existingLogo);
            }
            $logoPath = $this->logo->store('yayasan/logo', 'public');
        }

        $data = [
            'nama_yayasan' => $validated['nama_yayasan'],
            'email'        => $validated['email'] ?: null,
            'telepon'      => $validated['telepon'] ?: null,
            'alamat'       => $validated['alamat'] ?: null,
            'logo'         => $logoPath,
        ];

        if ($this->editMode && $this->yayasanId) {
            Yayasan::findOrFail($this->yayasanId)->update($data);
            session()->flash('success', 'Data yayasan berhasil diperbarui.');
        } else {
            Yayasan::create($data);
            session()->flash('success', 'Data yayasan baru berhasil ditambahkan.');
        }

        $this->showModal = false;
        $this->reset(['yayasanId', 'nama_yayasan', 'email', 'telepon', 'alamat', 'logo', 'existingLogo', 'editMode']);
    }

    public function removeLogo(): void
    {
        if ($this->editMode && $this->yayasanId && $this->existingLogo) {
            $yayasan = Yayasan::findOrFail($this->yayasanId);

            if (Storage::disk('public')->exists($this->existingLogo)) {
                Storage::disk('public')->delete($this->existingLogo);
            }

            $yayasan->update(['logo' => null]);
            $this->existingLogo = null;
        }

        $this->logo = null;
    }

    public function confirmDelete(int $id): void
    {
        $this->deleteId = $id;
        $this->confirmingDelete = true;
    }

    public function deleteConfirmed(): void
    {
        if (!$this->deleteId) {
            return;
        }

        $yayasan = Yayasan::withCount('sekolahs')->findOrFail($this->deleteId);

        if ($yayasan->sekolahs_count > 0) {
            session()->flash('error', "Yayasan \"{$yayasan->nama_yayasan}\" tidak dapat dihapus karena masih menaungi {$yayasan->sekolahs_count} unit sekolah.");
            $this->confirmingDelete = false;
            $this->deleteId = null;
            return;
        }

        if ($yayasan->logo && Storage::disk('public')->exists($yayasan->logo)) {
            Storage::disk('public')->delete($yayasan->logo);
        }

        $yayasan->delete();

        $this->selectedYayasans = array_values(array_diff($this->selectedYayasans, [(string) $this->deleteId]));
        $this->confirmingDelete = false;
        $this->deleteId = null;

        session()->flash('success', 'Data yayasan berhasil dihapus.');
    }

    public function confirmBulkDelete(): void
    {
        if (count($this->selectedYayasans) === 0) {
            return;
        }

        $this->confirmingBulkDelete = true;
    }

    public function deleteSelectedConfirmed(): void
    {
        $ids = array_map('intval', $this->selectedYayasans);
        $yayasans = Yayasan::withCount('sekolahs')->whereIn('id', $ids)->get();

        $deletedCount = 0;
        $skippedCount = 0;

        foreach ($yayasans as $yayasan) {
            if ($yayasan->sekolahs_count > 0) {
                $skippedCount++;
                continue;
            }

            if ($yayasan->logo && Storage::disk('public')->exists($yayasan->logo)) {
                Storage::disk('public')->delete($yayasan->logo);
            }

            $yayasan->delete();
            $deletedCount++;
        }

        $this->selectedYayasans = [];
        $this->selectAll = false;
        $this->confirmingBulkDelete = false;

        if ($deletedCount > 0 && $skippedCount > 0) {
            session()->flash('success', "{$deletedCount} yayasan berhasil dihapus, {$skippedCount} yayasan dilewati karena masih memiliki unit sekolah.");
        } elseif ($deletedCount > 0) {
            session()->flash('success', "{$deletedCount} yayasan terpilih berhasil dihapus.");
        } else {
            session()->flash('error', 'Semua yayasan yang dipilih masih menaungi unit sekolah sehingga tidak dapat dihapus.');
        }
    }

    public function render()
    {
        $yayasanList = Yayasan::withCount('sekolahs')
            ->with(['sekolahs:id,yayasan_id,nama_sekolah,jenjang'])
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('nama_yayasan', 'like', '\%' . $this->search . '%')
                        ->orWhere('email', 'like', '%' . $this->search . '%')
                        ->orWhere('telepon', 'like', '%' . $this->search . '%')
                        ->orWhere('alamat', 'like', '%' . $this->search . '%');
                });
            })
            ->latest()
            ->paginate(10);

        return view('livewire.superadmin.yayasan-manager', [
            'yayasanList' => $yayasanList,
        ]);
    }
}
