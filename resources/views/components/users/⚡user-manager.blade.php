<?php

use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

new class extends Component {
    use WithPagination;

    public ?int $userId = null;
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $selectedRole = 'customer';
    public string $search = '';
    public bool $isEdit = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('user.manage');

        $this->reset(['userId', 'name', 'email', 'password']);
        $this->selectedRole = Role::where('name', 'customer')->exists() ? 'customer' : (Role::first()?->name ?? '');
        $this->isEdit = false;
        $this->resetErrorBag();

        Flux::modal('user-modal')->show();
    }

    public function edit(User $user): void
    {
        $this->authorize('user.manage');

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->selectedRole = $user->roles->first()?->name ?? '';
        $this->isEdit = true;
        $this->resetErrorBag();

        Flux::modal('user-modal')->show();
    }

    public function save(): void
    {
        $this->authorize('user.manage');

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->userId)],
            'password' => [$this->isEdit ? 'nullable' : 'required', 'string', 'min:8'],
            'selectedRole' => ['required', 'string', 'exists:roles,name'],
        ]);

        // Cegah super_admin utama kehilangan role-nya sendiri secara tidak sengaja
        if ($this->userId === auth()->id() && auth()->user()->hasRole('super_admin') && $this->selectedRole !== 'super_admin') {
            $this->addError('selectedRole', 'Anda tidak bisa menurunkan role super_admin dari akun sendiri.');
            return;
        }

        $data = [
            'name' => $this->name,
            'email' => $this->email,
        ];

        if ($this->password !== '') {
            $data['password'] = Hash::make($this->password);
        }

        $user = User::updateOrCreate(
            ['id' => $this->userId],
            $data
        );

        $user->syncRoles([$this->selectedRole]);

        Flux::modal('user-modal')->close();
        Flux::toast($this->isEdit ? 'Data user dan role berhasil diperbarui.' : 'User baru berhasil ditambahkan.');
    }

    public function delete(User $user): void
    {
        $this->authorize('user.manage');

        if ($user->id === auth()->id()) {
            Flux::toast('Tidak dapat menghapus akun yang sedang digunakan.', variant: 'danger');
            return;
        }

        $user->delete();
        Flux::toast('User berhasil dihapus.');
    }

    public function with(): array
    {
        $users = User::with('roles')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('email', 'like', '%' . $this->search . '%');
                });
            })
            ->latest()
            ->paginate(10);

        return [
            'users' => $users,
            'roles' => Role::orderBy('name')->get(),
        ];
    }
};
?>
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <flux:heading size="xl" class="text-zinc-900 dark:text-zinc-100">Manajemen User</flux:heading>
        </div>

        @can('user.manage')
            <flux:button variant="primary" class="min-h-11 shrink-0" wire:click="create">
                Tambah User
            </flux:button>
        @endcan
    </div>

    {{-- Tabel Data User --}}
    <flux:card class="p-0 overflow-hidden bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 shadow-none">
        <div class="px-6 py-4 border-b border-zinc-200 dark:border-zinc-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <flux:heading size="md" class="text-zinc-900 dark:text-zinc-100">Daftar User</flux:heading>
                <flux:badge size="sm" color="zinc">{{ $users->total() }} user</flux:badge>
            </div>

            <div class="w-full sm:w-72">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama atau email user..."
                />
            </div>
        </div>

        <div class="px-6 py-2">
            <flux:table :paginate="$users">
                <flux:table.columns>
                    <flux:table.column class="w-48 text-zinc-700 dark:text-zinc-300">Nama</flux:table.column>
                    <flux:table.column class="w-56 text-zinc-700 dark:text-zinc-300">Email</flux:table.column>
                    <flux:table.column class="w-40 text-zinc-700 dark:text-zinc-300">Role</flux:table.column>
                   <flux:table.column class="w-54 whitespace-nowrap text-zinc-700 dark:text-zinc-300">
                    <div style="text-align: center; padding-left: 7.5rem;">Aksi</div>
                </flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($users as $user)
                        <flux:table.row :key="$user->id" class="border-zinc-200 dark:border-zinc-800 hover:bg-zinc-50/70 dark:hover:bg-zinc-800/50 transition-colors">
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $user->name }}
                            </flux:table.cell>

                            <flux:table.cell class="text-zinc-700 dark:text-zinc-300">
                                {{ $user->email }}
                            </flux:table.cell>

                            <flux:table.cell>
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($user->roles as $role)
                                        <flux:badge
                                            size="sm"
                                            :color="match($role->name) {
                                                'super_admin' => 'red',
                                                'staff' => 'blue',
                                                default => 'zinc',
                                            }"
                                        >
                                            {{ $role->name }}
                                        </flux:badge>
                                    @empty
                                        <flux:badge size="sm" color="amber">Tanpa Role</flux:badge>
                                    @endforelse
                                </div>
                            </flux:table.cell>

                            <flux:table.cell class="whitespace-nowrap">
                                <div class="flex justify-center">
                                    <div class="inline-flex items-center justify-end gap-2 w-36">
                                        @can('user.manage')
                                            <flux:button
                                                size="sm"
                                                variant="ghost"
                                                class="min-h-10"
                                                wire:click="edit({{ $user->id }})"
                                            >
                                                Edit
                                            </flux:button>

                                            @if ($user->id !== auth()->id())
                                                <flux:button
                                                    size="sm"
                                                    variant="danger"
                                                    class="min-h-10"
                                                    wire:click="delete({{ $user->id }})"
                                                    wire:confirm="Yakin ingin menghapus akun ini ? {{ $user->name }}?"
                                                >
                                                    Hapus
                                                </flux:button>
                                            @endif
                                        @endcan
                                    </div>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="4" class="py-12 text-center">
                                <div class="space-y-1 text-zinc-600 dark:text-zinc-400">
                                    <div class="font-medium text-zinc-700 dark:text-zinc-300">Data user tidak ditemukan</div>
                                    <div class="text-xs">Coba ubah kata kunci pencarian atau tambahkan user baru.</div>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </flux:card>

    {{-- Modal Form User & Role --}}
    <flux:modal name="user-modal" class="w-full max-w-lg bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800">
        <form wire:submit="save" class="space-y-5">
            <div class="space-y-1">
                <flux:heading size="lg" class="text-zinc-900 dark:text-zinc-100">
                    {{ $isEdit ? 'Edit User & Role' : 'Tambah User Baru' }}
                </flux:heading>
                <flux:subheading class="text-zinc-600 dark:text-zinc-400">
                    Lengkapi data akun pengguna dan pilih peran akses yang sesuai.
                </flux:subheading>
            </div>

            <div class="space-y-4">
                <flux:input label="Nama Lengkap" wire:model="name" placeholder="Contoh: Budi Santoso" />

                <flux:input label="Email" type="email" wire:model="email" placeholder="budi@example.com" />

                <flux:input
                    label="{{ $isEdit ? 'Password Baru (Opsional)' : 'Password' }}"
                    type="password"
                    wire:model="password"
                    placeholder="{{ $isEdit ? 'Kosongkan jika tidak ingin mengubah' : 'Minimal 8 karakter' }}"
                />

                <flux:select label="Role (RBAC)" wire:model="selectedRole" placeholder="Pilih role...">
                    @foreach ($roles as $role)
                        <flux:select.option value="{{ $role->name }}">
                            {{ $role->name }}
                        </flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                <flux:modal.close>
                    <flux:button variant="ghost" class="min-h-11">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled">
                    Simpan User
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>