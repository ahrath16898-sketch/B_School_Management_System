<?php

namespace App\Http\Controllers\Api;

use App\Models\LibraryBook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LibraryBookController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = LibraryBook::with(['category', 'addedBy'])->orderBy('title');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->boolean('available_only')) {
            $query->where('copies_available', '>', 0);
        }

        $this->applySearch($query, $request, ['title', 'author', 'isbn']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:book_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:50', 'unique:library_books,isbn'],
            'copies_total' => ['sometimes', 'integer', 'min:1'],
            'copies_available' => ['sometimes', 'integer', 'min:0'],
        ]);

        $total = $validated['copies_total'] ?? 1;
        $available = min($validated['copies_available'] ?? $total, $total);

        $book = LibraryBook::create([
            ...$validated,
            'copies_total' => $total,
            'copies_available' => $available,
            'added_by' => $request->user()?->id,
        ]);

        return $this->created($book->load(['category', 'addedBy']), 'Book added');
    }

    public function show(LibraryBook $libraryBook): JsonResponse
    {
        return $this->success($libraryBook->load(['category', 'addedBy', 'issues.student.user']));
    }

    public function update(Request $request, LibraryBook $libraryBook): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['sometimes', 'integer', 'exists:book_categories,id'],
            'title' => ['sometimes', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:50', Rule::unique('library_books', 'isbn')->ignore($libraryBook->id)],
            'copies_total' => ['sometimes', 'integer', 'min:1'],
            'copies_available' => ['sometimes', 'integer', 'min:0'],
        ]);

        $libraryBook->update($validated);

        return $this->success($libraryBook->load('category'), 'Book updated');
    }

    public function destroy(LibraryBook $libraryBook): JsonResponse
    {
        $libraryBook->delete();

        return $this->success(null, 'Book deleted');
    }
}
