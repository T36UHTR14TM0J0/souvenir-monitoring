<?php

namespace Database\Seeders;

use App\Models\Produk;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SatuanSeeder::class,
        ]);

        // Import data stok barang & penjualan 2025 (Agustus - Desember 2025)
        $stokExcelPath = 'C:/Users/teguh/Downloads/DATA_STOK_BARANG_2025 (1).xlsx';
        $stokJsonPath = database_path('data/import_stok_barang_2025.json');

        if (file_exists($stokExcelPath)) {
            $this->command->info('Mengimpor data stok & penjualan Excel 2025...');
            $this->command->call('import:stok-2025', [
                'file' => $stokExcelPath,
                '--fresh' => true,
                '--force' => true,
            ]);
        } elseif (file_exists($stokJsonPath)) {
            $this->command->info('Mengimpor data stok & penjualan 2025 (JSON)...');
            $this->command->call('import:stok-2025', [
                'file' => $stokJsonPath,
                '--fresh' => true,
                '--force' => true,
            ]);
        } else {
            $this->call([
                KategoriSeeder::class,
                ProdukSeeder::class,
                KasMasukSeeder::class,
                TransaksiSeeder::class,
                PengeluaranSeeder::class,
            ]);

            // Rekalkulasi stok produk jualan (Stok Awal - Total Terjual)
            $this->command->info('Mengkalkulasi ulang stok akhir produk...');
            foreach (Produk::all() as $p) {
                $totalJual = (int) $p->transaksiDetails()->sum('qty');
                $stokAkhir = max(15, $p->stok - $totalJual);
                $p->update(['stok' => $stokAkhir]);
            }
        }

        // Jalankan import data Excel / JSON Keuangan 2025 jika filenya tersedia
        $excelPath = 'C:/Users/teguh/Downloads/KEUANGAN TAHUN 2025 (2).xlsx';
        $jsonPath = database_path('data/import_keuangan_2025.json');

        if (file_exists($excelPath)) {
            $this->command->info('Mengimpor data historis Keuangan Excel 2025...');
            $this->command->call('import:keuangan-2025', [
                'file' => $excelPath,
                '--force' => true,
            ]);
        } elseif (file_exists($jsonPath)) {
            $this->command->info('Mengimpor data historis Keuangan 2025 (JSON)...');
            $this->command->call('import:keuangan-2025', [
                'file' => $jsonPath,
                '--force' => true,
            ]);
        }

        $this->command->info('Seluruh Database Seeder Monitoring Keuangan selesai dijalankan dengan sempurna!');
    }
}
