<?php

namespace App\Http\Controllers\Admin;

use App\DTOs\ProductRequestDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Products\StoreProductRequest;
use App\Http\Requests\Products\UpdateProductRequest;
use App\Services\CategoryService;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin CRUD for products. The controller only talks HTTP (read the request,
 * choose the view/redirect); the real work lives in ProductService.
 */
class ProductController extends Controller
{
    public function __construct(
        private ProductService $productService,
        private CategoryService $categoryService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $categoryId = $request->integer('category');

        return view('admin.products.index', [
            'products' => $this->productService->paginate($search, $categoryId),
            'categories' => $this->categoryService->listAllCategory(),
            'search' => $search,
            'activeCategory' => $categoryId,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'categories' => $this->categoryService->listAllCategory(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->productService->createProduct($this->toDto($request));

        return redirect()
            ->route('admin.products.index')
            ->with('successMessage', 'Product created successfully.');
    }

    public function edit(int $product): View
    {
        return view('admin.products.edit', [
            'product' => $this->productService->getProductById($product),
            'categories' => $this->categoryService->listAllCategory(),
        ]);
    }

    public function update(UpdateProductRequest $request, int $product): RedirectResponse
    {
        $this->productService->updateProduct($product, $this->toDto($request));

        return redirect()
            ->route('admin.products.index')
            ->with('successMessage', 'Product updated successfully.');
    }

    public function destroy(int $product): RedirectResponse
    {
        $this->productService->deleteProduct($product);

        return redirect()
            ->route('admin.products.index')
            ->with('successMessage', 'Product deleted successfully.');
    }

    /** Turn validated form data into the DTO the service expects. */
    private function toDto(StoreProductRequest $request): ProductRequestDTO
    {
        $data = $request->validated();

        return new ProductRequestDTO(
            $data['name'],
            $data['description'] ?? '',
            (string) $data['price'],
            (int) $data['category_id'],
            $request->file('image'),
        );
    }
}
