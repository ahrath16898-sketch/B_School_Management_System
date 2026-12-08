<?php

namespace App\Http\Controllers\Api;

use App\Models\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Audit::with(['user', 'auditable'])->latest('id');

        foreach (['user_id', 'auditable_id'] as $intFilter) {
            if ($request->filled($intFilter)) {
                $query->where($intFilter, $request->integer($intFilter));
            }
        }

        foreach (['event', 'auditable_type'] as $strFilter) {
            if ($request->filled($strFilter)) {
                $query->where($strFilter, $request->query($strFilter));
            }
        }

        return $this->success($this->paginate($query, $request));
    }

    public function show(Audit $audit): JsonResponse
    {
        return $this->success($audit->load(['user', 'auditable']));
    }
}
