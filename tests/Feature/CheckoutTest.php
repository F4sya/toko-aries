<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key' => 'test-server-key',
            'services.midtrans.signature_key' => 'test-signature-key',
        ]);
    }

    public function test_kasir_can_start_midtrans_checkout_and_stock_is_reserved(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token',
            ], 201),
        ]);

        $user = $this->cashier();
        $this->actingAs($user);
        $product = $this->product([
            'name' => 'Kopi',
            'sku' => 'KOPI-001',
            'price' => 12000,
            'stock' => 5,
        ]);

        $response = $this->get(route('cashier.index'));

        $response
            ->assertOk()
            ->assertSeeVolt('pages.cashier');
        $this->assertSame(1, substr_count($response->getContent(), '<nav'));

        Volt::test('pages.cashier')
            ->call('addProduct', $product->id)
            ->call('addProduct', $product->id)
            ->assertSee('Rp 24.000')
            ->call('checkout')
            ->assertHasNoErrors()
            ->assertSet('cart', [])
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token');

        $transaction = Transaction::query()->firstOrFail();

        $this->assertDatabaseHas('transactions', [
            'invoice_no' => $transaction->invoice_no,
            'user_id' => $user->id,
            'subtotal' => 24000,
            'total' => 24000,
            'payment_method' => 'midtrans',
            'paid' => 0,
            'change' => 0,
            'status' => 'pending',
            'midtrans_redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token',
        ]);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'product_name' => 'Kopi',
            'price' => 12000,
            'qty' => 2,
            'subtotal' => 24000,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => 'out',
            'quantity' => 2,
        ]);
        $this->assertSame(3, (int) $product->fresh()->stock);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            && $request['transaction_details']['order_id'] === $transaction->invoice_no
            && $request['transaction_details']['gross_amount'] === 24000);
    }

    public function test_checkout_rejects_insufficient_stock_without_writing_a_transaction(): void
    {
        $this->actingAs($this->cashier());
        $product = $this->product(['name' => 'Stok Terbatas', 'stock' => 1]);

        Volt::test('pages.cashier')
            ->set('cart', [$product->id => 2])
            ->call('checkout')
            ->assertHasErrors('cart');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(1, (int) $product->fresh()->stock);
    }

    public function test_inactive_products_cannot_be_checked_out(): void
    {
        $this->actingAs($this->cashier());
        $product = $this->product(['is_active' => false]);

        Volt::test('pages.cashier')
            ->set('cart', [$product->id => 1])
            ->call('checkout')
            ->assertHasErrors('cart');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(5, (int) $product->fresh()->stock);
    }

    public function test_checkout_requires_at_least_one_cart_item(): void
    {
        $this->actingAs($this->cashier());

        Volt::test('pages.cashier')
            ->call('checkout')
            ->assertHasErrors('cart');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_checkout_requires_midtrans_configuration_before_reserving_stock(): void
    {
        Http::fake();
        config(['services.midtrans.server_key' => null]);

        $this->actingAs($this->cashier());
        $product = $this->product(['stock' => 5]);

        Volt::test('pages.cashier')
            ->set('cart', [$product->id => 2])
            ->call('checkout')
            ->assertHasErrors('payment')
            ->assertSee('MIDTRANS_SERVER_KEY belum dikonfigurasi.');

        Http::assertNothingSent();
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(5, (int) $product->fresh()->stock);
    }

    public function test_successful_notification_marks_transaction_paid_idempotently(): void
    {
        $user = $this->cashier();
        $product = $this->product(['price' => 1000]);
        $transaction = $this->pendingTransaction($user, $product);
        $notification = $this->signedNotification([
            'order_id' => $transaction->invoice_no,
            'status_code' => '200',
            'gross_amount' => '2000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-transaction-1',
            'payment_type' => 'qris',
        ]);

        $this->postJson(route('midtrans.notification'), $notification)->assertOk();
        $this->postJson(route('midtrans.notification'), $notification)->assertOk();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'paid',
            'paid' => 2000,
            'change' => 0,
            'midtrans_transaction_id' => 'midtrans-transaction-1',
            'midtrans_payment_type' => 'qris',
        ]);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_invalid_notification_signature_does_not_change_transaction_or_stock(): void
    {
        $user = $this->cashier();
        $product = $this->product();
        $transaction = $this->pendingTransaction($user, $product);
        $notification = $this->signedNotification([
            'order_id' => $transaction->invoice_no,
            'status_code' => '200',
            'gross_amount' => '2000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-transaction-2',
        ]);
        $notification['signature_key'] = 'invalid-signature';

        $this->postJson(route('midtrans.notification'), $notification)->assertForbidden();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'pending',
            'paid' => 0,
        ]);
        $this->assertSame(3, (int) $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_expired_notification_releases_reserved_stock_once(): void
    {
        $user = $this->cashier();
        $product = $this->product(['stock' => 5]);
        $transaction = $this->pendingTransaction($user, $product);
        $notification = $this->signedNotification([
            'order_id' => $transaction->invoice_no,
            'status_code' => '202',
            'gross_amount' => '2000.00',
            'transaction_status' => 'expire',
            'transaction_id' => 'midtrans-transaction-3',
        ]);

        $this->postJson(route('midtrans.notification'), $notification)->assertOk();
        $this->postJson(route('midtrans.notification'), $notification)->assertOk();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'expired',
        ]);
        $this->assertSame(5, (int) $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 2,
        ]);
    }

    public function test_notification_rejects_a_mismatched_amount(): void
    {
        $user = $this->cashier();
        $product = $this->product();
        $transaction = $this->pendingTransaction($user, $product);
        $notification = $this->signedNotification([
            'order_id' => $transaction->invoice_no,
            'status_code' => '200',
            'gross_amount' => '2001.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-transaction-4',
        ]);

        $this->postJson(route('midtrans.notification'), $notification)->assertUnprocessable();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'pending',
            'paid' => 0,
        ]);
        $this->assertSame(3, (int) $product->fresh()->stock);
    }

    public function test_midtrans_rejection_releases_stock_and_displays_an_error(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'message' => 'Invalid request',
            ], 400),
        ]);

        $user = $this->cashier();
        $this->actingAs($user);
        $product = $this->product(['stock' => 5]);

        Volt::test('pages.cashier')
            ->set('cart', [$product->id => 2])
            ->call('checkout')
            ->assertHasErrors('payment')
            ->assertSee('Midtrans menolak pembuatan pembayaran.');

        $this->assertDatabaseHas('transactions', [
            'status' => 'failed',
            'payment_method' => 'midtrans',
        ]);
        $this->assertSame(5, (int) $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    private function cashier(): User
    {
        $cashierRole = Role::findOrCreate('kasir', 'web');
        $user = User::factory()->create();
        $user->assignRole($cashierRole);

        return $user;
    }

    private function pendingTransaction(User $user, Product $product): Transaction
    {
        return app(CheckoutService::class)->createPendingTransaction($user, [
            $product->id => 2,
        ]);
    }

    /**
     * @param  array<string, mixed>  $notification
     * @return array<string, mixed>
     */
    private function signedNotification(array $notification): array
    {
        $notification['signature_key'] = hash(
            'sha512',
            $notification['order_id']
                .$notification['status_code']
                .$notification['gross_amount']
                .config('services.midtrans.signature_key'),
        );

        return $notification;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Produk Tes',
            'price' => 1000,
            'stock' => 5,
            'min_stock' => 1,
            'is_active' => true,
        ], $attributes));
    }
}
