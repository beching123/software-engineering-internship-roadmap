<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Categories\StoreCategoryRequest;
use App\Http\Requests\Categories\UpdateCategoryRequest;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private CategoryService $categoryService) {}

    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => $this->categoryService->listWithProductCounts(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.create');
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->categoryService->createCategory($request->validated('name'));

        return redirect()
            ->route('admin.categories.index')
            ->with('successMessage', 'Category created successfully.');
    }

    public function edit(int $category): View
    {
        return view('admin.categories.edit', [
            'category' => $this->categoryService->getCategoryById(
                $category,
                'That category does not exist.'
            ),
        ]);
    }

    public function update(UpdateCategoryRequest $request, int $category): RedirectResponse
    {
        $this->categoryService->updateCategory($category, $request->validated('name'));

        return redirect()
            ->route('admin.categories.index')
            ->with('successMessage', 'Category updated successfully.');
    }

    public function destroy(int $category): RedirectResponse
    {
        // Products in this category are moved to "Default" by the service.
        $this->categoryService->deleteCategory($category);

        return redirect()
            ->route('admin.categories.index')
            ->with('successMessage', 'Category deleted. Its products were moved to Default.');
    }
}
