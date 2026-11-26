<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: 'Perpustakaan API',
    version: '1.0.0',
    description: 'API untuk mengelola buku, anggota, peminjaman, dan pengembalian.'
)]
#[OA\Server(url: '/', description: 'Server aplikasi saat ini')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum token'
)]
#[OA\Tag(name: 'Autentikasi')]
#[OA\Tag(name: 'Buku')]
#[OA\Tag(name: 'Anggota')]
#[OA\Tag(name: 'Peminjaman')]
final class ApiSpec
{
    #[OA\Post(
        path: '/api/register',
        tags: ['Autentikasi'],
        summary: 'Daftarkan akun dan buat token API',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name', 'email', 'password'],
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'Admin Perpustakaan'),
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'admin@example.com'),
                new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password'),
            ]
        )),
        responses: [
            new OA\Response(response: 201, description: 'Akun dan token berhasil dibuat'),
            new OA\Response(response: 422, description: 'Data tidak valid'),
        ]
    )]
    public function register(): void {}

    #[OA\Post(
        path: '/api/login',
        tags: ['Autentikasi'],
        summary: 'Login dan dapatkan token API',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['email', 'password'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'admin@example.com'),
                new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password'),
            ]
        )),
        responses: [
            new OA\Response(response: 200, description: 'Login berhasil, token dikembalikan'),
            new OA\Response(response: 401, description: 'Email atau kata sandi salah'),
            new OA\Response(response: 422, description: 'Data tidak valid'),
        ]
    )]
    public function login(): void {}

    #[OA\Get(
        path: '/api/me',
        tags: ['Autentikasi'],
        summary: 'Lihat profil akun yang sedang login',
        security: [['sanctum' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Profil pengguna'),
            new OA\Response(response: 401, description: 'Token tidak valid atau tidak dikirim'),
        ]
    )]
    public function profile(): void {}

    #[OA\Post(
        path: '/api/logout',
        tags: ['Autentikasi'],
        summary: 'Hapus token yang sedang digunakan',
        security: [['sanctum' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Logout berhasil'),
            new OA\Response(response: 401, description: 'Token tidak valid atau tidak dikirim'),
        ]
    )]
    public function logout(): void {}

    #[OA\Get(
        path: '/api/books',
        tags: ['Buku'],
        summary: 'Daftar buku dengan pencarian dan paginasi',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Daftar buku'),
            new OA\Response(response: 401, description: 'Token tidak valid atau tidak dikirim'),
        ]
    )]
    public function listBooks(): void {}

    #[OA\Post(
        path: '/api/books',
        tags: ['Buku'],
        summary: 'Tambahkan buku',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['code', 'title', 'author', 'publisher', 'publication_year', 'category', 'stock'],
            properties: [
                new OA\Property(property: 'code', type: 'string', example: 'BK-002'),
                new OA\Property(property: 'title', type: 'string', example: 'Belajar Basis Data'),
                new OA\Property(property: 'author', type: 'string', example: 'Dewi Penulis'),
                new OA\Property(property: 'publisher', type: 'string', example: 'Penerbit Contoh'),
                new OA\Property(property: 'publication_year', type: 'integer', example: 2025),
                new OA\Property(property: 'category', type: 'string', example: 'Teknologi'),
                new OA\Property(property: 'stock', type: 'integer', minimum: 0, example: 4),
            ]
        )),
        responses: [
            new OA\Response(response: 201, description: 'Buku berhasil dibuat'),
            new OA\Response(response: 422, description: 'Data tidak valid'),
        ]
    )]
    public function createBook(): void {}

    #[OA\Get(
        path: '/api/books/{book}',
        tags: ['Buku'],
        summary: 'Lihat detail buku',
        security: [['sanctum' => []]],
        parameters: [new OA\Parameter(name: 'book', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Detail buku'),
            new OA\Response(response: 404, description: 'Buku tidak ditemukan'),
        ]
    )]
    public function showBook(): void {}

    #[OA\Put(
        path: '/api/books/{book}',
        tags: ['Buku'],
        summary: 'Ubah seluruh data buku',
        security: [['sanctum' => []]],
        parameters: [new OA\Parameter(name: 'book', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['code', 'title', 'author', 'publisher', 'publication_year', 'category', 'stock'],
            properties: [
                new OA\Property(property: 'code', type: 'string'),
                new OA\Property(property: 'title', type: 'string'),
                new OA\Property(property: 'author', type: 'string'),
                new OA\Property(property: 'publisher', type: 'string'),
                new OA\Property(property: 'publication_year', type: 'integer'),
                new OA\Property(property: 'category', type: 'string'),
                new OA\Property(property: 'stock', type: 'integer', minimum: 0),
            ]
        )),
        responses: [new OA\Response(response: 200, description: 'Buku berhasil diubah')]
    )]
    public function updateBook(): void {}

    #[OA\Patch(
        path: '/api/books/{book}',
        tags: ['Buku'],
        summary: 'Ubah sebagian data buku',
        security: [['sanctum' => []]],
        parameters: [new OA\Parameter(name: 'book', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'title', type: 'string'),
                new OA\Property(property: 'stock', type: 'integer', minimum: 0),
            ]
        )),
        responses: [new OA\Response(response: 200, description: 'Buku berhasil diubah')]
    )]
    public function patchBook(): void {}

    #[OA\Delete(
        path: '/api/books/{book}',
        tags: ['Buku'],
        summary: 'Hapus buku tanpa riwayat peminjaman',
        security: [['sanctum' => []]],
        parameters: [new OA\Parameter(name: 'book', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Buku berhasil dihapus'),
            new OA\Response(response: 409, description: 'Buku memiliki riwayat peminjaman'),
        ]
    )]
    public function deleteBook(): void {}

    #[OA\Get(
        path: '/api/members',
        tags: ['Anggota'],
        summary: 'Daftar anggota dengan pencarian dan paginasi',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
        ],
        responses: [new OA\Response(response: 200, description: 'Daftar anggota')]
    )]
    public function listMembers(): void {}

    #[OA\Post(
        path: '/api/members',
        tags: ['Anggota'],
        summary: 'Tambahkan anggota',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['member_number', 'name', 'address', 'contact'],
            properties: [
                new OA\Property(property: 'member_number', type: 'string', example: 'AG-002'),
                new OA\Property(property: 'name', type: 'string', example: 'Budi Santoso'),
                new OA\Property(property: 'address', type: 'string', example: 'Jl. Merdeka No. 10'),
                new OA\Property(property: 'contact', type: 'string', example: '081234567890'),
            ]
        )),
        responses: [new OA\Response(response: 201, description: 'Anggota berhasil dibuat')]
    )]
    public function createMember(): void {}

    #[OA\Get(
        path: '/api/members/{member}',
        tags: ['Anggota'],
        summary: 'Lihat detail anggota',
        security: [['sanctum' => []]],
        parameters: [new OA\Parameter(name: 'member', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Detail anggota')]
    )]
    public function showMember(): void {}

    #[OA\Put(
        path: '/api/members/{member}',
        tags: ['Anggota'],
        summary: 'Ubah data anggota',
        security: [['sanctum' => []]],
        parameters: [new OA\Parameter(name: 'member', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['member_number', 'name', 'address', 'contact'],
            properties: [
                new OA\Property(property: 'member_number', type: 'string'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'address', type: 'string'),
                new OA\Property(property: 'contact', type: 'string'),
            ]
        )),
        responses: [new OA\Response(response: 200, description: 'Anggota berhasil diubah')]
    )]
    public function updateMember(): void {}

    #[OA\Patch(
        path: '/api/members/{member}',
        tags: ['Anggota'],
        summary: 'Ubah sebagian data anggota',
        security: [['sanctum' => []]],
        parameters: [new OA\Parameter(name: 'member', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'contact', type: 'string'),
            ]
        )),
        responses: [new OA\Response(response: 200, description: 'Anggota berhasil diubah')]
    )]
    public function patchMember(): void {}

    #[OA\Delete(
        path: '/api/members/{member}',
        tags: ['Anggota'],
        summary: 'Hapus anggota tanpa riwayat peminjaman',
        security: [['sanctum' => []]],
        parameters: [new OA\Parameter(name: 'member', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Anggota berhasil dihapus')]
    )]
    public function deleteMember(): void {}

    #[OA\Get(
        path: '/api/loans',
        tags: ['Peminjaman'],
        summary: 'Daftar transaksi peminjaman',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['borrowed', 'returned'])),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
        ],
        responses: [new OA\Response(response: 200, description: 'Daftar peminjaman')]
    )]
    public function listLoans(): void {}

    #[OA\Post(
        path: '/api/loans',
        tags: ['Peminjaman'],
        summary: 'Catat peminjaman dan kurangi stok buku',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['member_id', 'book_id', 'loan_date', 'due_date'],
            properties: [
                new OA\Property(property: 'member_id', type: 'integer', example: 1),
                new OA\Property(property: 'book_id', type: 'integer', example: 1),
                new OA\Property(property: 'loan_date', type: 'string', format: 'date', example: '2025-01-10'),
                new OA\Property(property: 'due_date', type: 'string', format: 'date', example: '2025-01-24'),
            ]
        )),
        responses: [
            new OA\Response(response: 201, description: 'Peminjaman berhasil dicatat'),
            new OA\Response(response: 422, description: 'Data tidak valid atau stok kosong'),
        ]
    )]
    public function createLoan(): void {}

    #[OA\Get(
        path: '/api/loans/{loan}',
        tags: ['Peminjaman'],
        summary: 'Lihat detail peminjaman',
        security: [['sanctum' => []]],
        parameters: [new OA\Parameter(name: 'loan', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Detail peminjaman beserta buku dan anggota')]
    )]
    public function showLoan(): void {}

    #[OA\Post(
        path: '/api/loans/{loan}/return',
        tags: ['Peminjaman'],
        summary: 'Catat pengembalian dan tambahkan stok buku',
        security: [['sanctum' => []]],
        parameters: [new OA\Parameter(name: 'loan', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(content: new OA\JsonContent(
            properties: [new OA\Property(property: 'returned_at', type: 'string', format: 'date', example: '2025-01-20')]
        )),
        responses: [
            new OA\Response(response: 200, description: 'Pengembalian berhasil dicatat'),
            new OA\Response(response: 409, description: 'Peminjaman sudah dikembalikan'),
        ]
    )]
    public function returnLoan(): void {}
}
