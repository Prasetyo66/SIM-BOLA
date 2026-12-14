<?php

use App\Models\Court;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;
    use WithFileUploads;

    public $courtId, $name, $category = 'Futsal', $price_per_hour, $status = 'available', $description;
    public $image, $existingImage;
    public $isEdit = false;

    protected $rules = [
        'name' => 'required|string|max:100',
        'category' => 'required|string',
        'price_per_hour' => 'required|numeric|min:0',
        'status' => 'required|in:available,maintenance',
        'description' => 'nullable|string',
        'image' => 'nullable|image|max:2048',
    ];

    public function create(): void
    {
        $this->authorize('court.create');
        $this->reset(['courtId', 'name', 'price_per_hour', 'description', 'image', 'existingImage']);
        $this->category = 'Futsal';
        $this->status = 'available';
        $this->isEdit = false;
        $this->resetErrorBag();
        Flux::modal('court-modal')->show();
    }

    public function edit(Court $court): void
    {
        $this->authorize('court.edit');
        $this->courtId = $court->id;
        $this->name = $court->name;
        $this->category = $court->category;
        $this->price_per_hour = $court->price_per_hour;
        $this->status = $court->status;
        $this->description = $court->description;
        $this->existingImage = $court->image_path;
        $this->image = null;
        $this->isEdit = true;
        $this->resetErrorBag();
        Flux::modal('court-modal')->show();
    }

    public function save(): void
    {
        $this->validate();
        $this->authorize($this->isEdit ? 'court.edit' : 'court.create');

        $court = $this->isEdit
            ? Court::findOrFail($this->courtId)
            : new Court();

        $court->name = $this->name;
        $court->category = $this->category;
        $court->price_per_hour = $this->price_per_hour;
        $court->status = $this->status;
        $court->description = $this->description;

        if ($this->image) {
            if ($this->existingImage) {
                Storage::disk('public')->delete($this->existingImage);
            }
            $court->image_path = $this->image->store('courts', 'public');
        }

        $court->save();

        $this->reset(['image', 'existingImage']);
        Flux::modal('court-modal')->close();
        Flux::toast('Data lapangan berhasil disimpan.');
    }

    public function delete(Court $court): void
    {
        $this->authorize('court.delete');
        if ($court->image_path) {
            Storage::disk('public')->delete($court->image_path);
        }
        $court->delete();
        Flux::toast('Data lapangan dihapus.');
    }

    public function with(): array
    {
        return [
            'courts' => Court::latest()->paginate(10),
        ];
    }
};
?>

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <flux:heading size="xl" class="text-zinc-900 dark:text-zinc-100">Manajemen Lapangan</flux:heading>
            <flux:subheading class="text-zinc-600 dark:text-zinc-400">
                Kelola daftar lapangan, tarif sewa per jam, dan status operasional.
            </flux:subheading>
        </div>

        @can('court.create')
            <flux:button variant="primary" class="min-h-11 shrink-0" wire:click="create">
                + Tambah Lapangan
            </flux:button>
        @endcan
    </div>

    {{-- Tabel Data Lapangan --}}
    <flux:card class="p-0 overflow-hidden bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 shadow-none">
        <div class="px-6 py-3">
            <flux:table :paginate="$courts">
                <flux:table.columns>
                    <flux:table.column class="min-w-64 text-zinc-700 dark:text-zinc-300">Nama Lapangan</flux:table.column>
                    <flux:table.column class="w-36 whitespace-nowrap text-zinc-700 dark:text-zinc-300">Kategori</flux:table.column>
                    <flux:table.column class="w-40 whitespace-nowrap text-zinc-700 dark:text-zinc-300">Harga / Jam</flux:table.column>
                    <flux:table.column class="w-32 whitespace-nowrap text-zinc-700 dark:text-zinc-300">Status</flux:table.column>
                    <flux:table.column class="w-54 whitespace-nowrap text-zinc-700 dark:text-zinc-300">
                    <div style="text-align: center; padding-left: 6.5rem;">Aksi</div>
                </flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($courts as $court)
                        <flux:table.row :key="$court->id" class="border-zinc-200 dark:border-zinc-800 hover:bg-zinc-50/70 dark:hover:bg-zinc-800/50 transition-colors">
                            <flux:table.cell>
                                <div class="flex items-center gap-3.5 max-w-sm">
                                    @if ($court->image_path)
                                        <img
                                            src="{{ asset('storage/' . $court->image_path) }}"
                                            alt="{{ $court->name }}"
                                            class="w-14 h-10 rounded-lg object-cover border border-zinc-200 dark:border-zinc-700 shrink-0"
                                        />
                                    @else
                                        <div class="w-14 h-10 rounded-lg border border-dashed border-zinc-300 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 flex items-center justify-center text-[10px] text-zinc-500 dark:text-zinc-400 shrink-0">
                                            No Foto
                                        </div>
                                    @endif

                                    <div class="min-w-0 flex-1">
                                        <div class="font-semibold text-zinc-900 dark:text-zinc-100 truncate">{{ $court->name }}</div>
                                        @if ($court->description)
                                            <div class="text-xs text-zinc-600 dark:text-zinc-400 mt-0.5 truncate">
                                                {{ $court->description }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </flux:table.cell>

                            <flux:table.cell class="text-zinc-700 dark:text-zinc-300 whitespace-nowrap">
                                {{ $court->category }}
                            </flux:table.cell>

                            <flux:table.cell class="font-semibold tabular-nums text-zinc-900 dark:text-zinc-100 whitespace-nowrap">
                                Rp {{ number_format((float) $court->price_per_hour, 0, ',', '.') }}
                            </flux:table.cell>

                            <flux:table.cell class="whitespace-nowrap">
                                <flux:badge size="sm" :color="$court->status === 'available' ? 'green' : 'amber'">
                                    {{ $court->status === 'available' ? 'Tersedia' : 'Maintenance' }}
                                </flux:badge>
                            </flux:table.cell>

                            <flux:table.cell align="end" class="whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-2">
                                    @can('court.edit')
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            class="min-h-10"
                                            wire:click="edit({{ $court->id }})"
                                        >
                                            Edit
                                        </flux:button>
                                    @endcan

                                    @can('court.delete')
                                        <flux:button
                                            size="sm"
                                            variant="danger"
                                            class="min-h-10"
                                            wire:click="delete({{ $court->id }})"
                                            wire:confirm="Yakin hapus lapangan {{ $court->name }}?"
                                        >
                                            Hapus
                                        </flux:button>
                                    @endcan
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-12 text-center">
                                <div class="space-y-1 text-zinc-600 dark:text-zinc-400">
                                    <div class="font-medium text-zinc-700 dark:text-zinc-300">Belum ada data lapangan</div>
                                    <div class="text-xs">Klik tombol "Tambah Lapangan" untuk menambahkan data baru.</div>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </flux:card>

    {{-- Modal Form Lapangan --}}
    <flux:modal name="court-modal" class="w-full max-w-lg bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800">
        <form wire:submit="save" class="space-y-5">
            <div class="space-y-1">
                <flux:heading size="lg" class="text-zinc-900 dark:text-zinc-100">
                    {{ $isEdit ? 'Edit Lapangan' : 'Tambah Lapangan Baru' }}
                </flux:heading>
                <flux:subheading class="text-zinc-600 dark:text-zinc-400">
                    Lengkapi detail informasi lapangan dan tarif sewa per jam.
                </flux:subheading>
            </div>

            <div class="space-y-4">
                <div>
                    <flux:input label="Nama Lapangan" wire:model="name" placeholder="Contoh: Lapangan A" />
                    <flux:error name="name" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <flux:select label="Kategori Olahraga" wire:model="category">
                            <flux:select.option value="Futsal">Futsal</flux:select.option>
                            <flux:select.option value="Badminton">Badminton</flux:select.option>
                            <flux:select.option value="Mini Soccer">Mini Soccer</flux:select.option>
                        </flux:select>
                        <flux:error name="category" />
                    </div>

                    <div>
                        <flux:input label="Harga per Jam (Rp)" type="number" wire:model="price_per_hour" placeholder="Contoh: 150000" />
                        <flux:error name="price_per_hour" />
                    </div>
                </div>

                <div>
                    <flux:radio.group label="Status Operasional" wire:model="status">
                        <flux:radio value="available" label="Tersedia" />
                        <flux:radio value="maintenance" label="Maintenance" />
                    </flux:radio.group>
                    <flux:error name="status" />
                </div>

                <div class="space-y-2">
                    <flux:input
                        type="file"
                        label="Foto Lapangan (JPG/PNG, maks 2MB)"
                        wire:model="image"
                        accept="image/*"
                    />
                    <flux:error name="image" />

                    @if ($image && method_exists($image, 'temporaryUrl'))
                        <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-2">
                            <img
                                src="{{ $image->temporaryUrl() }}"
                                alt="Preview Foto Lapangan"
                                class="w-full h-36 rounded-lg object-cover"
                            />
                        </div>
                    @elseif ($existingImage)
                        <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-2">
                            <img
                                src="{{ asset('storage/' . $existingImage) }}"
                                alt="Foto Lapangan"
                                class="w-full h-36 rounded-lg object-cover"
                            />
                        </div>
                    @endif
                </div>

                <div>
                    <flux:textarea label="Keterangan" wire:model="description" rows="2" placeholder="Opsional..." />
                    <flux:error name="description" />
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                <flux:modal.close>
                    <flux:button variant="ghost" class="min-h-11">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled" wire:target="save,image">
                    Simpan
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>