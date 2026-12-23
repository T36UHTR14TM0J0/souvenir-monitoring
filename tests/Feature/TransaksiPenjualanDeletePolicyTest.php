<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class TransaksiPenjualanDeletePolicyTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'penjualan-list']);
        Permission::firstOrCreate(['name' => 'penjualan-delete']);

        $this->user = User::factory()->create(['is_active' => true]);
        $this->user->givePermissionTo(['penjualan-list', 'penjualan-delete']);
    }

    public function test_siap_packing_order_from_past_date_can_be_deleted(): void
    {
        $trx = Transaksi::create([
            'channel' => 'shopee',
            'kode_transaksi' => 'TRX-20250801-0001',
            'no_pesanan_marketplace' => '250801TEST1',
            'tanggal' => '2025-08-01',
            'nama_pelanggan' => 'Budi',
            'total_harga' => 100000,
            'total_diskon' => 0,
            'grand_total' => 100000,
            'biaya_admin_marketplace' => 5000,
            'penghasilan_bersih' => 95000,
            'status_pesanan' => 'siap_packing',
            'metode_bayar' => 'Saldo Penjual Shopee',
            'user_id' => $this->user->id,
        ]);

        $indexResponse = $this->actingAs($this->user)->get(route('transaksi-penjualan.index', [
            'bulan' => 8,
            'tahun' => 2025,
        ]));
        $indexResponse->assertOk();
        $indexResponse->assertSee('btn-delete-trx');

        $deleteResponse = $this->actingAs($this->user)->delete(route('transaksi-penjualan.destroy', $trx));
        $deleteResponse->assertRedirect(route('transaksi-penjualan.index'));
        $this->assertDatabaseMissing('transaksis', ['id' => $trx->id]);
    }

    public function test_dikirim_order_cannot_be_deleted_and_hides_delete_button(): void
    {
        $trx = Transaksi::create([
            'channel' => 'shopee',
            'kode_transaksi' => 'TRX-20250801-0002',
            'no_pesanan_marketplace' => '250801TEST2',
            'tanggal' => '2025-08-01',
            'nama_pelanggan' => 'Ani',
            'total_harga' => 100000,
            'total_diskon' => 0,
            'grand_total' => 100000,
            'biaya_admin_marketplace' => 5000,
            'penghasilan_bersih' => 95000,
            'status_pesanan' => 'dikirim',
            'metode_bayar' => 'Saldo Penjual Shopee',
            'user_id' => $this->user->id,
        ]);

        $indexResponse = $this->actingAs($this->user)->get(route('transaksi-penjualan.index', [
            'bulan' => 8,
            'tahun' => 2025,
        ]));
        $indexResponse->assertOk();
        $indexResponse->assertDontSee('title="Hapus Pesanan"', false);

        $deleteResponse = $this->actingAs($this->user)->delete(route('transaksi-penjualan.destroy', $trx));
        $deleteResponse->assertSessionHas('error');
        $this->assertDatabaseHas('transaksis', ['id' => $trx->id]);
    }
}
