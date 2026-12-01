<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Enums\TransactionStatus;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class CheckoutService
{
    /**
     * @param  array<int|string, int|string>  $items
     */
    public function createPendingTransaction(User $user, array $items): Transaction
    {
        if ($items === []) {
            throw ValidationException::withMessages([
                'cart' => 'Keranjang masih kosong.',
            ]);
        }

        $quantities = [];

        foreach ($items as $productId => $quantity) {
            $validatedProductId = filter_var((string) $productId, FILTER_VALIDATE_INT);
            $validatedQuantity = filter_var((string) $quantity, FILTER_VALIDATE_INT);

            if (
                ! is_int($validatedProductId)
                || $validatedProductId < 1
                || ! is_int($validatedQuantity)
                || $validatedQuantity < 1
                || array_key_exists($validatedProductId, $quantities)
            ) {
                throw ValidationException::withMessages([
                    'cart' => 'Data produk pada keranjang tidak valid.',
                ]);
            }

            $quantities[$validatedProductId] = $validatedQuantity;
        }

        return DB::transaction(function () use ($user, $quantities): Transaction {
            $products = Product::query()
                ->whereKey(array_keys($quantities))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($quantities)) {
                throw ValidationException::withMessages([
                    'cart' => 'Salah satu produk di keranjang sudah tidak tersedia.',
                ]);
            }

            $subtotal = 0;
            /** @var array<int, Product> $productsById */
            $productsById = [];

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if (! $product instanceof Product || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => 'Produk tidak aktif dan tidak dapat dijual.',
                    ]);
                }

                if ($quantity > $product->stock) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok {$product->name} tidak mencukupi. Tersedia {$product->stock}.",
                    ]);
                }

                $productsById[$productId] = $product;
                $subtotal += $product->price * $quantity;
            }

            $invoiceNumber = 'INV-'.Str::upper(Str::uuid()->toString());
            $transaction = Transaction::create([
                'invoice_no' => $invoiceNumber,
                'user_id' => $user->getKey(),
                'subtotal' => $subtotal,
                'discount' => 0,
                'tax' => 0,
                'total' => $subtotal,
                'payment_method' => PaymentMethod::Midtrans->value,
                'paid' => 0,
                'change' => 0,
                'status' => TransactionStatus::Pending->value,
            ]);

            foreach ($quantities as $productId => $quantity) {
                $product = $productsById[$productId];
                $lineSubtotal = $product->price * $quantity;

                $product->decrement('stock', $quantity);

                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'qty' => $quantity,
                    'subtotal' => $lineSubtotal,
                ]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $user->getKey(),
                    'type' => StockMovementType::Out->value,
                    'quantity' => $quantity,
                    'note' => "Reservasi pembayaran Midtrans {$invoiceNumber}",
                ]);
            }

            return $transaction;
        });
    }

    public function findPendingTransaction(User $user, string $invoiceNumber): Transaction
    {
        return Transaction::query()
            ->where('user_id', $user->getKey())
            ->where('invoice_no', $invoiceNumber)
            ->where('status', TransactionStatus::Pending->value)
            ->firstOrFail();
    }

    public function storePaymentRedirect(Transaction $transaction, string $redirectUrl): string
    {
        return DB::transaction(function () use ($transaction, $redirectUrl): string {
            $lockedTransaction = Transaction::query()
                ->lockForUpdate()
                ->findOrFail($transaction->getKey());

            if ($lockedTransaction->status !== TransactionStatus::Pending->value) {
                throw ValidationException::withMessages([
                    'payment' => 'Transaksi ini tidak lagi menunggu pembayaran.',
                ]);
            }

            if ($lockedTransaction->midtrans_redirect_url === null) {
                $lockedTransaction->update(['midtrans_redirect_url' => $redirectUrl]);
            }

            return $lockedTransaction->midtrans_redirect_url;
        });
    }

    public function markPaid(
        Transaction $transaction,
        string $providerTransactionId,
        ?string $paymentType,
    ): void {
        DB::transaction(function () use ($transaction, $providerTransactionId, $paymentType): void {
            $lockedTransaction = Transaction::query()
                ->lockForUpdate()
                ->findOrFail($transaction->getKey());

            if ($lockedTransaction->status !== TransactionStatus::Pending->value) {
                return;
            }

            $lockedTransaction->update([
                'status' => TransactionStatus::Paid->value,
                'paid' => $lockedTransaction->total,
                'change' => 0,
                'midtrans_transaction_id' => $providerTransactionId,
                'midtrans_payment_type' => $paymentType,
            ]);
        });
    }

    public function markUnsuccessful(Transaction $transaction, TransactionStatus $status): void
    {
        if (! in_array($status, [
            TransactionStatus::Failed,
            TransactionStatus::Expired,
            TransactionStatus::Cancelled,
        ], true)) {
            throw new InvalidArgumentException('Only unsuccessful payment statuses can release reserved stock.');
        }

        DB::transaction(function () use ($transaction, $status): void {
            $lockedTransaction = Transaction::query()
                ->lockForUpdate()
                ->findOrFail($transaction->getKey());

            if ($lockedTransaction->status !== TransactionStatus::Pending->value) {
                return;
            }

            $items = $lockedTransaction->items()
                ->orderBy('product_id')
                ->get();
            $products = Product::query()
                ->whereKey($items->pluck('product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                $product = $products->get($item->product_id);

                if (! $product instanceof Product) {
                    throw (new ModelNotFoundException)->setModel(Product::class, [$item->product_id]);
                }

                $product->increment('stock', $item->qty);

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $lockedTransaction->user_id,
                    'type' => StockMovementType::In->value,
                    'quantity' => $item->qty,
                    'note' => "Pembatalan reservasi Midtrans {$lockedTransaction->invoice_no}",
                ]);
            }

            $lockedTransaction->update([
                'status' => $status->value,
                'paid' => 0,
                'change' => 0,
            ]);
        });
    }
}
