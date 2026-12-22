<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\CategoryService;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The public storefront: home page, product list and product details. */
class ProductController extends Controller
{
    public function __construct(
        private ProductService $productService,
        private CategoryService $categoryService,
    ) {}

    public function home(): View
    {
        $stats = $this->productService->getStats();
        $latest = $this->productService->getLatest(9);

        return view('public.home', [
            'categories' => $this->categoryService->listForStorefront(),
            'featured' => $latest->take(8),
            'newest' => $latest->first(),
            'stats' => $stats,
        ]);
    }

    /** The shop: search box and category filter. */
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $categoryId = $request->integer('category');

        return view('public.products.index', [
            'products' => $this->productService->paginate($search, $categoryId),
            'categories' => $this->categoryService->listForStorefront(),
            'search' => $search,
            'activeCategory' => $categoryId,
        ]);
    }

    public function show(int $id): View
    {
        // A missing product throws ProductNotFoundException, which
        // bootstrap/app.php turns into the friendly 404 page.
        $product = $this->productService->getProductById($id);

        return view('public.products.show', [
            'product' => $product,
            'related' => $this->productService->getRelated($product),
        ]);
    }
}
