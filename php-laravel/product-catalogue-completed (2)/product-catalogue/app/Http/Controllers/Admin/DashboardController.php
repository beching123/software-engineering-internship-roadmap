<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CategoryService;
use App\Services\ProductService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private ProductService $productService,
        private CategoryService $categoryService,
    ) {}

    public function __invoke(): View
    {
        $categories = $this->categoryService->listWithProductCounts();

        return view('admin.dashboard.index', [
            'stats' => $this->productService->getStats(),
            'categoryCount' => $categories->count(),
            'categories' => $categories,
            'recent' => $this->productService->getLatest(5),
        ]);
    }
}
