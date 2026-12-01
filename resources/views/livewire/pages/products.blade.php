<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
   use WithFileUploads;
   use WithPagination;

   public string $search = '';

   public string $categoryFilter = '';

   public bool $showForm = false;

   public ?int $editingProductId = null;

   public string $name = '';

   public ?string $categoryId = null;

   public ?string $sku = null;

   public string $price = '0';

   public string $stock = '0';

   public string $minStock = '0';

   public bool $isActive = true;

   public ?TemporaryUploadedFile $photo = null;

   public ?string $existingPhoto = null;

   #[Computed]
   public function categories(): Collection
   {
       return Category::query()->orderBy('name')->get();
   }

   #[Computed]
   public function products(): LengthAwarePaginator
   {
       return Product::query()
           ->with('category')
           ->when($this->search !== '', function (Builder $query): void {
               $search = '%'.$this->search.'%';

               $query->where(function (Builder $query) use ($search): void {
                   $query->where('name', 'like', $search)
                       ->orWhere('sku', 'like', $search);
               });
           })
           ->when($this->categoryFilter !== '', function (Builder $query): void {
               $query->where('category_id', $this->categoryFilter);
           })
           ->orderBy('name')
           ->paginate(10);
   }

   public function updatedSearch(): void
   {
       $this->resetPage();
   }

   public function updatedCategoryFilter(): void
   {
       $this->resetPage();
   }

   public function create(): void
   {
       $this->resetForm();
       $this->resetValidation();
       $this->showForm = true;
   }

   public function edit(int $productId): void
   {
       $product = Product::findOrFail($productId);

       $this->resetForm();
       $this->editingProductId = $product->id;
       $this->name = $product->name;
       $this->categoryId = $product->category_id === null ? null : (string) $product->category_id;
       $this->sku = $product->sku;
       $this->price = (string) $product->price;
       $this->stock = (string) $product->stock;
       $this->minStock = (string) $product->min_stock;
       $this->isActive = $product->is_active;
       $this->existingPhoto = $product->image;
       $this->showForm = true;
       $this->resetValidation();
   }

   public function cancelEdit(): void
   {
       $this->resetForm();
       $this->resetValidation();
   }

   public function save(): void
   {
       $this->categoryId = $this->categoryId === '' ? null : $this->categoryId;
       $this->sku = trim($this->sku ?? '') === '' ? null : trim($this->sku);

       $validated = $this->validate([
           'name' => ['required', 'string', 'max:255'],
           'categoryId' => ['nullable', 'integer', 'exists:categories,id'],
           'sku' => [
               'nullable',
               'string',
               'max:255',
               Rule::unique('products', 'sku')->ignore($this->editingProductId),
           ],
           'price' => ['required', 'integer', 'min:0'],
           'stock' => ['required', 'integer', 'min:0'],
           'minStock' => ['required', 'integer', 'min:0'],
           'isActive' => ['required', 'boolean'],
           'photo' => ['nullable', 'image', 'mimes:jpg,png,webp', 'max:2048'],
       ], [
           'name.required' => 'Nama produk wajib diisi.',
           'categoryId.exists' => 'Kategori yang dipilih tidak ditemukan.',
           'sku.unique' => 'SKU sudah digunakan.',
           'price.integer' => 'Harga harus berupa bilangan bulat.',
           'price.min' => 'Harga tidak boleh kurang dari 0.',
           'stock.integer' => 'Stok harus berupa bilangan bulat.',
           'stock.min' => 'Stok tidak boleh kurang dari 0.',
           'minStock.integer' => 'Stok minimum harus berupa bilangan bulat.',
           'minStock.min' => 'Stok minimum tidak boleh kurang dari 0.',
           'photo.image' => 'Foto harus berupa gambar.',
           'photo.mimes' => 'Foto hanya boleh berformat JPG, PNG, atau WEBP.',
           'photo.max' => 'Ukuran foto maksimal 2 MB.',
       ]);

       $product = $this->editingProductId === null
           ? new Product()
           : Product::findOrFail($this->editingProductId);
       $previousPhoto = $product->image;
       $storedPhoto = null;

       if ($this->photo !== null) {
           $storedPhoto = $this->photo->store('products', 'public');

           if ($storedPhoto === false) {
               $this->addError('photo', 'Foto gagal disimpan. Silakan coba lagi.');

               return;
           }
       }

       $product->fill([
           'name' => $validated['name'],
           'category_id' => $validated['categoryId'] === null ? null : (int) $validated['categoryId'],
           'sku' => $validated['sku'],
           'price' => (int) $validated['price'],
           'stock' => (int) $validated['stock'],
           'min_stock' => (int) $validated['minStock'],
           'is_active' => (bool) $validated['isActive'],
       ]);

       if ($storedPhoto !== null) {
           $product->image = $storedPhoto;
       }

       $product->save();

       if ($storedPhoto !== null && $previousPhoto !== null && ! Storage::disk('public')->delete($previousPhoto)) {
           throw new \RuntimeException('Foto produk lama gagal dihapus.');
       }

       session()->flash(
           'status',
           $this->editingProductId === null ? 'Produk berhasil ditambahkan.' : 'Produk berhasil diperbarui.'
       );

       $this->resetForm();
       $this->resetValidation();
   }

   public function delete(int $productId): void
   {
       $product = Product::findOrFail($productId);

       if ($product->transactionItems()->exists()) {
           $this->addError(
               'delete',
               "Produk \"{$product->name}\" sudah pernah terjual dan tidak dapat dihapus. Nonaktifkan produk ini jika tidak ingin dijual lagi."
           );

           return;
       }

       $photoPath = $product->image;
       $product->delete();

       if ($photoPath !== null && ! Storage::disk('public')->delete($photoPath)) {
           throw new \RuntimeException('Foto produk gagal dihapus.');
       }

       if ($this->editingProductId === $product->id) {
           $this->resetForm();
       }

       $this->resetValidation();
       session()->flash('status', 'Produk berhasil dihapus.');
   }

   private function resetForm(): void
   {
       $this->reset(
           'showForm',
           'editingProductId',
           'name',
           'categoryId',
           'sku',
           'price',
           'stock',
           'minStock',
           'isActive',
           'photo',
           'existingPhoto'
       );
   }
}; ?>

<div>
   <div class="py-12">
       <div class="mx-auto max-w-[1400px] space-y-6 px-4 sm:px-6 lg:px-10">
           <div class="flex items-center justify-between">
               <h2 class="font-display text-2xl font-semibold text-app-text">Produk</h2>
               <x-primary-button type="button" wire:click="create">Tambah produk</x-primary-button>
           </div>

           <section class="rounded-2xl border border-app-border bg-app-card p-5 shadow-sm sm:p-6">
               @if (session()->has('status'))
                   <p class="mb-4 text-sm text-green-700" role="status">{{ session('status') }}</p>
               @endif

               @if ($errors->has('delete'))
                   <p class="mb-4 text-sm text-red-600" role="alert">{{ $errors->first('delete') }}</p>
               @endif

               <div class="grid gap-4 sm:grid-cols-2">
                   <div>
                       <x-input-label for="product-search" value="Cari produk" />
                       <x-text-input
                           wire:model.live.debounce.300ms="search"
                           id="product-search"
                           class="mt-1 block w-full"
                           type="search"
                           placeholder="Nama atau SKU"
                       />
                   </div>
                   <div>
                       <x-input-label for="category-filter" value="Filter kategori" />
                       <select
                           wire:model.live="categoryFilter"
                           id="category-filter"
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                       >
                           <option value="">Semua kategori</option>
                           @foreach ($this->categories as $category)
                               <option value="{{ $category->id }}">{{ $category->name }}</option>
                           @endforeach
                       </select>
                   </div>
               </div>

               <div class="mt-6 overflow-x-auto">
                   <table class="min-w-full divide-y divide-gray-200">
                       <thead class="bg-app-background/70">
                           <tr>
                               <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Foto</th>
                               <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Nama</th>
                               <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Kategori</th>
                               <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Harga</th>
                               <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Stok</th>
                               <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                               <th scope="col" class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Aksi</th>
                           </tr>
                       </thead>
                       <tbody class="divide-y divide-gray-200">
                           @forelse ($this->products as $product)
                               <tr wire:key="product-{{ $product->id }}" class="transition hover:bg-app-background/60">
                                   <td class="whitespace-nowrap px-4 py-3">
                                       @if ($product->image)
                                           <img
                                               src="{{ Storage::disk('public')->url($product->image) }}"
                                               alt="{{ $product->name }}"
                                               class="h-12 w-12 rounded object-cover"
                                           >
                                       @else
                                           <span class="text-sm text-gray-400">-</span>
                                       @endif
                                   </td>
                                   <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-900">{{ $product->name }}</td>
                                   <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ $product->category?->name ?? '-' }}</td>
                                   <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                                   <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">
                                       {{ $product->stock }}
                                       <span class="text-gray-400">/ {{ $product->min_stock }} min.</span>
                                   </td>
                                   <td class="whitespace-nowrap px-4 py-3 text-sm">
                                       @if ($product->is_active)
                                           <span class="rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800">Aktif</span>
                                       @else
                                           <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700">Nonaktif</span>
                                       @endif
                                       @if ($product->stock <= $product->min_stock)
                                           <span class="ms-1 rounded-full bg-yellow-100 px-2 py-1 text-xs font-medium text-yellow-800">Stok menipis</span>
                                       @endif
                                   </td>
                                   <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                                       <button
                                           type="button"
                                           wire:click="edit({{ $product->id }})"
                                           class="font-medium text-indigo-600 hover:text-indigo-900"
                                       >
                                           Edit
                                       </button>
                                       <button
                                           type="button"
                                           wire:click="delete({{ $product->id }})"
                                           wire:confirm="Yakin ingin menghapus produk ini?"
                                           class="ms-4 font-medium text-red-600 hover:text-red-900"
                                       >
                                           Hapus
                                       </button>
                                   </td>
                               </tr>
                           @empty
                               <tr>
                                   <td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500">
                                       Tidak ada produk yang ditemukan.
                                   </td>
                               </tr>
                           @endforelse
                       </tbody>
                   </table>
               </div>

               <div class="mt-4">
                   {{ $this->products->links() }}
               </div>
           </section>
       </div>
   </div>

   @if ($this->showForm)
       <div
           class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/50 px-4 py-8"
           wire:click.self="cancelEdit"
       >
           <div
               class="mx-auto max-w-2xl rounded-2xl border border-app-border bg-app-card p-6 shadow-xl"
               role="dialog"
               aria-modal="true"
               aria-labelledby="product-form-title"
           >
               <div class="flex items-start justify-between">
                   <h3 id="product-form-title" class="text-lg font-medium text-gray-900">
                       {{ $this->editingProductId ? 'Edit produk' : 'Tambah produk' }}
                   </h3>
                   <button type="button" wire:click="cancelEdit" class="text-gray-500 hover:text-gray-700" aria-label="Tutup">
                       &times;
                   </button>
               </div>

               <form wire:submit="save" class="mt-5 space-y-4">
                   <div>
                       <x-input-label for="product-name" value="Nama produk" />
                       <x-text-input wire:model="name" id="product-name" class="mt-1 block w-full" type="text" required />
                       <x-input-error :messages="$errors->get('name')" class="mt-2" />
                   </div>

                   <div class="grid gap-4 sm:grid-cols-2">
                       <div>
                           <x-input-label for="product-category" value="Kategori (opsional)" />
                           <select
                               wire:model="categoryId"
                               id="product-category"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                           >
                               <option value="">Tanpa kategori</option>
                               @foreach ($this->categories as $category)
                                   <option value="{{ $category->id }}">{{ $category->name }}</option>
                               @endforeach
                           </select>
                           <x-input-error :messages="$errors->get('categoryId')" class="mt-2" />
                       </div>
                       <div>
                           <x-input-label for="product-sku" value="SKU (opsional)" />
                           <x-text-input wire:model="sku" id="product-sku" class="mt-1 block w-full" type="text" />
                           <x-input-error :messages="$errors->get('sku')" class="mt-2" />
                       </div>
                   </div>

                   <div class="grid gap-4 sm:grid-cols-3">
                       <div>
                           <x-input-label for="product-price" value="Harga (Rp)" />
                           <x-text-input wire:model="price" id="product-price" class="mt-1 block w-full" type="number" min="0" step="1" required />
                           <x-input-error :messages="$errors->get('price')" class="mt-2" />
                       </div>
                       <div>
                           <x-input-label for="product-stock" value="Stok" />
                           <x-text-input wire:model="stock" id="product-stock" class="mt-1 block w-full" type="number" min="0" step="1" required />
                           <x-input-error :messages="$errors->get('stock')" class="mt-2" />
                       </div>
                       <div>
                           <x-input-label for="product-min-stock" value="Stok minimum" />
                           <x-text-input wire:model="minStock" id="product-min-stock" class="mt-1 block w-full" type="number" min="0" step="1" required />
                           <x-input-error :messages="$errors->get('minStock')" class="mt-2" />
                       </div>
                   </div>

                   <div>
                       <label for="product-active" class="inline-flex items-center">
                           <input wire:model="isActive" id="product-active" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                           <span class="ms-2 text-sm text-gray-700">Produk aktif</span>
                       </label>
                       <x-input-error :messages="$errors->get('isActive')" class="mt-2" />
                   </div>

                   <div>
                       <x-input-label for="product-photo" value="Foto (JPG, PNG, WEBP; maks. 2 MB)" />
                       <input
                           wire:model="photo"
                           id="product-photo"
                           type="file"
                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                           class="mt-1 block w-full text-sm text-gray-700"
                       >
                       <x-input-error :messages="$errors->get('photo')" class="mt-2" />
                       <div wire:loading wire:target="photo" class="mt-2 text-sm text-gray-500">Mengunggah foto...</div>
                       @if ($this->photo && in_array(strtolower($this->photo->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'webp'], true))
                           <img src="{{ $this->photo->temporaryUrl() }}" alt="Pratinjau foto produk" class="mt-3 h-20 w-20 rounded object-cover">
                       @elseif ($this->photo)
                           <p class="mt-2 text-sm text-gray-500">{{ $this->photo->getClientOriginalName() }}</p>
                       @elseif ($this->existingPhoto)
                           <img src="{{ Storage::disk('public')->url($this->existingPhoto) }}" alt="{{ $this->name }}" class="mt-3 h-20 w-20 rounded object-cover">
                       @endif
                   </div>

                   <div class="flex justify-end gap-2 pt-2">
                       <x-secondary-button type="button" wire:click="cancelEdit">Batal</x-secondary-button>
                       <x-primary-button>Simpan produk</x-primary-button>
                   </div>
               </form>
           </div>
       </div>
   @endif
</div>
