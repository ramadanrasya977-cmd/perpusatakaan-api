<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_api_root_returns_endpoint_information(): void
    {
        $this->getJson('/api')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.login.path', '/api/login');
    }

    public function test_book_can_be_created_listed_updated_and_deleted(): void
    {
        $bookData = [
            'code' => 'BK-100',
            'title' => 'Dasar API',
            'author' => 'A. Penulis',
            'publisher' => 'Penerbit',
            'publication_year' => 2025,
            'category' => 'Teknologi',
            'stock' => 3,
        ];

        $this->postJson('/api/books', $bookData)
            ->assertCreated()
            ->assertJsonPath('data.code', 'BK-100');

        $book = Book::firstOrFail();

        $this->getJson('/api/books?search=Dasar')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $book->id);
        $this->getJson("/api/books/{$book->id}")
            ->assertOk()
            ->assertJsonPath('data.code', 'BK-100');

        $this->patchJson("/api/books/{$book->id}", ['title' => 'Dasar REST API'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Dasar REST API');

        $this->deleteJson("/api/books/{$book->id}")
            ->assertOk();

        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_loan_and_return_update_stock_and_reject_duplicate_return(): void
    {
        $book = Book::create([
            'code' => 'BK-200',
            'title' => 'Buku Tes',
            'author' => 'A. Penulis',
            'publisher' => 'Penerbit',
            'publication_year' => 2025,
            'category' => 'Umum',
            'stock' => 1,
        ]);
        $member = Member::create([
            'member_number' => 'AG-200',
            'name' => 'Anggota Tes',
            'address' => 'Alamat Tes',
            'contact' => '08123456789',
        ]);
        $loanData = [
            'book_id' => $book->id,
            'member_id' => $member->id,
            'loan_date' => '2025-01-01',
            'due_date' => '2025-01-14',
        ];

        $loanResponse = $this->postJson('/api/loans', $loanData)
            ->assertCreated()
            ->assertJsonPath('data.status', 'borrowed');

        $loanId = $loanResponse->json('data.id');
        $this->assertDatabaseHas('books', ['id' => $book->id, 'stock' => 0]);
        $this->getJson('/api/loans?status=borrowed')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $loanId);
        $this->getJson("/api/loans/{$loanId}")
            ->assertOk()
            ->assertJsonPath('data.member.id', $member->id);

        $this->postJson("/api/loans/{$loanId}/return", ['returned_at' => '2025-01-10'])
            ->assertOk()
            ->assertJsonPath('data.status', 'returned');

        $this->assertDatabaseHas('books', ['id' => $book->id, 'stock' => 1]);

        $this->postJson("/api/loans/{$loanId}/return")
            ->assertStatus(409);

        $this->assertDatabaseHas('books', ['id' => $book->id, 'stock' => 1]);
    }

    public function test_loan_cannot_be_created_without_available_stock(): void
    {
        $book = Book::create([
            'code' => 'BK-300',
            'title' => 'Buku Habis',
            'author' => 'A. Penulis',
            'publisher' => 'Penerbit',
            'publication_year' => 2025,
            'category' => 'Umum',
            'stock' => 0,
        ]);
        $member = Member::create([
            'member_number' => 'AG-300',
            'name' => 'Anggota Tes',
            'address' => 'Alamat Tes',
            'contact' => '08123456789',
        ]);

        $this->postJson('/api/loans', [
            'book_id' => $book->id,
            'member_id' => $member->id,
            'loan_date' => '2025-01-01',
            'due_date' => '2025-01-14',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('loans', 0);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'stock' => 0]);
    }

    public function test_api_resources_require_authentication(): void
    {
        auth()->logout();

        $this->getJson('/api/books')->assertUnauthorized();
    }

    public function test_member_can_be_created_listed_updated_and_deleted(): void
    {
        $memberData = [
            'member_number' => 'AG-400',
            'name' => 'Anggota API',
            'address' => 'Jl. API No. 4',
            'contact' => '08123456789',
        ];

        $this->postJson('/api/members', $memberData)
            ->assertCreated()
            ->assertJsonPath('data.member_number', 'AG-400');

        $member = Member::firstOrFail();

        $this->getJson('/api/members?search=Anggota')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $member->id);
        $this->getJson("/api/members/{$member->id}")
            ->assertOk()
            ->assertJsonPath('data.member_number', 'AG-400');

        $this->patchJson("/api/members/{$member->id}", ['name' => 'Anggota Diperbarui'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Anggota Diperbarui');

        $this->deleteJson("/api/members/{$member->id}")
            ->assertOk();

        $this->assertDatabaseMissing('members', ['id' => $member->id]);
    }

    public function test_user_can_register_and_log_in_to_get_an_api_token(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.com',
            'password' => 'password123',
        ])->assertCreated()
            ->assertJsonPath('success', true);

        $this->postJson('/api/login', [
            'email' => 'baru@example.com',
            'password' => 'salah',
        ])->assertUnauthorized();

        $this->postJson('/api/login', [
            'email' => 'baru@example.com',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('data.user.email', 'baru@example.com')
            ->assertJsonStructure(['data' => ['token']]);
    }
}
