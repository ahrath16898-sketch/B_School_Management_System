<?php

namespace App\Http\Controllers\Api;

use App\Models\BookCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookCategoryController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = BookCategory::withCount('books')->orderBy('name');
        $this->applySearch($query, $request, ['name', 'description']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:book_categories,name'],
            'description' => ['nullable', 'string'],
        ]);

        $category = BookCategory::create($validated);

        return $this->created($category, 'Book category created');
    }

    public function show(BookCategory $bookCategory): JsonResponse
    {
        return $this->success($bookCategory->load('books'));
    }

    public function update(Request $request, BookCategory $bookCategory): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255', Rule::unique('book_categories', 'name')->ignore($bookCategory->id)],
            'description' => ['nullable', 'string'],
        ]);

        $bookCategory->update($validated);

        return $this->success($bookCategory, 'Book category updated');
    }

    public function destroy(BookCategory $bookCategory): JsonResponse
    {
        $bookCategory->delete();

        return $this->success(null, 'Book category deleted');
    }
}
