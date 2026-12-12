<?php

namespace Database\Seeders;

use App\Models\Publisher;
use Illuminate\Database\Seeder;

class PublisherSeeder extends Seeder
{
    public function run(): void
    {
        $publishers = [
            [
                'name' => 'Gramedia Pustaka Utama',
                'address' => 'Jl. Palmerah Barat No. 29-37, Jakarta, Indonesia',
                'website' => 'https://gpu.id',
            ],
            [
                'name' => 'Bentang Pustaka',
                'address' => 'Jl. Plemburan No. 1, Pogung Lor, Yogyakarta, Indonesia',
                'website' => 'https://bentangpustaka.com',
            ],
            [
                'name' => 'Kepustakaan Populer Gramedia',
                'address' => 'Gedung Kompas Gramedia, Jakarta Pusat, Indonesia',
                'website' => 'https://penerbitkpg.id',
            ],
            [
                'name' => 'Prentice Hall',
                'address' => 'Upper Saddle River, New Jersey, USA',
                'website' => 'https://www.pearson.com',
            ],
            [
                'name' => "O'Reilly Media",
                'address' => '1005 Gravenstein Highway North, Sebastopol, CA, USA',
                'website' => 'https://www.oreilly.com',
            ],
        ];

        foreach ($publishers as $publisher) {
            Publisher::query()->firstOrCreate(
                ['name' => $publisher['name']],
                $publisher
            );
        }
    }
}
