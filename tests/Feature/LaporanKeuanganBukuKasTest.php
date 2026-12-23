<?php

namespace Tests\Feature;

use App\Models\KasMasuk;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class LaporanKeuanganBukuKasTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'laporan-view']);
        Permission::firstOrCreate(['name' => 'laporan-laba-rugi']);
        Permission::firstOrCreate(['name' => 'laporan-export']);

        $this->user = User::factory()->create(['is_active' => true]);
        $this->user->givePermissionTo(['laporan-view', 'laporan-laba-rugi', 'laporan-export']);
    }

    public function test_laporan_keuangan_displays_buku_kas_harian_excel_format_by_default(): void
    {
        KasMasuk::create([
            'kode_transaksi' => 'KM-20250828-0001',
            'tanggal' => '2025-08-28',
            'tipe' => 'modal_pemilik',
            'sumber' => 'Debit / Transfer',
            'jumlah' => 2000000,
            'keterangan' => 'SALDO',
            'user_id' => $this->user->id,
        ]);

        Pengeluaran::create([
            'kode_pengeluaran' => 'PGL-20250828-0001',
            'tanggal' => '2025-08-28',
            'tipe_alokasi' => 'bisnis',
            'kategori' => 'bahan_baku',
            'jumlah' => 117000,
            'keterangan' => 'TUMBLER',
            'user_id' => $this->user->id,
        ]);

        Pengeluaran::create([
            'kode_pengeluaran' => 'PGL-20250828-0002',
            'tanggal' => '2025-08-28',
            'tipe_alokasi' => 'bisnis',
            'kategori' => 'packing',
            'jumlah' => 20000,
            'keterangan' => 'KARDUS',
            'user_id' => $this->user->id,
        ]);

        Pengeluaran::create([
            'kode_pengeluaran' => 'PGL-20250828-0003',
            'tanggal' => '2025-08-28',
            'tipe_alokasi' => 'kasbon',
            'kategori' => 'kasbon_karyawan',
            'karyawan_nama' => 'Om Jaka',
            'status_kasbon' => 'belum_lunas',
            'jumlah' => 50000,
            'keterangan' => 'Kasbon harian',
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('laporan.keuangan', [
            'tab' => 'keuangan',
            'bulan' => 8,
            'tahun' => 2025,
        ]));

        $response->assertOk();
        $response->assertSee('PENGELUARAN');
        $response->assertSee('OPERASIONAL');
        $response->assertSee('MODAL');
        $response->assertSee('PENERIMAAN DEBIT');
        $response->assertSee('SALDO TOTAL/HARI');
        $response->assertSee('TANGGAL');
        $response->assertSee('28/08/2025');
        $response->assertSee('TUMBLER');
        $response->assertSee('KARDUS');
        $response->assertSee('OM JAKA [ KASBON ]');

        $bukuKas = $response->viewData('buku_kas');
        $this->assertEquals(70000.0, $bukuKas['total_operasional']);
        $this->assertEquals(117000.0, $bukuKas['total_modal']);
        $this->assertEquals(2000000.0, $bukuKas['total_penerimaan']);
        $this->assertEquals(187000.0, $bukuKas['total_belanja']);
        $this->assertEquals(1813000.0, $bukuKas['saldo_akhir']);
        $this->assertEquals(4, $bukuKas['rows'][0]['date_rowspan']);
        $this->assertEquals('kas_masuk', $bukuKas['rows'][0]['type']);
    }

    public function test_laporan_keuangan_can_switch_to_rekap_bulanan_and_filter_search(): void
    {
        KasMasuk::create([
            'kode_transaksi' => 'KM-20250901-0001',
            'tanggal' => '2025-09-01',
            'tipe' => 'modal_pemilik',
            'sumber' => 'Debit / Transfer',
            'jumlah' => 2000000,
            'keterangan' => 'SALDO SEPTEMBER',
            'user_id' => $this->user->id,
        ]);

        Pengeluaran::create([
            'kode_pengeluaran' => 'PGL-20250901-0001',
            'tanggal' => '2025-09-01',
            'tipe_alokasi' => 'bisnis',
            'kategori' => 'bahan_baku',
            'jumlah' => 203300,
            'keterangan' => 'FRAME MIKA GANCI',
            'user_id' => $this->user->id,
        ]);

        $rekapResponse = $this->actingAs($this->user)->get(route('laporan.keuangan', [
            'tab' => 'keuangan',
            'view' => 'rekap',
            'bulan' => 9,
            'tahun' => 2025,
        ]));

        $rekapResponse->assertOk();
        $rekapResponse->assertSee('Rekap Arus Keuangan Bulanan');
        $rekapResponse->assertSee('September');

        $searchResponse = $this->actingAs($this->user)->get(route('laporan.keuangan', [
            'tab' => 'keuangan',
            'bulan' => 9,
            'tahun' => 2025,
            'search' => 'MIKA',
        ]));

        $searchResponse->assertOk();
        $searchResponse->assertSee('FRAME MIKA GANCI');
        $searchResponse->assertDontSee('SALDO SEPTEMBER');
    }

    public function test_laporan_keuangan_exports_excel_klien_and_pdf_successfully(): void
    {
        KasMasuk::create([
            'kode_transaksi' => 'KM-20250828-0001',
            'tanggal' => '2025-08-28',
            'tipe' => 'modal_pemilik',
            'sumber' => 'Debit / Transfer',
            'jumlah' => 2000000,
            'keterangan' => 'SALDO',
            'user_id' => $this->user->id,
        ]);

        Pengeluaran::create([
            'kode_pengeluaran' => 'PGL-20250828-0001',
            'tanggal' => '2025-08-28',
            'tipe_alokasi' => 'bisnis',
            'kategori' => 'bahan_baku',
            'jumlah' => 117000,
            'keterangan' => 'TUMBLER',
            'user_id' => $this->user->id,
        ]);

        $excelResponse = $this->actingAs($this->user)->get(route('laporan.keuangan.export-excel-klien', [
            'bulan' => 8,
            'tahun' => 2025,
        ]));
        $excelResponse->assertOk();

        $excelDefaultBukuKas = $this->actingAs($this->user)->get(route('laporan.keuangan.export-excel', [
            'tab' => 'keuangan',
            'view' => 'buku-kas',
            'bulan' => 8,
            'tahun' => 2025,
        ]));
        $excelDefaultBukuKas->assertOk();

        $pdfResponse = $this->actingAs($this->user)->get(route('laporan.keuangan.export-pdf', [
            'tab' => 'keuangan',
            'view' => 'buku-kas',
            'bulan' => 8,
            'tahun' => 2025,
        ]));
        $pdfResponse->assertOk();
    }
}
