<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BaseApiController extends Controller
{
    protected function success(mixed $data = null, string $message = 'Success', int $status = 200): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    protected function created(mixed $data = null, string $message = 'Created'): JsonResponse
    {
        return $this->success($data, $message, 201);
    }

    protected function error(string $message, int $status = 422, array $errors = []): JsonResponse
    {
        $payload = ['message' => $message];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    protected function paginate(Builder $query, Request $request): LengthAwarePaginator
    {
        $perPage = (int) $request->integer('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        return $query->paginate($perPage);
    }

    protected function applySearch(Builder $query, Request $request, array $columns): Builder
    {
        $term = trim((string) $request->query('search', ''));
        if ($term === '' || $columns === []) {
            return $query;
        }

        $needle = '%' . mb_strtolower($term) . '%';

        return $query->where(function (Builder $sub) use ($columns, $needle) {
            foreach ($columns as $column) {
                $sub->orWhereRaw("LOWER({$column}) LIKE ?", [$needle]);
            }
        });
    }

    protected function resolveLinkedUserId(array $validated): int
    {
        if (! empty($validated['user_id'])) {
            return (int) $validated['user_id'];
        }

        $user = \App\Models\User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => \Illuminate\Support\Facades\Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'status' => $validated['status'] ?? true,
        ]);

        return $user->id;
    }
}
