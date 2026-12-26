<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->create());
    }

    public function test_category_pages_load(): void
    {
        $this->get(route('admin.categories.index'))->assertOk()->assertSee('Default')->assertSee('Protected');
        $this->get(route('admin.categories.create'))->assertOk();
    }

    public function test_admin_can_create_a_category_and_its_folder(): void
    {
        $this->post(route('admin.categories.store'), ['name' => 'summer dresses'])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('successMessage');

        $category = Category::where('name', 'Summer Dresses')->firstOrFail();
        $this->assertSame('summer-dresses', $category->folder_name);
        Storage::disk('public')->assertExists('products/summer-dresses');
    }

    public function test_category_name_is_validated(): void
    {
        $this->post(route('admin.categories.store'), ['name' => ''])->assertSessionHasErrors('name');
        $this->post(route('admin.categories.store'), ['name' => 'Bad<>Name'])->assertSessionHasErrors('name');
        $this->post(route('admin.categories.store'), ['name' => str_repeat('a', 101)])->assertSessionHasErrors('name');
    }

    public function test_duplicate_category_names_are_refused(): void
    {
        $this->post(route('admin.categories.store'), ['name' => 'Shoes']);

        $this->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), ['name' => 'shoes'])
            ->assertRedirect(route('admin.categories.create'))
            ->assertSessionHas('errorMessage');

        $this->assertSame(1, Category::where('name', 'Shoes')->count());
    }

    public function test_renaming_changes_the_name_but_keeps_the_folder(): void
    {
        $this->post(route('admin.categories.store'), ['name' => 'Shoes']);
        $category = Category::where('name', 'Shoes')->firstOrFail();

        $this->put(route('admin.categories.update', $category->id), ['name' => 'Footwear'])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('successMessage');

        $category->refresh();
        $this->assertSame('Footwear', $category->name);
        $this->assertSame('shoes', $category->folder_name);
    }

    public function test_renaming_to_an_existing_name_is_refused_but_keeping_the_same_name_is_fine(): void
    {
        $this->post(route('admin.categories.store'), ['name' => 'Shoes']);
        $this->post(route('admin.categories.store'), ['name' => 'Bags']);
        $bags = Category::where('name', 'Bags')->firstOrFail();

        $this->put(route('admin.categories.update', $bags->id), ['name' => 'Shoes'])
            ->assertSessionHas('errorMessage');
        $this->assertSame('Bags', $bags->fresh()->name);

        $this->put(route('admin.categories.update', $bags->id), ['name' => 'Bags'])
            ->assertSessionHas('successMessage');
    }

    public function test_deleting_a_category_moves_its_products_to_default(): void
    {
        $this->post(route('admin.categories.store'), ['name' => 'Shoes']);
        $shoes = Category::where('name', 'Shoes')->firstOrFail();

        $this->post(route('admin.products.store'), [
            'name' => 'Sneakers', 'description' => '', 'price' => '60', 'category_id' => $shoes->id,
            'image' => UploadedFile::fake()->image('s.jpg', 600, 800),
        ])->assertSessionHasNoErrors();
        $product = Product::firstOrFail();

        $this->delete(route('admin.categories.destroy', $shoes->id))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('successMessage');

        $this->assertDatabaseMissing('categories', ['id' => $shoes->id]);
        $product->refresh();
        $this->assertSame(1, $product->category_id);
        $this->assertStringStartsWith('products/default/', $product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
    }

    public function test_the_default_category_cannot_be_deleted(): void
    {
        $this->delete(route('admin.categories.destroy', 1))->assertSessionHas('errorMessage');

        $this->assertDatabaseHas('categories', ['id' => 1, 'name' => 'Default']);
    }

    public function test_deleting_a_missing_category_shows_a_friendly_error(): void
    {
        $this->delete(route('admin.categories.destroy', 9999))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('errorMessage');
    }

    public function test_delete_dialog_text_mentions_moved_products(): void
    {
        $this->post(route('admin.categories.store'), ['name' => 'Shoes']);
        $shoes = Category::where('name', 'Shoes')->firstOrFail();
        Product::create(['name' => 'X', 'description' => '', 'price' => 5, 'image_path' => 'products/shoes/x.jpg', 'category_id' => $shoes->id]);

        $this->get(route('admin.categories.index'))
            ->assertSee('will be moved to the Default category', false)
            ->assertSee('This action cannot be undone.', false);
    }
}
