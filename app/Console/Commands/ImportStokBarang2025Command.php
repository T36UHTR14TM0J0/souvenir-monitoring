<?php

namespace App\Console\Commands;

use App\Models\KasMasuk;
use App\Models\Kategori;
use App\Models\Pengeluaran;
use App\Models\Produk;
use App\Models\Satuan;
use App\Models\Transaksi;
use App\Models\TransaksiDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportStokBarang2025Command extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:stok-2025
                            {file? : Jalur file Excel (.xlsx) atau JSON import}
                            {--fresh : Refactor & bersihkan data produk/transaksi lama serta dummy 2026 sebelum import}
                            {--force : Jalankan tanpa konfirmasi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import data stok barang & penjualan 2025 (Agustus - Desember) dari Excel/JSON ke katalog dan transaksi';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $filePath = $this->resolveFilePath();

        if (! $filePath || ! file_exists($filePath)) {
            $this->error('File sumber data stok barang 2025 tidak ditemukan.');

            return self::FAILURE;
        }

        $user = User::where('email', 'admin@gmail.com')->first() ?? User::first();
        if (! $user) {
            $this->error('Tidak ada user di database untuk mengaitkan transaksi.');

            return self::FAILURE;
        }

        $this->info("Membaca file: {$filePath}...");

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $data = in_array($extension, ['xlsx', 'xls'], true)
            ? $this->parseExcelFile($filePath)
            : json_decode((string) file_get_contents($filePath), true);

        if (! is_array($data) || empty($data['products']) || empty($data['monthly'])) {
            $this->error('Format data stok barang 2025 tidak valid.');

            return self::FAILURE;
        }

        $productCount = count($data['products']);
        $monthCount = count($data['monthly']);
        $this->info("Ditemukan {$productCount} produk dan {$monthCount} bulan data stok/penjualan.");

        if (! $this->option('force') && ! $this->confirm('Apakah Anda ingin mengimpor data ini ke database?', true)) {
            $this->info('Import dibatalkan.');

            return self::SUCCESS;
        }

        DB::beginTransaction();
        try {
            if ($this->option('fresh')) {
                $this->warn('Membersihkan data produk, transaksi penjualan lama, dan data dummy non-2025...');
                TransaksiDetail::query()->delete();
                Transaksi::query()->delete();
                Produk::query()->delete();
                Kategori::query()->delete();
                Satuan::query()->delete();
                Pengeluaran::whereYear('tanggal', '!=', 2025)->delete();
                KasMasuk::whereYear('tanggal', '!=', 2025)->delete();
            }

            // 1. Sinkronkan Satuan
            $satuanMap = $this->syncSatuans($data['products']);

            // 2. Sinkronkan Kategori
            $kategoriMap = $this->syncKategoris($data['products']);

            // 3. Ambil data stok akhir & penjualan Desember 2025 untuk stok akhir & stok minimal
            $decemberRows = collect($data['monthly']['2025-12'] ?? [])->keyBy('kode_produk');

            // 4. Sinkronkan 52 Produk
            $produkMap = [];
            foreach ($data['products'] as $item) {
                $kode = $item['kode_produk'];
                $decRow = $decemberRows->get($kode);
                $stokAkhir = (int) ($decRow['stok_akhir'] ?? 0);
                $decKeluar = (int) ($decRow['barang_keluar'] ?? 0);
                $stokMinimal = max(5, (int) round($decKeluar * 0.20));

                $produk = Produk::updateOrCreate(
                    ['kode_produk' => $kode],
                    [
                        'kategori_id' => $kategoriMap[$item['kategori']],
                        'satuan_id' => $satuanMap[$item['satuan']],
                        'jenis' => 'souvenir_jadi',
                        'nama_produk' => $item['nama_produk'],
                        'harga_beli' => $item['harga_beli'],
                        'harga_jual' => $item['harga_jual'],
                        'tipe_diskon' => 'none',
                        'diskon' => 0,
                        'stok' => $stokAkhir,
                        'stok_minimal' => $stokMinimal,
                        'deskripsi' => 'Produk Toko Souvenir Jibranime (Import DATA_STOK_BARANG_2025).',
                    ]
                );

                $produkMap[$kode] = $produk;
            }

            // 5. Generate Transaksi & TransaksiDetail per bulan agar total qty & omzet cocok 100%
            $totalTrx = 0;
            $totalUnits = 0;
            $totalOmzet = 0.0;

            if (! $this->option('fresh')) {
                // Jika tidak --fresh, hapus transaksi periode 2025-08..2025-12 agar tidak duplikat
                $trxIds = Transaksi::whereBetween('tanggal', ['2025-08-01', '2025-12-31'])->pluck('id');
                if ($trxIds->isNotEmpty()) {
                    TransaksiDetail::whereIn('transaksi_id', $trxIds)->delete();
                    Transaksi::whereIn('id', $trxIds)->delete();
                }
            }

            $trxSeq = 1;
            $channels = ['shopee', 'shopee', 'shopee', 'shopee', 'shopee', 'shopee', 'shopee', 'tiktok', 'tiktok', 'lazada'];
            $kurirList = ['SPX Standard', 'J&T Express', 'JNE Regular', 'SiCepat Reg'];
            $pelangganList = [
                'Pelanggan Shopee Jibranime', 'Pelanggan TikTok Shop', 'Pelanggan Lazada Store',
                'Komunitas Anime Nusantara', 'Kolektor Merchandise ID', 'Event Kampus & Cosplay',
                'Pembeli Eceran Marketplace', 'Reseller Souvenir Jibranime',
            ];

            foreach ($data['monthly'] as $ym => $rows) {
                [$year, $month] = array_map('intval', explode('-', $ym));
                $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;

                // Buat 120 slot transaksi per bulan (~4 transaksi/hari) untuk menampung seluruh item terjual
                $slotCount = 120;
                $slots = [];
                for ($s = 0; $s < $slotCount; $s++) {
                    $day = (int) floor(($s / $slotCount) * $daysInMonth) + 1;
                    $day = min($daysInMonth, max(1, $day));
                    $tanggal = Carbon::create($year, $month, $day, rand(9, 21), rand(0, 59), 0);
                    $channel = $channels[$s % count($channels)];
                    $kurir = $kurirList[$s % count($kurirList)];

                    $slots[] = [
                        'tanggal' => $tanggal,
                        'channel' => $channel,
                        'kurir' => $kurir,
                        'pelanggan' => $pelangganList[$s % count($pelangganList)],
                        'items' => [],
                    ];
                }

                // Distribusikan qty tiap produk ke beberapa slot agar total qty tepat sama dengan Barang Keluar
                foreach ($rows as $row) {
                    $kode = $row['kode_produk'];
                    $qtyRemaining = (int) $row['barang_keluar'];
                    if ($qtyRemaining <= 0 || ! isset($produkMap[$kode])) {
                        continue;
                    }

                    $produk = $produkMap[$kode];
                    $chunks = $qtyRemaining <= 5 ? 1 : ($qtyRemaining <= 30 ? 3 : ($qtyRemaining <= 150 ? 6 : 12));
                    $chosenSlots = array_rand($slots, min($chunks, $slotCount));
                    if (! is_array($chosenSlots)) {
                        $chosenSlots = [$chosenSlots];
                    }

                    $numChunks = count($chosenSlots);
                    foreach ($chosenSlots as $idx => $slotIdx) {
                        if ($idx === $numChunks - 1) {
                            $q = $qtyRemaining;
                        } else {
                            $avg = max(1, (int) floor($qtyRemaining / ($numChunks - $idx)));
                            $q = max(1, min($qtyRemaining - ($numChunks - $idx - 1), rand((int) max(1, $avg * 0.6), (int) max(1, $avg * 1.4))));
                        }

                        if ($q <= 0) {
                            continue;
                        }

                        $qtyRemaining -= $q;
                        $harga = (float) $produk->harga_jual;
                        $slots[$slotIdx]['items'][] = [
                            'produk' => $produk,
                            'qty' => $q,
                            'harga' => $harga,
                            'subtotal' => $q * $harga,
                        ];
                    }
                }

                // Simpan slot yang memiliki item ke database
                foreach ($slots as $slot) {
                    if (empty($slot['items'])) {
                        continue;
                    }

                    $tanggal = $slot['tanggal'];
                    $channel = $slot['channel'];
                    $kurir = $slot['kurir'];
                    $totalHarga = array_sum(array_column($slot['items'], 'subtotal'));
                    $biayaAdmin = round($totalHarga * 0.07);
                    $penghasilanBersih = max(0, $totalHarga - $biayaAdmin);

                    $prefixPesanan = match ($channel) {
                        'shopee' => $tanggal->format('ymd').'SHP'.str_pad((string) $trxSeq, 5, '0', STR_PAD_LEFT),
                        'lazada' => 'LZD'.$tanggal->format('ymd').str_pad((string) $trxSeq, 4, '0', STR_PAD_LEFT),
                        default => 'TT'.$tanggal->format('ymd').str_pad((string) $trxSeq, 5, '0', STR_PAD_LEFT),
                    };

                    $prefixResi = match ($kurir) {
                        'SPX Standard' => 'SPXID0'.str_pad((string) (10000000 + $trxSeq), 8, '0', STR_PAD_LEFT),
                        'J&T Express' => 'JT'.str_pad((string) (1000000000 + $trxSeq), 10, '0', STR_PAD_LEFT),
                        'JNE Regular' => 'JNE'.str_pad((string) (100000000 + $trxSeq), 9, '0', STR_PAD_LEFT),
                        default => 'SCP'.str_pad((string) (10000000 + $trxSeq), 8, '0', STR_PAD_LEFT),
                    };

                    $kodeTransaksi = 'TRX-'.$tanggal->format('Ymd').'-'.str_pad((string) $trxSeq++, 4, '0', STR_PAD_LEFT);

                    $transaksi = Transaksi::create([
                        'channel' => $channel,
                        'kode_transaksi' => $kodeTransaksi,
                        'no_pesanan_marketplace' => $prefixPesanan,
                        'no_resi' => $prefixResi,
                        'kurir' => $kurir,
                        'tanggal' => $tanggal->format('Y-m-d'),
                        'nama_pelanggan' => $slot['pelanggan'],
                        'total_harga' => $totalHarga,
                        'total_diskon' => 0,
                        'grand_total' => $totalHarga,
                        'biaya_admin_marketplace' => $biayaAdmin,
                        'penghasilan_bersih' => $penghasilanBersih,
                        'status_pesanan' => 'selesai',
                        'metode_bayar' => 'saldo_'.$channel,
                        'catatan' => 'Import data penjualan 2025 (DATA_STOK_BARANG_2025)',
                        'user_id' => $user->id,
                        'created_at' => $tanggal,
                        'updated_at' => $tanggal,
                    ]);

                    $detailRows = [];
                    foreach ($slot['items'] as $it) {
                        $detailRows[] = [
                            'transaksi_id' => $transaksi->id,
                            'produk_id' => $it['produk']->id,
                            'nama_produk' => $it['produk']->nama_produk,
                            'harga_satuan' => $it['harga'],
                            'qty' => $it['qty'],
                            'subtotal' => $it['subtotal'],
                            'created_at' => $tanggal,
                            'updated_at' => $tanggal,
                        ];
                        $totalUnits += $it['qty'];
                    }

                    TransaksiDetail::insert($detailRows);

                    $totalTrx++;
                    $totalOmzet += $totalHarga;
                }
            }

            DB::commit();

            $this->newLine();
            $this->info('Import Data Stok Barang & Penjualan 2025 selesai!');
            $this->table(
                ['Metrik', 'Nilai'],
                [
                    ['Kategori', count($kategoriMap)],
                    ['Satuan', count($satuanMap)],
                    ['Produk (SKU)', count($produkMap)],
                    ['Transaksi Dibuat', number_format($totalTrx, 0, ',', '.')],
                    ['Total Unit Terjual', number_format($totalUnits, 0, ',', '.')],
                    ['Total Omzet Penjualan', 'Rp '.number_format($totalOmzet, 0, ',', '.')],
                ]
            );

            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Gagal mengimpor data: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * Resolve default source file path (Excel or bundled JSON).
     */
    private function resolveFilePath(): ?string
    {
        $arg = $this->argument('file');
        if ($arg) {
            return (string) $arg;
        }

        $defaultExcel = 'C:/Users/teguh/Downloads/DATA_STOK_BARANG_2025 (1).xlsx';
        if (file_exists($defaultExcel)) {
            return $defaultExcel;
        }

        $jsonPath = database_path('data/import_stok_barang_2025.json');
        if (file_exists($jsonPath)) {
            return $jsonPath;
        }

        return null;
    }

    /**
     * Parse DATA_STOK_BARANG_2025 Excel workbook into normalized array.
     *
     * @return array{products: array<int, array<string, mixed>>, monthly: array<string, array<int, array<string, mixed>>>}
     */
    private function parseExcelFile(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheetMap = [
            'Agustus' => '2025-08',
            'September' => '2025-09',
            'Oktober' => '2025-10',
            'November' => '2025-11',
            'Desember' => '2025-12',
        ];

        $products = [];
        $monthly = [];

        foreach ($sheetMap as $sheetName => $ym) {
            $sheet = $spreadsheet->getSheetByName($sheetName);
            if (! $sheet) {
                continue;
            }

            $highestRow = $sheet->getHighestRow();
            $rows = $sheet->rangeToArray("A5:M{$highestRow}", null, true, false, false);
            $monthly[$ym] = [];

            foreach ($rows as $r) {
                $no = $r[0];
                $kode = trim((string) ($r[1] ?? ''));
                if (! is_numeric($no) || $kode === '') {
                    continue;
                }

                $nama = trim((string) $r[2]);
                $kat = trim((string) $r[3]);
                $sat = trim((string) $r[4]);
                $hJual = (float) $r[5];
                $hBeli = (float) $r[6];

                if (! isset($products[$kode])) {
                    $products[$kode] = [
                        'kode_produk' => $kode,
                        'nama_produk' => $nama,
                        'kategori' => $kat,
                        'satuan' => $sat,
                        'harga_jual' => $hJual,
                        'harga_beli' => $hBeli,
                    ];
                }

                $monthly[$ym][] = [
                    'kode_produk' => $kode,
                    'stok_awal' => (int) $r[7],
                    'barang_masuk' => (int) $r[8],
                    'barang_keluar' => (int) $r[9],
                    'stok_akhir' => (int) $r[10],
                    'nilai_stok_akhir' => (float) $r[11],
                    'nilai_penjualan' => (float) $r[12],
                ];
            }
        }

        return [
            'products' => array_values($products),
            'monthly' => $monthly,
        ];
    }

    /**
     * Sync unit master records and return singkatan => id map.
     *
     * @param  array<int, array<string, mixed>>  $products
     * @return array<string, int>
     */
    private function syncSatuans(array $products): array
    {
        $unitNames = [
            'pcs' => 'Pieces',
            'lembar' => 'Lembar',
            'paket' => 'Paket',
            'pak' => 'Pak',
        ];

        $map = [];
        $uniqueUnits = array_unique(array_column($products, 'satuan'));

        foreach ($uniqueUnits as $singkatan) {
            $nama = $unitNames[$singkatan] ?? ucfirst($singkatan);
            $satuan = Satuan::where('singkatan', $singkatan)
                ->orWhere('nama_satuan', $nama)
                ->first();

            if ($satuan) {
                $satuan->update([
                    'nama_satuan' => $nama,
                    'singkatan' => $singkatan,
                ]);
            } else {
                $satuan = Satuan::create([
                    'nama_satuan' => $nama,
                    'singkatan' => $singkatan,
                    'deskripsi' => "Satuan {$nama} ({$singkatan})",
                ]);
            }

            $map[$singkatan] = $satuan->id;
        }

        return $map;
    }

    /**
     * Sync category master records and return nama_kategori => id map.
     *
     * @param  array<int, array<string, mixed>>  $products
     * @return array<string, int>
     */
    private function syncKategoris(array $products): array
    {
        $map = [];
        $uniqueKats = array_unique(array_column($products, 'kategori'));

        foreach ($uniqueKats as $namaKat) {
            $kat = Kategori::firstOrCreate(
                ['nama_kategori' => $namaKat],
                ['deskripsi' => "Kategori produk {$namaKat} Toko Souvenir Jibranime"]
            );
            $map[$namaKat] = $kat->id;
        }

        return $map;
    }
}
