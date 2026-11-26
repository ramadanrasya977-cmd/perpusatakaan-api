<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:borrowed,returned'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $loans = Loan::with(['member', 'book'])
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate($validated['per_page'] ?? 15);

        return response()->json([
            'success' => true,
            'message' => 'Daftar peminjaman.',
            'data' => $loans,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'loan_date' => ['required', 'date', 'before_or_equal:today'],
            'due_date' => ['required', 'date', 'after_or_equal:loan_date'],
        ]);

        $loan = DB::transaction(function () use ($validated): Loan {
            $book = Book::query()->lockForUpdate()->findOrFail($validated['book_id']);

            if ($book->stock < 1) {
                throw ValidationException::withMessages([
                    'book_id' => ['Stok buku tidak tersedia.'],
                ]);
            }

            $book->decrement('stock');

            return Loan::create([
                ...$validated,
                'status' => 'borrowed',
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Peminjaman berhasil dicatat.',
            'data' => $loan->load(['member', 'book']),
        ], 201);
    }

    public function show(Loan $loan): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail peminjaman.',
            'data' => $loan->load(['member', 'book']),
        ]);
    }

    public function returnBook(Request $request, Loan $loan): JsonResponse
    {
        $validated = $request->validate([
            'returned_at' => ['sometimes', 'date', 'after_or_equal:'.$loan->loan_date->format('Y-m-d')],
        ]);

        $loan = DB::transaction(function () use ($loan, $validated): Loan {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->id);

            if ($lockedLoan->status === 'returned') {
                abort(response()->json([
                    'success' => false,
                    'message' => 'Peminjaman ini sudah dikembalikan.',
                    'data' => null,
                ], 409));
            }

            $book = Book::query()->lockForUpdate()->findOrFail($lockedLoan->book_id);
            $book->increment('stock');

            $lockedLoan->update([
                'status' => 'returned',
                'returned_at' => $validated['returned_at'] ?? now()->toDateString(),
            ]);

            return $lockedLoan;
        });

        return response()->json([
            'success' => true,
            'message' => 'Pengembalian berhasil dicatat.',
            'data' => $loan->load(['member', 'book']),
        ]);
    }
}
