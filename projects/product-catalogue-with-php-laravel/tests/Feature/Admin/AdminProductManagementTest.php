<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->create());
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Lilac Dress',
            'description' => 'A light dress.',
            'price' => '39.99',
            'category_id' => 1,
            'image' => UploadedFile::fake()->image('dress.jpg', 600, 800),
        ], $overrides);
    }

    private function createProductViaForm(array $overrides = []): Product
    {
        $this->post(route('admin.products.store'), $this->validData($overrides))->assertSessionHasNoErrors();

        return Product::latest('id')->firstOrFail();
    }

    public function test_product_list_and_forms_load(): void
    {
        $this->get(route('admin.products.index'))->assertOk()->assertSee('No products yet');
        $this->get(route('admin.products.create'))->assertOk()->assertSee('Create product');
    }

    public function test_admin_can_create_a_product_with_an_image(): void
    {
        $this->post(route('admin.products.store'), $this->validData())
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('successMessage');

        $product = Product::firstOrFail();
        $this->assertSame('Lilac Dress', $product->name);
        $this->assertSame('39.99', $product->price);
        $this->assertStringStartsWith('products/default/', $product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
    }

    public function test_description_is_optional(): void
    {
        $this->post(route('admin.products.store'), $this->validData(['description' => null]))
            ->assertSessionHasNoErrors();

        $this->assertSame('', Product::firstOrFail()->description);
    }

    public function test_product_form_is_validated_on_the_server(): void
    {
        $this->post(route('admin.products.store'), [])
            ->assertSessionHasErrors(['name', 'price', 'category_id', 'image']);

        $this->post(route('admin.products.store'), $this->validData(['price' => '-5']))
            ->assertSessionHasErrors('price');

        $this->post(route('admin.products.store'), $this->validData(['price' => '10.999']))
            ->assertSessionHasErrors('price');

        $this->post(route('admin.products.store'), $this->validData(['category_id' => 999]))
            ->assertSessionHasErrors('category_id');

        $this->assertSame(0, Product::count());
    }

    public function test_non_image_and_oversized_uploads_are_refused(): void
    {
        $this->post(route('admin.products.store'), $this->validData([
            'image' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors('image');

        $this->post(route('admin.products.store'), $this->validData([
            'image' => UploadedFile::fake()->image('huge.jpg')->size(3000),
        ]))->assertSessionHasErrors('image');

        $this->assertSame(0, Product::count());
    }

    public function test_edit_page_shows_the_current_values(): void
    {
        $product = $this->createProductViaForm();

        $this->get(route('admin.products.edit', $product->id))
            ->assertOk()
            ->assertSee('Lilac Dress')
            ->assertSee('39.99');
    }

    public function test_update_without_a_new_image_keeps_the_old_image(): void
    {
        $product = $this->createProductViaForm();
        $oldPath = $product->image_path;

        $this->put(route('admin.products.update', $product->id), $this->validData([
            'name' => 'Renamed Dress',
            'price' => '45.00',
            'image' => null,
        ]))->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('Renamed Dress', $product->name);
        $this->assertSame('45.00', $product->price);
        $this->assertSame($oldPath, $product->image_path);
        Storage::disk('public')->assertExists($oldPath);
    }

    public function test_update_with_a_new_image_replaces_the_file(): void
    {
        $product = $this->createProductViaForm();
        $oldPath = $product->image_path;

        $this->put(route('admin.products.update', $product->id), $this->validData([
            'image' => UploadedFile::fake()->image('new.png', 600, 800),
        ]))->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertNotSame($oldPath, $product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_changing_category_moves_the_image_to_the_new_category_folder(): void
    {
        $product = $this->createProductViaForm();
        $shoes = Category::create(['name' => 'Shoes', 'folder_name' => 'shoes']);

        $this->put(route('admin.products.update', $product->id), $this->validData([
            'category_id' => $shoes->id,
            'image' => null,
        ]))->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame($shoes->id, $product->category_id);
        $this->assertStringStartsWith('products/shoes/', $product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
    }

    public function test_admin_can_delete_a_product_and_its_image(): void
    {
        $product = $this->createProductViaForm();
        $path = $product->image_path;

        $this->delete(route('admin.products.destroy', $product->id))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('successMessage');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_deleting_or_editing_a_missing_product_shows_a_friendly_error(): void
    {
        $this->delete(route('admin.products.destroy', 9999))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('errorMessage');

        $this->get(route('admin.products.edit', 9999))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('errorMessage');
    }

    public function test_delete_cannot_be_triggered_with_a_get_request(): void
    {
        $product = $this->createProductViaForm();

        $this->get('/admin/products/' . $product->id)->assertStatus(405);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_delete_button_and_confirmation_dialog_are_rendered(): void
    {
        $product = $this->createProductViaForm();

        $this->get(route('admin.products.index'))
            ->assertSee('data-confirm-delete', false)
            ->assertSee('Are you sure you want to delete', false)
            ->assertSee('This action cannot be undone.', false)
            ->assertSee('id="confirm-dialog"', false)
            ->assertSee(route('admin.products.destroy', $product->id), false);
    }

    public function test_admin_product_list_can_be_searched_and_filtered(): void
    {
        $this->createProductViaForm(['name' => 'Lilac Dress']);
        $this->createProductViaForm(['name' => 'Black Cap']);

        $this->get(route('admin.products.index', ['q' => 'cap']))
            ->assertSee('Black Cap')
            ->assertDontSee('Lilac Dress');
    }
}
