<?php

use Flux\Flux;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

new class extends Component {
    public $roleId, $name;
    public $selectedPermissions = [];
    public $isEdit = false;

    public function create(): void
    {
        $this->authorize('rbac.manage');
        $this->reset(['roleId', 'name', 'selectedPermissions']);
        $this->isEdit = false;
        $this->resetErrorBag();
        Flux::modal('role-modal')->show();
    }

    public function edit(Role $role): void
    {
        $this->authorize('rbac.manage');
        $this->roleId = $role->id;
        $this->name = $role->name;
        $this->selectedPermissions = $role->permissions->pluck('name')->toArray();
        $this->isEdit = true;
        $this->resetErrorBag();
        Flux::modal('role-modal')->show();
    }

    public function save(): void
    {
        $this->authorize('rbac.manage');
        $this->validate([
            'name' => 'required|string|unique:roles,name,' . $this->roleId,
            'selectedPermissions' => 'array',
        ]);

        $role = Role::updateOrCreate(['id' => $this->roleId], ['name' => $this->name]);
        $role->syncPermissions($this->selectedPermissions);

        Flux::modal('role-modal')->close();
        Flux::toast('Role & Hak Akses berhasil diperbarui.');
    }

    public function delete(Role $role): void
    {
        $this->authorize('rbac.manage');
        if ($role->name === 'super_admin') {
            Flux::toast('Role Super Admin tidak dapat dihapus.', variant: 'danger');
            return;
        }
        $role->delete();
        Flux::toast('Role berhasil dihapus.');
    }

    public function with(): array
    {
        return [
            'roles' => Role::with('permissions')->get(),
            'allPermissions' => Permission::all(),
        ];
    }
};
?>

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <flux:heading size="xl" class="text-zinc-900 dark:text-zinc-100">Role Base Access Control</flux:heading>
        </div>

        <flux:button variant="primary" class="min-h-11 shrink-0" wire:click="create">
            Tambah Role
        </flux:button>
    </div>

    {{-- Tabel Data Role --}}
    <flux:card class="p-0 overflow-hidden bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 shadow-none">
        <div class="px-6 py-2">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column class="w-48 text-zinc-700 dark:text-zinc-300">Nama Role</flux:table.column>
                    <flux:table.column class="text-zinc-700 dark:text-zinc-300">Hak Akses (Permissions)</flux:table.column>
                    <flux:table.column class="w-54 whitespace-nowrap text-zinc-700 dark:text-zinc-300">
                    <div style="text-align: center; padding-left: 7.5rem;">Aksi</div>
                </flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($roles as $role)
                        <flux:table.row :key="$role->id" class="border-zinc-200 dark:border-zinc-800 hover:bg-zinc-50/70 dark:hover:bg-zinc-800/50 transition-colors">
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100 align-top">
                                {{ $role->name }}
                            </flux:table.cell>

                            <flux:table.cell>
                                @if ($role->permissions->isNotEmpty())
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($role->permissions as $perm)
                                            <flux:badge size="sm" color="zinc">{{ $perm->name }}</flux:badge>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-xs text-zinc-600 dark:text-zinc-400">Belum ada hak akses</span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell align="end" class="align-top">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        class="min-h-10"
                                        wire:click="edit({{ $role->id }})"
                                    >
                                        Edit
                                    </flux:button>

                                    @if ($role->name !== 'super_admin')
                                        <flux:button
                                            size="sm"
                                            variant="danger"
                                            class="min-h-10"
                                            wire:click="delete({{ $role->id }})"
                                            wire:confirm="Yakin ingin menghapus role {{ $role->name }}?"
                                        >
                                            Hapus
                                        </flux:button>
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="3" class="py-12 text-center">
                                <div class="space-y-1 text-zinc-600 dark:text-zinc-400">
                                    <div class="font-medium text-zinc-700 dark:text-zinc-300">Belum ada data role</div>
                                    <div class="text-xs">Klik tombol "+ Tambah Role" untuk menambahkan peran baru.</div>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </flux:card>

    {{-- Modal Form Role & Permission --}}
    <flux:modal name="role-modal" class="w-full max-w-lg bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800">
        <form wire:submit="save" class="space-y-5">
            <div class="space-y-1">
                <flux:heading size="lg" class="text-zinc-900 dark:text-zinc-100">
                    {{ $isEdit ? 'Edit Role & Permission' : 'Buat Role Baru' }}
                </flux:heading>
                <flux:subheading class="text-zinc-600 dark:text-zinc-400">
                    Tentukan nama peran dan centang hak akses yang diperbolehkan.
                </flux:subheading>
            </div>

            <div class="space-y-4">
                <flux:input
                    label="Nama Role"
                    wire:model="name"
                    placeholder="Contoh: kasir"
                    :disabled="$name === 'super_admin'"
                />

                <flux:checkbox.group wire:model="selectedPermissions" label="Pilih Hak Akses (Permissions)">
                    <div class="mt-2 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-[#F9FAFB] dark:bg-zinc-950 p-3.5 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach ($allPermissions as $permission)
                            <flux:checkbox value="{{ $permission->name }}" label="{{ $permission->name }}" />
                        @endforeach
                    </div>
                </flux:checkbox.group>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                <flux:modal.close>
                    <flux:button variant="ghost" class="min-h-11">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled">
                    Simpan Konfigurasi
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>