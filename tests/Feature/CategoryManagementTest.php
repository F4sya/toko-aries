<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_category(): void
    {
        $this->actingAs($this->admin());

        $response = $this->get(route('categories.index'));

        $response
            ->assertOk()
            ->assertSeeVolt('pages.categories');
        $this->assertSame(1, substr_count($response->getContent(), '<nav'));

        Volt::test('pages.categories')
            ->set('name', 'Minuman')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Kategori berhasil ditambahkan.');

        $this->assertDatabaseHas('categories', ['name' => 'Minuman']);
    }

    public function test_admin_can_edit_a_category(): void
    {
        $this->actingAs($this->admin());
        $category = Category::create(['name' => 'Sembako']);

        Volt::test('pages.categories')
            ->call('edit', $category->id)
            ->assertSet('name', 'Sembako')
            ->call('save')
            ->assertHasNoErrors()
            ->call('edit', $category->id)
            ->set('name', 'Bahan Pokok')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Kategori berhasil diperbarui.');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Bahan Pokok']);
    }

    public function test_admin_can_delete_a_category_without_products(): void
    {
        $this->actingAs($this->admin());
        $category = Category::create(['name' => 'Musiman']);

        Volt::test('pages.categories')
            ->call('delete', $category->id)
            ->assertHasNoErrors()
            ->assertSee('Kategori berhasil dihapus.');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_validation_requires_a_unique_name_of_at_most_50_characters(): void
    {
        $this->actingAs($this->admin());
        Category::create(['name' => 'Kategori lama']);

        $component = Volt::test('pages.categories')
            ->set('name', '')
            ->call('save')
            ->assertHasErrors(['name' => 'required']);

        $component
            ->set('name', str_repeat('a', 51))
            ->call('save')
            ->assertHasErrors(['name' => 'max']);

        $component
            ->set('name', 'Kategori lama')
            ->call('save')
            ->assertHasErrors(['name' => 'unique']);

        $component
            ->set('name', str_repeat('a', 50))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('categories', ['name' => str_repeat('a', 50)]);
    }

    public function test_category_with_products_cannot_be_deleted_and_product_count_is_shown(): void
    {
        $this->actingAs($this->admin());
        $category = Category::create(['name' => 'Makanan']);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Biskuit',
            'price' => 5000,
        ]);

        $component = Volt::test('pages.categories')
            ->assertSee('Makanan')
            ->assertSee('1')
            ->call('delete', $category->id)
            ->assertHasErrors('delete')
            ->assertSee('Kategori "Makanan" tidak dapat dihapus karena masih memiliki 1 produk.');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', ['category_id' => $category->id, 'name' => 'Biskuit']);
    }

    public function test_admin_can_search_categories_by_name(): void
    {
        $this->actingAs($this->admin());
        Category::create(['name' => 'Minuman']);
        Category::create(['name' => 'Makanan']);

        Volt::test('pages.categories')
            ->set('search', 'Minum')
            ->assertSee('Minuman')
            ->assertDontSee('Makanan');
    }

    private function admin(): User
    {
        $adminRole = Role::findOrCreate('admin', 'web');
        $user = User::factory()->create();
        $user->assignRole($adminRole);

        return $user;
    }
}
