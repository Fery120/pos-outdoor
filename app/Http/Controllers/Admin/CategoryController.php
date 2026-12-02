<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\CategoryManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('categories.index', [
            'categories' => Category::query()
                ->withCount(['items as items_count' => fn ($query) => $query->withTrashed()])
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('categories.create');
    }

    public function store(StoreCategoryRequest $request, CategoryManagementService $categories): RedirectResponse
    {
        $categories->create($request->validated('name'));

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        return view('categories.edit', ['category' => $category]);
    }

    public function update(
        UpdateCategoryRequest $request,
        Category $category,
        CategoryManagementService $categories,
    ): RedirectResponse {
        $categories->update($category, $request->validated('name'));

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category, CategoryManagementService $categories): RedirectResponse
    {
        $categories->delete($category);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dihapus.');
    }
}
