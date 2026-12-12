<?php

namespace Database\Seeders;

use App\Models\Author;
use Illuminate\Database\Seeder;

class AuthorSeeder extends Seeder
{
    public function run(): void
    {
        $authors = [
            [
                'name' => 'Pramoedya Ananta Toer',
                'bio' => 'Indonesian novelist and essayist best known for the Buru Quartet historical fiction series.',
                'birth_date' => '1925-02-06',
            ],
            [
                'name' => 'Andrea Hirata',
                'bio' => 'Indonesian author widely recognized for Laskar Pelangi and stories celebrating education.',
                'birth_date' => '1967-10-24',
            ],
            [
                'name' => 'Dee Lestari',
                'bio' => 'Indonesian writer and singer-songwriter known for the Supernova science-fiction and philosophy series.',
                'birth_date' => '1976-01-20',
            ],
            [
                'name' => 'Robert C. Martin',
                'bio' => 'Software engineer and author focused on software craftsmanship, clean code, and agile principles.',
                'birth_date' => '1952-12-05',
            ],
            [
                'name' => 'Martin Kleppmann',
                'bio' => 'Distributed systems researcher and author of Designing Data-Intensive Applications.',
                'birth_date' => '1981-01-01',
            ],
            [
                'name' => 'Leila S. Chudori',
                'bio' => 'Indonesian journalist and novelist known for historically grounded literary fiction.',
                'birth_date' => '1962-12-12',
            ],
        ];

        foreach ($authors as $author) {
            Author::query()->firstOrCreate(
                ['name' => $author['name']],
                $author
            );
        }
    }
}
