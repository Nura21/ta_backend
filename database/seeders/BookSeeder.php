<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $authors = Author::query()->pluck('id', 'name');
        $publishers = Publisher::query()->pluck('id', 'name');

        $books = [
            [
                'title' => 'Bumi Manusia',
                'isbn' => '9789799731234',
                'published_year' => 1980,
                'description' => 'The first book of the Buru Quartet, following Minke in late colonial Dutch East Indies.',
                'author' => 'Pramoedya Ananta Toer',
                'publisher' => 'Gramedia Pustaka Utama',
            ],
            [
                'title' => 'Anak Semua Bangsa',
                'isbn' => '9789799731241',
                'published_year' => 1980,
                'description' => 'The second novel of the Buru Quartet exploring awakening national consciousness.',
                'author' => 'Pramoedya Ananta Toer',
                'publisher' => 'Gramedia Pustaka Utama',
            ],
            [
                'title' => 'Jejak Langkah',
                'isbn' => '9789799731258',
                'published_year' => 1985,
                'description' => 'The third installment in the Buru Quartet depicting early press and organization movements.',
                'author' => 'Pramoedya Ananta Toer',
                'publisher' => 'Gramedia Pustaka Utama',
            ],
            [
                'title' => 'Laskar Pelangi',
                'isbn' => '9789793062792',
                'published_year' => 2005,
                'description' => 'An inspiring coming-of-age story about ten resilient students on Belitung Island.',
                'author' => 'Andrea Hirata',
                'publisher' => 'Bentang Pustaka',
            ],
            [
                'title' => 'Sang Pemimpi',
                'isbn' => '9789793062921',
                'published_year' => 2006,
                'description' => 'The sequel to Laskar Pelangi focusing on friendship, ambition, and the courage to dream.',
                'author' => 'Andrea Hirata',
                'publisher' => 'Bentang Pustaka',
            ],
            [
                'title' => 'Edensor',
                'isbn' => '9789791227025',
                'published_year' => 2007,
                'description' => 'Ikal and Arai journey to Europe on scholarship and confront unexpected realities.',
                'author' => 'Andrea Hirata',
                'publisher' => 'Bentang Pustaka',
            ],
            [
                'title' => 'Supernova: Kesatria, Putri, dan Bintang Jatuh',
                'isbn' => '9786022910015',
                'published_year' => 2001,
                'description' => 'A genre-blending novel intertwining physics, philosophy, and modern romance.',
                'author' => 'Dee Lestari',
                'publisher' => 'Bentang Pustaka',
            ],
            [
                'title' => 'Perahu Kertas',
                'isbn' => '9789791227780',
                'published_year' => 2009,
                'description' => 'The story of Kugy and Keenan navigating art, ideals, and love.',
                'author' => 'Dee Lestari',
                'publisher' => 'Bentang Pustaka',
            ],
            [
                'title' => 'Aroma Karsa',
                'isbn' => '9786022914631',
                'published_year' => 2018,
                'description' => 'An olfactory adventure searching for a legendary mythical plant.',
                'author' => 'Dee Lestari',
                'publisher' => 'Bentang Pustaka',
            ],
            [
                'title' => 'Clean Code',
                'isbn' => '9780132350884',
                'published_year' => 2008,
                'description' => 'A handbook of agile software craftsmanship with practical principles and refactoring patterns.',
                'author' => 'Robert C. Martin',
                'publisher' => 'Prentice Hall',
            ],
            [
                'title' => 'Clean Architecture',
                'isbn' => '9780134494166',
                'published_year' => 2017,
                'description' => 'A craftsman guide to software structure, boundaries, and maintainable design.',
                'author' => 'Robert C. Martin',
                'publisher' => 'Prentice Hall',
            ],
            [
                'title' => 'The Clean Coder',
                'isbn' => '9780137081073',
                'published_year' => 2011,
                'description' => 'A code of conduct for professional software developers.',
                'author' => 'Robert C. Martin',
                'publisher' => 'Prentice Hall',
            ],
            [
                'title' => 'Designing Data-Intensive Applications',
                'isbn' => '9781449373320',
                'published_year' => 2017,
                'description' => 'The big ideas behind reliable, scalable, and maintainable distributed data systems.',
                'author' => 'Martin Kleppmann',
                'publisher' => "O'Reilly Media",
            ],
            [
                'title' => 'Laut Bercerita',
                'isbn' => '9786024246945',
                'published_year' => 2017,
                'description' => 'A poignant historical novel centered on student activists and their families.',
                'author' => 'Leila S. Chudori',
                'publisher' => 'Kepustakaan Populer Gramedia',
            ],
            [
                'title' => 'Pulang',
                'isbn' => '9789799105158',
                'published_year' => 2012,
                'description' => 'A multi-generational story of political exiles in Paris longing for home.',
                'author' => 'Leila S. Chudori',
                'publisher' => 'Kepustakaan Populer Gramedia',
            ],
        ];

        foreach ($books as $item) {
            $authorId = $authors[$item['author']] ?? null;
            $publisherId = $publishers[$item['publisher']] ?? null;

            if ($authorId === null || $publisherId === null) {
                continue;
            }

            Book::query()->firstOrCreate(
                ['isbn' => $item['isbn']],
                [
                    'title' => $item['title'],
                    'isbn' => $item['isbn'],
                    'published_year' => $item['published_year'],
                    'description' => $item['description'],
                    'author_id' => $authorId,
                    'publisher_id' => $publisherId,
                ]
            );
        }
    }
}
