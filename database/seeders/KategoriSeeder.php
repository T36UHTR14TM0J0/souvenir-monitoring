<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Notebook',
            'Cetak Custom',
            'Mousepad',
            'Lanyard & Tali',
            'Pin & Aksesori',
            'Aksesori Jepang',
            'Kalender',
            'Poster',
            'Gantungan Kunci',
            'Plushie & Dakimakura',
            'Paket Hampers',
            'Lainnya',
            'Alat Tulis',
        ];

        foreach ($categories as $nama) {
            Kategori::firstOrCreate(
                ['nama_kategori' => $nama],
                ['deskripsi' => "Kategori produk {$nama} Toko Souvenir Jibranime"]
            );
        }

        $this->command->info('KategoriSeeder: '.count($categories).' Kategori sesuai DATA_STOK_BARANG_2025 berhasil dibuat.');
    }
}
