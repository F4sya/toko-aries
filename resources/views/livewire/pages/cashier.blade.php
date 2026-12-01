<?php

use App\Enums\TransactionStatus;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\MidtransService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Features\SupportRedirects\Redirector;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    use WithPagination;

    public string $search = '';

    /** @var array<int|string, int|string> */
    public array $cart = [];

    #[Url(as: 'order_id')]
    public ?string $orderId = null;

    #[Computed]
    public function order(): ?Transaction
    {
        $user = Auth::user();

        if (! $this->orderId || ! $user instanceof User) {
            return null;
        }

        return Transaction::query()
            ->where('user_id', $user->getKey())
            ->where('invoice_no', $this->orderId)
            ->first();
    }

    #[Computed]
    public function products(): LengthAwarePaginator
    {
        return Product::query()
            ->active()
            ->where('stock', '>', 0)
            ->with('category')
            ->when($this->search !== '', function (Builder $query): void {
                $search = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', $search)
                        ->orWhere('sku', 'like', $search);
                });
            })
            ->orderBy('name')
            ->paginate(12);
    }

    #[Computed]
    public function cartProducts(): Collection
    {
        return Product::query()
            ->whereKey(array_keys($this->cart))
            ->get()
            ->keyBy('id');
    }

    #[Computed]
    public function cartTotal(): int
    {
        $total = 0;

        foreach ($this->cart as $productId => $quantity) {
            $product = $this->cartProducts->get((int) $productId);
            $validatedQuantity = filter_var((string) $quantity, FILTER_VALIDATE_INT);

            if ($product !== null && is_int($validatedQuantity) && $validatedQuantity > 0) {
                $total += $product->price * $validatedQuantity;
            }
        }

        return $total;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function addProduct(int $productId): void
    {
        $product = Product::query()->active()->findOrFail($productId);
        $currentQuantity = filter_var((string) ($this->cart[$product->id] ?? 0), FILTER_VALIDATE_INT);

        if (! is_int($currentQuantity) || $currentQuantity < 0) {
            $this->addError('cart', 'Jumlah produk pada keranjang tidak valid.');

            return;
        }

        if ($currentQuantity >= $product->stock) {
            $this->addError('cart', "Stok {$product->name} hanya {$product->stock}.");

            return;
        }

        $this->cart[$product->id] = $currentQuantity + 1;
        $this->orderId = null;
        unset($this->order);
        $this->resetErrorBag('cart');
    }

    public function removeProduct(int $productId): void
    {
        unset($this->cart[$productId]);
        $this->orderId = null;
        unset($this->order);
        $this->resetErrorBag('cart');
    }

    public function checkout(
        CheckoutService $checkoutService,
        MidtransService $midtransService,
    ): ?Redirector
    {
        $validated = $this->validate([
            'cart' => ['required', 'array', 'min:1'],
            'cart.*' => ['required', 'integer', 'min:1'],
        ], [
            'cart.required' => 'Tambahkan produk ke keranjang terlebih dahulu.',
            'cart.min' => 'Tambahkan produk ke keranjang terlebih dahulu.',
            'cart.*.integer' => 'Jumlah produk harus berupa bilangan bulat.',
            'cart.*.min' => 'Jumlah produk minimal 1.',
        ]);

        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        if (! $midtransService->isConfigured()) {
            $this->addError('payment', 'MIDTRANS_SERVER_KEY belum dikonfigurasi.');

            return null;
        }

        $transaction = $checkoutService->createPendingTransaction($user, $validated['cart']);

        $this->cart = [];
        $this->orderId = $transaction->invoice_no;
        $this->resetValidation();

        return $this->startPayment($transaction, $checkoutService, $midtransService);
    }

    public function retryPayment(
        CheckoutService $checkoutService,
        MidtransService $midtransService,
    ): ?Redirector {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->orderId) {
            abort(404);
        }

        $transaction = $checkoutService->findPendingTransaction($user, $this->orderId);

        if ($transaction->midtrans_redirect_url !== null) {
            return redirect()->away($transaction->midtrans_redirect_url);
        }

        return $this->startPayment($transaction, $checkoutService, $midtransService);
    }

    private function startPayment(
        Transaction $transaction,
        CheckoutService $checkoutService,
        MidtransService $midtransService,
    ): ?Redirector {
        try {
            $redirectUrl = $midtransService->createSnapRedirect($transaction);
            $redirectUrl = $checkoutService->storePaymentRedirect($transaction, $redirectUrl);

            return redirect()->away($redirectUrl);
        } catch (RequestException $exception) {
            if ($exception->response->clientError()) {
                $checkoutService->markUnsuccessful($transaction, TransactionStatus::Failed);
                $this->addError('payment', 'Midtrans menolak pembuatan pembayaran. Periksa konfigurasi lalu buat transaksi baru.');
            } else {
                $this->addError('payment', 'Respons Midtrans belum dapat dipastikan. Transaksi tetap menunggu pembayaran; coba lagi untuk transaksi yang sama.');
            }
        } catch (ConnectionException) {
            $this->addError('payment', 'Tidak dapat menghubungi Midtrans. Transaksi tetap menunggu pembayaran; coba lagi untuk transaksi yang sama.');
        }

        return null;
    }
}; ?>

<div>
    <div class="py-12">
        <div class="mx-auto max-w-[1400px] space-y-6 px-4 sm:px-6 lg:px-10">
            @if ($this->order)
                <div class="rounded-md p-4 text-sm
                    {{ $this->order->status === TransactionStatus::Paid->value ? 'bg-green-50 text-green-800' : 'bg-amber-50 text-amber-800' }}"
                    role="status"
                >
                    @if ($this->order->status === TransactionStatus::Paid->value)
                        Pembayaran transaksi {{ $this->order->invoice_no }} telah berhasil.
                    @elseif ($this->order->status === TransactionStatus::Pending->value)
                        Pembayaran transaksi {{ $this->order->invoice_no }} sedang menunggu konfirmasi Midtrans.
                        @if ($this->order->midtrans_redirect_url)
                            <a class="ml-1 font-medium underline" href="{{ $this->order->midtrans_redirect_url }}">
                                Lanjutkan pembayaran
                            </a>
                        @else
                            <button type="button" class="ml-1 font-medium underline" wire:click="retryPayment">
                                Coba lagi
                            </button>
                        @endif
                    @else
                        Pembayaran transaksi {{ $this->order->invoice_no }} tidak berhasil ({{ $this->order->status }}).
                    @endif
                </div>
            @endif

            @if ($errors->has('payment'))
                <p class="text-sm text-red-600" role="alert">{{ $errors->first('payment') }}</p>
            @endif

            <div class="grid gap-6 lg:grid-cols-3">
                <section class="space-y-4 lg:col-span-2">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div>
                            <h1 class="font-display text-2xl font-semibold text-app-text">Kasir</h1>
                            <p class="mt-1 text-sm text-gray-600">Pilih produk untuk memasukkannya ke keranjang.</p>
                        </div>
                        <div class="sm:w-80">
                            <x-input-label for="product-search" value="Cari nama atau SKU" />
                            <x-text-input
                                wire:model.live.debounce.300ms="search"
                                id="product-search"
                                class="mt-1 block w-full"
                                type="search"
                                placeholder="Contoh: kopi atau SKU-001"
                            />
                        </div>
                    </div>

                    @if ($errors->has('cart'))
                        <p class="text-sm text-red-600" role="alert">{{ $errors->first('cart') }}</p>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @forelse ($this->products as $product)
                            <article wire:key="cashier-product-{{ $product->id }}" class="flex flex-col rounded-2xl border border-app-border bg-app-card p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                                <div class="flex-1">
                                    <h2 class="font-medium text-gray-900">{{ $product->name }}</h2>
                                    <p class="mt-1 text-sm text-gray-500">
                                        {{ $product->category?->name ?? 'Tanpa kategori' }}
                                        @if ($product->sku)
                                            <span aria-hidden="true">·</span> {{ $product->sku }}
                                        @endif
                                    </p>
                                </div>
                                <div class="mt-4 flex items-end justify-between gap-2">
                                    <div>
                                        <p class="font-semibold text-gray-900">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
                                        <p class="text-xs text-gray-500">Stok {{ $product->stock }}</p>
                                    </div>
                                    <x-primary-button type="button" wire:click="addProduct({{ $product->id }})">
                                        Tambah
                                    </x-primary-button>
                                </div>
                            </article>
                        @empty
                            <p class="rounded-lg bg-white p-6 text-sm text-gray-500 sm:col-span-2 xl:col-span-3">
                                Tidak ada produk aktif yang tersedia.
                            </p>
                        @endforelse
                    </div>

                    <div>{{ $this->products->links() }}</div>
                </section>

                <section class="h-fit rounded-2xl border border-app-border bg-app-card p-5 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-900">Keranjang</h2>

                    <form wire:submit="checkout" class="mt-4 space-y-4">
                        @if ($this->cart === [])
                            <p class="py-4 text-sm text-gray-500">Belum ada produk di keranjang.</p>
                        @else
                            <div class="divide-y divide-gray-200">
                                @foreach ($this->cart as $productId => $quantity)
                                    @php($cartProduct = $this->cartProducts->get((int) $productId))
                                    <div wire:key="cart-item-{{ $productId }}" class="flex items-start justify-between gap-3 py-3">
                                        <div class="min-w-0 flex-1">
                                            @if ($cartProduct)
                                                <p class="truncate text-sm font-medium text-gray-900">{{ $cartProduct->name }}</p>
                                                <p class="text-xs text-gray-500">Rp {{ number_format($cartProduct->price, 0, ',', '.') }} / item</p>
                                            @else
                                                <p class="text-sm text-red-600">Produk tidak lagi tersedia.</p>
                                            @endif
                                            <input
                                                wire:model.live="cart.{{ $productId }}"
                                                type="number"
                                                min="1"
                                                class="mt-2 w-24 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                aria-label="Jumlah {{ $cartProduct?->name ?? 'produk' }}"
                                            >
                                        </div>
                                        <div class="text-right">
                                            @if ($cartProduct && is_numeric($quantity))
                                                <p class="text-sm font-medium text-gray-900">
                                                    Rp {{ number_format($cartProduct->price * (int) $quantity, 0, ',', '.') }}
                                                </p>
                                            @endif
                                            <button
                                                type="button"
                                                wire:click="removeProduct({{ (int) $productId }})"
                                                class="mt-2 text-xs font-medium text-red-600 hover:text-red-800"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <x-input-error :messages="$errors->get('cart.*')" />

                        <div class="border-t border-gray-200 pt-4">
                            <div class="flex justify-between font-semibold text-gray-900">
                                <span>Total</span>
                                <span>Rp {{ number_format($this->cartTotal, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <x-primary-button type="submit" class="w-full justify-center" :disabled="$this->cart === []">
                            Bayar dengan Midtrans
                        </x-primary-button>
                    </form>
                </section>
            </div>
        </div>
    </div>
</div>
