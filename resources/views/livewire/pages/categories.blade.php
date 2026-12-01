<?php

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public string $name = '';

    public string $search = '';

    public ?int $editingCategoryId = null;

    public function categories(): Collection
    {
        return Category::query()
            ->withCount('products')
            ->when($this->search !== '', function (Builder $query): void {
                $query->where('name', 'like', '%'.$this->search.'%');
            })
            ->orderBy('name')
            ->get();
    }

    public function edit(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);

        $this->editingCategoryId = $category->id;
        $this->name = $category->name;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingCategoryId', 'name');
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('categories', 'name')->ignore($this->editingCategoryId),
            ],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 50 karakter.',
            'name.unique' => 'Nama kategori sudah digunakan.',
        ]);

        if ($this->editingCategoryId !== null) {
            Category::findOrFail($this->editingCategoryId)->update($validated);
            session()->flash('status', 'Kategori berhasil diperbarui.');
        } else {
            Category::create($validated);
            session()->flash('status', 'Kategori berhasil ditambahkan.');
        }

        $this->reset('editingCategoryId', 'name');
        $this->resetValidation();
    }

    public function delete(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);
        $productCount = $category->products()->count();

        if ($productCount > 0) {
            $this->addError(
                'delete',
                "Kategori \"{$category->name}\" tidak dapat dihapus karena masih memiliki {$productCount} produk."
            );

            return;
        }

        $category->delete();

        if ($this->editingCategoryId === $category->id) {
            $this->reset('editingCategoryId', 'name');
        }

        $this->resetValidation();
        session()->flash('status', 'Kategori berhasil dihapus.');
    }
}; ?>

<div>
    <div class="py-12">
        <div class="mx-auto max-w-[1400px] space-y-6 px-4 sm:px-6 lg:px-10">
            <h2 class="font-display text-2xl font-semibold text-app-text">
                Kategori
            </h2>

            <section class="rounded-2xl border border-app-border bg-app-card p-5 shadow-sm sm:p-6">
                <h3 class="text-lg font-medium text-gray-900">
                    {{ $this->editingCategoryId ? 'Edit kategori' : 'Tambah kategori' }}
                </h3>

                @if (session()->has('status'))
                    <p class="mt-3 text-sm text-green-700" role="status">{{ session('status') }}</p>
                @endif

                <form wire:submit="save" class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end">
                    <div class="flex-1">
                        <x-input-label for="category-name" value="Nama kategori" />
                        <x-text-input
                            wire:model="name"
                            id="category-name"
                            class="mt-1 block w-full"
                            type="text"
                            maxlength="50"
                            required
                        />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div class="flex gap-2">
                        <x-primary-button>
                            {{ $this->editingCategoryId ? 'Simpan perubahan' : 'Tambah kategori' }}
                        </x-primary-button>

                        @if ($this->editingCategoryId)
                            <x-secondary-button type="button" wire:click="cancelEdit">
                                Batal
                            </x-secondary-button>
                        @endif
                    </div>
                </form>
            </section>

            <section class="rounded-2xl border border-app-border bg-app-card p-5 shadow-sm sm:p-6">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <h3 class="text-lg font-medium text-gray-900">Daftar kategori</h3>
                    <div class="sm:w-80">
                        <x-input-label for="category-search" value="Cari kategori" />
                        <x-text-input
                            wire:model.live.debounce.300ms="search"
                            id="category-search"
                            class="mt-1 block w-full"
                            type="search"
                            placeholder="Nama kategori"
                        />
                    </div>
                </div>

                @if ($errors->has('delete'))
                    <p class="mt-4 text-sm text-red-600" role="alert">{{ $errors->first('delete') }}</p>
                @endif

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-app-background/70">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Nama</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Jumlah produk</th>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($this->categories() as $category)
                                <tr wire:key="category-{{ $category->id }}" class="transition hover:bg-app-background/60">
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-900">{{ $category->name }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ $category->products_count }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                                        <button
                                            type="button"
                                            wire:click="edit({{ $category->id }})"
                                            class="font-medium text-indigo-600 hover:text-indigo-900"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="delete({{ $category->id }})"
                                            wire:confirm="Yakin ingin menghapus kategori ini?"
                                            class="ms-4 font-medium text-red-600 hover:text-red-900"
                                        >
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-6 text-center text-sm text-gray-500">
                                        Tidak ada kategori yang ditemukan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>
