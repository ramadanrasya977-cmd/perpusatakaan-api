<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@example.com'], [
            'name' => 'Admin Perpustakaan',
            'password' => 'password',
        ]);

        Book::firstOrCreate(['code' => 'BK-001'], [
            'title' => 'Belajar Pemrograman',
            'author' => 'Tim Perpustakaan',
            'publisher' => 'Penerbit Contoh',
            'publication_year' => 2024,
            'category' => 'Teknologi',
            'stock' => 5,
        ]);

        Member::firstOrCreate(['member_number' => 'AG-001'], [
            'name' => 'Anggota Contoh',
            'address' => 'Jl. Contoh No. 1',
            'contact' => '081234567890',
        ]);
    }
}
