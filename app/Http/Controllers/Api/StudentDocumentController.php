<?php

namespace App\Http\Controllers\Api;

use App\Models\StudentDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentDocumentController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = StudentDocument::with(['student.user', 'uploader'])->latest('id');

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'type' => ['nullable', 'string', 'max:100'],
            'file' => ['required_without:file_path', 'file', 'max:10240'],
            'file_path' => ['required_without:file', 'string', 'max:500'],
        ]);

        $filePath = $request->hasFile('file')
            ? $request->file('file')->store('student_documents', 'public')
            : $validated['file_path'];

        $document = StudentDocument::create([
            'student_id' => $validated['student_id'],
            'type' => $validated['type'] ?? null,
            'file_path' => $filePath,
            'uploaded_by' => $request->user()?->id,
        ]);

        return $this->created($document->load(['student.user', 'uploader']), 'Document uploaded');
    }

    public function show(StudentDocument $studentDocument): JsonResponse
    {
        return $this->success($studentDocument->load(['student.user', 'uploader']));
    }

    public function destroy(StudentDocument $studentDocument): JsonResponse
    {
        if (Storage::disk('public')->exists($studentDocument->file_path)) {
            Storage::disk('public')->delete($studentDocument->file_path);
        }

        $studentDocument->delete();

        return $this->success(null, 'Document deleted');
    }
}
