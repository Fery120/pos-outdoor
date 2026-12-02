<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryManagementService
{
    public function create(string $name): Category
    {
        return Category::create([
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
        ]);
    }

    public function update(Category $category, string $name): void
    {
        $category->update([
            'name' => $name,
            'slug' => $this->uniqueSlug($name, $category),
        ]);
    }

    public function delete(Category $category): void
    {
        DB::transaction(function () use ($category): void {
            $lockedCategory = Category::query()->lockForUpdate()->findOrFail($category->getKey());

            if ($lockedCategory->items()->withTrashed()->exists()) {
                throw ValidationException::withMessages([
                    'category' => 'Kategori tidak dapat dihapus karena masih digunakan oleh alat.',
                ]);
            }

            $lockedCategory->delete();
        });
    }

    private function uniqueSlug(string $name, ?Category $ignore = null): string
    {
        $baseSlug = Str::slug($name) ?: 'kategori';
        $slug = $baseSlug;
        $suffix = 2;

        while (Category::query()
            ->where('slug', $slug)
            ->when($ignore, fn ($query) => $query->where('id', '!=', $ignore->getKey()))
            ->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
