<?php

namespace Tests\Feature\Public;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogueTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(string $name, int $categoryId = 1, string $price = '10.00'): Product
    {
        return Product::create([
            'name' => $name,
            'description' => "About {$name}",
            'price' => $price,
            'image_path' => 'products/default/example.jpg',
            'category_id' => $categoryId,
        ]);
    }

    public function test_home_page_loads_with_products_and_categories(): void
    {
        $this->makeProduct('Lilac Dress');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Lilac Dress')
            ->assertSee('Default'); // the category tile
    }

    public function test_home_page_works_with_an_empty_catalogue(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Nothing in the catalogue yet');
    }

    public function test_shop_shows_a_friendly_message_when_there_are_no_products_yet(): void
    {
        $this->get(route('products.index'))->assertOk()->assertSee('The shop is empty for now');
    }

    public function test_shop_lists_products_and_filters_by_search(): void
    {
        $this->makeProduct('Lilac Dress');
        $this->makeProduct('Black Cap');

        $this->get(route('products.index', ['q' => 'lilac']))
            ->assertOk()
            ->assertSee('Lilac Dress')
            ->assertDontSee('Black Cap');
    }

    public function test_shop_filters_by_category(): void
    {
        $shoes = Category::create(['name' => 'Shoes', 'folder_name' => 'shoes']);
        $this->makeProduct('Lilac Dress');
        $this->makeProduct('Court Sneakers', $shoes->id);

        $this->get(route('products.index', ['category' => $shoes->id]))
            ->assertOk()
            ->assertSee('Court Sneakers')
            ->assertDontSee('Lilac Dress');
    }

    public function test_percent_sign_in_search_is_treated_as_plain_text(): void
    {
        $this->makeProduct('Lilac Dress');

        $this->get(route('products.index', ['q' => '%']))
            ->assertOk()
            ->assertSee('No products found');
    }

    public function test_search_with_no_results_shows_empty_state(): void
    {
        $this->get(route('products.index', ['q' => 'nothing-like-this']))
            ->assertOk()
            ->assertSee('No products found');
    }

    public function test_shop_is_paginated(): void
    {
        foreach (range(1, 14) as $i) {
            $this->makeProduct("Item {$i}");
        }

        $this->get(route('products.index'))->assertOk()->assertSee('Next');
        $this->get(route('products.index', ['page' => 2]))->assertOk()->assertSee('Item 1');
    }

    public function test_product_page_shows_details_and_price(): void
    {
        $product = $this->makeProduct('Lilac Dress', 1, '39.99');

        $this->get(route('products.show', $product->id))
            ->assertOk()
            ->assertSee('Lilac Dress')
            ->assertSee('$39.99')
            ->assertSee('About Lilac Dress');
    }

    public function test_unknown_product_returns_404_page(): void
    {
        $this->get(route('products.show', 9999))
            ->assertNotFound()
            ->assertSee('We could not find that page');
    }
}
