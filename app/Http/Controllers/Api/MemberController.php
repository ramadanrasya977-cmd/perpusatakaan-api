<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $members = Member::query()
            ->when($validated['search'] ?? null, function ($query, $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('member_number', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($validated['per_page'] ?? 15);

        return response()->json([
            'success' => true,
            'message' => 'Daftar anggota.',
            'data' => $members,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $member = Member::create($this->validateMember($request));

        return response()->json([
            'success' => true,
            'message' => 'Anggota berhasil ditambahkan.',
            'data' => $member,
        ], 201);
    }

    public function show(Member $member): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail anggota.',
            'data' => $member,
        ]);
    }

    public function update(Request $request, Member $member): JsonResponse
    {
        $member->update($this->validateMember($request, $member));

        return response()->json([
            'success' => true,
            'message' => 'Anggota berhasil diperbarui.',
            'data' => $member->fresh(),
        ]);
    }

    public function destroy(Member $member): JsonResponse
    {
        if ($member->loans()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Anggota tidak dapat dihapus karena memiliki riwayat peminjaman.',
                'data' => null,
            ], 409);
        }

        $member->delete();

        return response()->json([
            'success' => true,
            'message' => 'Anggota berhasil dihapus.',
            'data' => null,
        ]);
    }

    private function validateMember(Request $request, ?Member $member = null): array
    {
        $required = $member === null || $request->isMethod('PUT') ? 'required' : 'sometimes';

        return $request->validate([
            'member_number' => [$required, 'string', 'max:50', Rule::unique('members', 'member_number')->ignore($member)],
            'name' => [$required, 'string', 'max:255'],
            'address' => [$required, 'string', 'max:2000'],
            'contact' => [$required, 'string', 'max:100'],
        ]);
    }
}
