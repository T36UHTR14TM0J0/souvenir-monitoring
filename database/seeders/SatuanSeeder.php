<?php

namespace Database\Seeders;

use App\Models\Satuan;
use Illuminate\Database\Seeder;

class SatuanSeeder extends Seeder
{
    public function run(): void
    {
        $satuans = [
            [
                'nama_satuan' => 'Pieces',
                'singkatan' => 'pcs',
                'deskripsi' => 'Satuan Pieces (pcs)',
            ],
            [
                'nama_satuan' => 'Lembar',
                'singkatan' => 'lembar',
                'deskripsi' => 'Satuan Lembar (lembar)',
            ],
            [
                'nama_satuan' => 'Paket',
                'singkatan' => 'paket',
                'deskripsi' => 'Satuan Paket (paket)',
            ],
            [
                'nama_satuan' => 'Pak',
                'singkatan' => 'pak',
                'deskripsi' => 'Satuan Pak (pak)',
            ],
        ];

        foreach ($satuans as $item) {
            Satuan::updateOrCreate(
                ['singkatan' => $item['singkatan']],
                [
                    'nama_satuan' => $item['nama_satuan'],
                    'deskripsi' => $item['deskripsi'],
                ]
            );
        }

        $this->command->info('SatuanSeeder: '.count($satuans).' Satuan sesuai DATA_STOK_BARANG_2025 berhasil disinkronkan.');
    }
}
