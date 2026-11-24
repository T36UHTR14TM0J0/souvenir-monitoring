<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Pengeluaran;
use App\Models\Produk;
use App\Models\Satuan;
use App\Models\Transaksi;
use App\Models\TransaksiDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DashboardFiltersComprehensiveTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'dashboard-view']);

        $this->user = User::factory()->create(['is_active' => true]);
        $this->user->givePermissionTo(['dashboard-view']);
    }

    public function test_dashboard_loads_with_default_current_calendar_month(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('bulanIni', (int) now()->month);
        $response->assertViewHas('tahunIni', (int) now()->year);
        $response->assertViewHas('activeTab', 'pane-forecast');
        $response->assertViewHas('forecastHorizon', 3);
        $response->assertSee('Filter Periode:');
    }

    public function test_main_filter_can_filter_specific_month_and_year(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard', [
            'bulan' => 10,
            'tahun' => 2026,
        ]));

        $response->assertOk();
        $response->assertViewHas('bulanIni', 10);
        $response->assertViewHas('tahunIni', 2026);
        $response->assertViewHas('namaBulanIni', 'Oktober 2026');
        $response->assertSee('value="10" selected', false);
        $response->assertSee('value="2026" selected', false);
    }

    public function test_forecast_filter_supports_date_range_and_custom_horizon(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard', [
            'tab' => 'pane-forecast',
            'dari_bulan' => '2025-01',
            'sampai_bulan' => '2026-10',
            'horizon' => 6,
        ]));

        $response->assertOk();
        $response->assertViewHas('activeTab', 'pane-forecast');
        $response->assertViewHas('forecastHorizon', 6);
        $response->assertViewHas('sampaiBulan', 10);
        $response->assertViewHas('sampaiTahun', 2026);
        $response->assertViewHas('dariBulan', 1);
        $response->assertViewHas('dariTahun', 2025);
        $response->assertViewHas('dariMonthValue', '2025-01');
        $response->assertViewHas('sampaiMonthValue', '2026-10');
        $response->assertSee('Januari 2025');
        $response->assertSee('Oktober 2026');
    }

    public function test_tab_navigation_parameters_work_for_all_valid_tabs(): void
    {
        $tabs = ['pane-forecast', 'pane-marketplace', 'pane-operasional', 'pane-peramalan-stok', 'pane-aktivitas'];

        foreach ($tabs as $tab) {
            $response = $this->actingAs($this->user)->get(route('dashboard', ['tab' => $tab]));
            $response->assertOk();
            $response->assertViewHas('activeTab', $tab);
        }
    }

    public function test_invalid_filter_inputs_fallback_gracefully(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard', [
            'bulan' => 999,
            'tahun' => -50,
            'horizon' => 99,
            'tab' => 'non_existent_tab',
        ]));

        $response->assertOk();
        $response->assertViewHas('bulanIni', (int) now()->month);
        $response->assertViewHas('tahunIni', (int) now()->year);
        $response->assertViewHas('forecastHorizon', 6); // capped at max 6
        $response->assertViewHas('activeTab', 'pane-forecast'); // fallback to default
    }

    public function test_when_dari_is_after_sampai_it_falls_back_gracefully(): void
    {
        // dari_bulan 2026-12 is AFTER sampai_bulan 2026-01
        $response = $this->actingAs($this->user)->get(route('dashboard', [
            'tab' => 'pane-forecast',
            'dari_bulan' => '2026-12',
            'sampai_bulan' => '2026-01',
        ]));

        $response->assertOk();
        $response->assertViewHas('sampaiBulan', 1);
        $response->assertViewHas('sampaiTahun', 2026);
        // Should fallback to 11 months before anchor
        $response->assertViewHas('dariBulan', 2);
        $response->assertViewHas('dariTahun', 2025);
    }

    public function test_dashboard_data_strictly_matches_filtered_period_for_all_tabs(): void
    {
        $kategori = Kategori::factory()->create();
        $satuan = Satuan::create(['nama_satuan' => 'Pcs', 'singkatan' => 'pcs']);
        $produk = Produk::factory()->create([
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'nama_produk' => 'Mug Keramik Custom Test',
            'stok' => 50,
        ]);

        // Transaction in October 2026
        $trxOct = Transaksi::create([
            'kode_transaksi' => 'TRX-202610-0001',
            'tanggal' => '2026-10-15',
            'channel' => 'shopee',
            'grand_total' => 150000,
            'biaya_admin_marketplace' => 10000,
            'penghasilan_bersih' => 140000,
            'status_pesanan' => 'selesai',
            'user_id' => $this->user->id,
        ]);
        TransaksiDetail::create([
            'transaksi_id' => $trxOct->id,
            'produk_id' => $produk->id,
            'nama_produk' => $produk->nama_produk,
            'qty' => 5,
            'harga_satuan' => 30000,
            'subtotal' => 150000,
        ]);

        // Transaction in May 2025
        $trxMay = Transaksi::create([
            'kode_transaksi' => 'TRX-202505-0001',
            'tanggal' => '2025-05-10',
            'channel' => 'lazada',
            'grand_total' => 300000,
            'biaya_admin_marketplace' => 20000,
            'penghasilan_bersih' => 280000,
            'status_pesanan' => 'selesai',
            'user_id' => $this->user->id,
        ]);

        // Pengeluaran in October 2026
        Pengeluaran::create([
            'kode_pengeluaran' => 'EXP-202610-0001',
            'tanggal' => '2026-10-12',
            'kategori' => 'bahan_baku',
            'tipe_alokasi' => 'bisnis',
            'jumlah' => 75000,
            'keterangan' => 'Belanja Tanah Liat Oct 2026',
            'user_id' => $this->user->id,
        ]);

        // Pengeluaran in May 2025
        Pengeluaran::create([
            'kode_pengeluaran' => 'EXP-202505-0001',
            'tanggal' => '2025-05-12',
            'kategori' => 'bahan_baku',
            'tipe_alokasi' => 'bisnis',
            'jumlah' => 120000,
            'keterangan' => 'Belanja Cat May 2025',
            'user_id' => $this->user->id,
        ]);

        // Query filtered to October 2026
        $response = $this->actingAs($this->user)->get(route('dashboard', [
            'bulan' => 10,
            'tahun' => 2026,
            'tab' => 'pane-aktivitas',
        ]));

        $response->assertOk();
        $response->assertSee('TRX-202610-0001');
        $response->assertDontSee('TRX-202505-0001');
        $response->assertSee('Belanja Tanah Liat Oct 2026');
        $response->assertDontSee('Belanja Cat May 2025');

        // Check channelStats for October 2026
        $channelStats = $response->viewData('channelStats');
        $this->assertEquals(150000, $channelStats['shopee']['omzet']);
        $this->assertEquals(0, $channelStats['lazada']['omzet']);

        // Check Top Produk in October 2026
        $topProduk = $response->viewData('topProduk');
        $this->assertTrue($topProduk->contains('nama_produk', 'Mug Keramik Custom Test'));
    }
}
