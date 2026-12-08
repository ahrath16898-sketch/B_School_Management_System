<?php

namespace App\Http\Controllers\Api;

use App\Models\BookIssue;
use App\Models\LibraryBook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookIssueController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = BookIssue::with(['book', 'student.user', 'issuedBy'])->latest('id');

        foreach (['book_id', 'student_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->integer($filter));
            }
        }

        if ($request->boolean('unreturned_only')) {
            $query->whereNull('returned_at');
        }

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:library_books,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'issued_at' => ['required', 'date'],
            'due_at' => ['required', 'date', 'after_or_equal:issued_at'],
        ]);

        $issue = DB::transaction(function () use ($validated, $request) {
            $book = LibraryBook::lockForUpdate()->findOrFail($validated['book_id']);

            if ($book->copies_available < 1) {
                throw ValidationException::withMessages([
                    'book_id' => ['No available copies left for this book.'],
                ]);
            }

            $book->decrement('copies_available');

            return BookIssue::create([
                ...$validated,
                'issued_by' => $request->user()?->id,
            ]);
        });

        return $this->created($issue->load(['book', 'student.user', 'issuedBy']), 'Book issued');
    }

    public function show(BookIssue $bookIssue): JsonResponse
    {
        return $this->success($bookIssue->load(['book', 'student.user', 'issuedBy']));
    }

    public function returnBook(Request $request, BookIssue $bookIssue): JsonResponse
    {
        $validated = $request->validate([
            'returned_at' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($bookIssue, $validated) {
            $issue = BookIssue::lockForUpdate()->findOrFail($bookIssue->id);
            if ($issue->returned_at !== null) {
                throw ValidationException::withMessages([
                    'returned_at' => ['This book issue has already been returned.'],
                ]);
            }

            $book = LibraryBook::lockForUpdate()->findOrFail($issue->book_id);
            $issue->update(['returned_at' => $validated['returned_at'] ?? now()->toDateString()]);

            if ($book->copies_available < $book->copies_total) {
                $book->increment('copies_available');
            }
        });

        return $this->success($bookIssue->fresh(['book', 'student.user']), 'Book returned');
    }

    public function destroy(BookIssue $bookIssue): JsonResponse
    {
        DB::transaction(function () use ($bookIssue) {
            $issue = BookIssue::lockForUpdate()->findOrFail($bookIssue->id);
            if ($issue->returned_at === null) {
                $book = LibraryBook::lockForUpdate()->find($issue->book_id);
                if ($book && $book->copies_available < $book->copies_total) {
                    $book->increment('copies_available');
                }
            }
            $issue->delete();
        });

        return $this->success(null, 'Book issue deleted');
    }
}
