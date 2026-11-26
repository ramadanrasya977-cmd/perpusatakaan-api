<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $books = Book::query()
            ->when($validated['search'] ?? null, function ($query, $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($validated['per_page'] ?? 15);

        return response()->json([
            'success' => true,
            'message' => 'Daftar buku.',
            'data' => $books,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $book = Book::create($this->validateBook($request));

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil ditambahkan.',
            'data' => $book,
        ], 201);
    }

    public function show(Book $book): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail buku.',
            'data' => $book,
        ]);
    }

    public function update(Request $request, Book $book): JsonResponse
    {
        $book->update($this->validateBook($request, $book));

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil diperbarui.',
            'data' => $book->fresh(),
        ]);
    }

    public function destroy(Book $book): JsonResponse
    {
        if ($book->loans()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Buku tidak dapat dihapus karena memiliki riwayat peminjaman.',
                'data' => null,
            ], 409);
        }

        $book->delete();

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil dihapus.',
            'data' => null,
        ]);
    }

    private function validateBook(Request $request, ?Book $book = null): array
    {
        $required = $book === null || $request->isMethod('PUT') ? 'required' : 'sometimes';

        return $request->validate([
            'code' => [$required, 'string', 'max:50', Rule::unique('books', 'code')->ignore($book)],
            'title' => [$required, 'string', 'max:255'],
            'author' => [$required, 'string', 'max:255'],
            'publisher' => [$required, 'string', 'max:255'],
            'publication_year' => [$required, 'integer', 'min:1000', 'max:'.(now()->year + 1)],
            'category' => [$required, 'string', 'max:100'],
            'stock' => [$required, 'integer', 'min:0'],
        ]);
    }
}
