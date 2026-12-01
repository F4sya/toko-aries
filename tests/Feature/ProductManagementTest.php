<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_product(): void
    {
        $this->actingAs($this->admin());
        $category = Category::create(['name' => 'Minuman']);

        $response = $this->get(route('products.index'));

        $response
            ->assertOk()
            ->assertSeeVolt('pages.products');
        $this->assertSame(1, substr_count($response->getContent(), '<nav'));

        Volt::test('pages.products')
            ->call('create')
            ->set('name', 'Teh Botol')
            ->set('categoryId', (string) $category->id)
            ->set('sku', 'TEH-001')
            ->set('price', '12000')
            ->set('stock', '1')
            ->set('minStock', '2')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Rp 12.000')
            ->assertSee('Stok menipis');

        $this->assertDatabaseHas('products', [
            'name' => 'Teh Botol',
            'category_id' => $category->id,
            'sku' => 'TEH-001',
            'price' => 12000,
            'stock' => 1,
            'min_stock' => 2,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_edit_a_product_and_keep_its_existing_sku(): void
    {
        $this->actingAs($this->admin());
        $category = Category::create(['name' => 'Makanan']);
        $product = $this->product([
            'name' => 'Biskuit',
            'category_id' => $category->id,
            'sku' => 'BSK-001',
        ]);

        Volt::test('pages.products')
            ->call('edit', $product->id)
            ->assertSet('name', 'Biskuit')
            ->call('save')
            ->assertHasNoErrors()
            ->call('edit', $product->id)
            ->set('name', 'Biskuit Cokelat')
            ->set('isActive', false)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Produk berhasil diperbarui.');

        $product->refresh();

        $this->assertSame('Biskuit Cokelat', $product->name);
        $this->assertSame('BSK-001', $product->sku);
        $this->assertFalse($product->is_active);
    }

    public function test_admin_can_delete_a_product_and_its_photo(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        Storage::disk('public')->put('products/old.png', 'image');
        $product = $this->product(['image' => 'products/old.png']);

        Volt::test('pages.products')
            ->call('delete', $product->id)
            ->assertHasNoErrors()
            ->assertSee('Produk berhasil dihapus.');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing('products/old.png');
    }

    public function test_product_validation_checks_required_unique_and_non_negative_fields(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $category = Category::create(['name' => 'Sembako']);
        $this->product(['sku' => 'SKU-USED']);

        $component = Volt::test('pages.products')
            ->call('create')
            ->set('name', '')
            ->call('save')
            ->assertHasErrors(['name' => 'required']);

        $component
            ->set('name', 'Produk baru')
            ->set('categoryId', '9999')
            ->call('save')
            ->assertHasErrors(['categoryId' => 'exists']);

        $component
            ->set('categoryId', (string) $category->id)
            ->set('sku', 'SKU-USED')
            ->call('save')
            ->assertHasErrors(['sku' => 'unique']);

        $component
            ->set('sku', null)
            ->set('price', '-1')
            ->call('save')
            ->assertHasErrors(['price' => 'min']);

        $component
            ->set('price', '12.5')
            ->call('save')
            ->assertHasErrors(['price' => 'integer']);

        $component
            ->set('price', '0')
            ->set('stock', '-1')
            ->call('save')
            ->assertHasErrors(['stock' => 'min']);

        $component
            ->set('stock', '0')
            ->set('minStock', '-1')
            ->call('save')
            ->assertHasErrors(['minStock' => 'min']);

        $component
            ->set('minStock', '0')
            ->set('photo', UploadedFile::fake()->create('not-an-image.txt', 10, 'text/plain'))
            ->call('save')
            ->assertHasErrors(['photo' => 'image']);

        $component
            ->set('photo', UploadedFile::fake()->image('too-large.png')->size(2049))
            ->call('save')
            ->assertHasErrors(['photo' => 'max']);

        $component
            ->set('photo', null)
            ->set('isActive', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('products', [
            'name' => 'Produk baru',
            'category_id' => $category->id,
            'sku' => null,
            'price' => 0,
            'stock' => 0,
            'min_stock' => 0,
            'is_active' => false,
        ]);
    }

    public function test_admin_can_upload_and_replace_a_product_photo(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $component = Volt::test('pages.products')
            ->call('create')
            ->set('name', 'Produk Foto')
            ->set('photo', UploadedFile::fake()->image('first.png'))
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::where('name', 'Produk Foto')->firstOrFail();
        $originalPhoto = $product->image;
        Storage::disk('public')->assertExists($originalPhoto);

        $component
            ->call('edit', $product->id)
            ->set('photo', UploadedFile::fake()->image('replacement.png'))
            ->call('save')
            ->assertHasNoErrors();

        $replacementPhoto = $product->refresh()->image;

        $this->assertNotSame($originalPhoto, $replacementPhoto);
        Storage::disk('public')->assertMissing($originalPhoto);
        Storage::disk('public')->assertExists($replacementPhoto);
    }

    public function test_products_can_be_searched_and_filtered_by_category(): void
    {
        $this->actingAs($this->admin());
        $beverages = Category::create(['name' => 'Minuman']);
        $snacks = Category::create(['name' => 'Camilan']);
        $this->product(['name' => 'Kopi Arabika', 'category_id' => $beverages->id, 'sku' => 'KOPI-01']);
        $this->product(['name' => 'Teh Hijau', 'category_id' => $beverages->id, 'sku' => 'TEH-01']);
        $this->product(['name' => 'Keripik', 'category_id' => $snacks->id, 'sku' => 'KRI-01']);

        Volt::test('pages.products')
            ->set('search', 'KOPI-01')
            ->assertSee('Kopi Arabika')
            ->assertDontSee('Teh Hijau')
            ->set('search', '')
            ->set('categoryFilter', (string) $snacks->id)
            ->assertSee('Keripik')
            ->assertDontSee('Kopi Arabika');
    }

    public function test_product_list_is_paginated(): void
    {
        $this->actingAs($this->admin());

        for ($number = 1; $number <= 11; $number++) {
            $this->product(['name' => sprintf('Produk %02d', $number)]);
        }

        Volt::test('pages.products')
            ->assertSee('Produk 01')
            ->assertSee('Next')
            ->call('gotoPage', 2)
            ->assertSee('Produk 11')
            ->assertDontSee('Produk 01');
    }

    public function test_product_that_was_sold_cannot_be_deleted(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $this->actingAs($admin);
        Storage::disk('public')->put('products/sold.png', 'image');
        $product = $this->product(['name' => 'Produk Terjual', 'image' => 'products/sold.png']);
        $transaction = Transaction::create([
            'invoice_no' => 'INV-TEST-001',
            'user_id' => $admin->id,
            'subtotal' => 1000,
            'total' => 1000,
            'paid' => 1000,
        ]);
        TransactionItem::create([
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 1000,
            'qty' => 1,
            'subtotal' => 1000,
        ]);

        Volt::test('pages.products')
            ->call('delete', $product->id)
            ->assertHasErrors('delete')
            ->assertSee('Produk "Produk Terjual" sudah pernah terjual dan tidak dapat dihapus. Nonaktifkan produk ini jika tidak ingin dijual lagi.');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        Storage::disk('public')->assertExists('products/sold.png');
    }

    public function test_product_active_and_low_stock_scopes_match_expected_records(): void
    {
        $lowStock = $this->product(['name' => 'Stok Rendah', 'stock' => 2, 'min_stock' => 2]);
        $this->product(['name' => 'Stok Cukup', 'stock' => 3, 'min_stock' => 2]);
        $this->product(['name' => 'Nonaktif', 'stock' => 0, 'min_stock' => 2, 'is_active' => false]);

        $this->assertSame(['Stok Cukup', 'Stok Rendah'], Product::active()->orderBy('name')->pluck('name')->all());
        $this->assertSame(['Nonaktif', 'Stok Rendah'], Product::lowStock()->orderBy('name')->pluck('name')->all());
        $this->assertIsBool($lowStock->fresh()->is_active);
    }

    private function admin(): User
    {
        $adminRole = Role::findOrCreate('admin', 'web');
        $user = User::factory()->create();
        $user->assignRole($adminRole);

        return $user;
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
            'min_stock' => 2,
            'is_active' => true,
        ], $attributes));
    }
}
