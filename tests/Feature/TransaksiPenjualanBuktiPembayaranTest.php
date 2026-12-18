<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Satuan;
use App\Models\Transaksi;
use App\Models\User;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SatuanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransaksiPenjualanBuktiPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Produk $produk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            KategoriSeeder::class,
            SatuanSeeder::class,
        ]);

        $this->admin = User::where('email', 'admin@gmail.com')->firstOrFail();

        $kategori = Kategori::first() ?? Kategori::create(['nama_kategori' => 'Souvenir Test']);
        $satuan = Satuan::first() ?? Satuan::create([
            'nama_satuan' => 'Pcs Test',
            'singkatan' => 'pcst',
        ]);

        $this->produk = Produk::create([
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'jenis' => 'souvenir_jadi',
            'kode_produk' => 'SVR-TEST-001',
            'nama_produk' => 'Gantungan Kunci Test',
            'harga_beli' => 5000,
            'harga_jual' => 15000,
            'stok' => 50,
            'stok_minimal' => 5,
        ]);
    }

    public function test_create_page_renders_marketplace_payment_proof_fields(): void
    {
        $response = $this->actingAs($this->admin)->get(route('transaksi-penjualan.create'));

        $response->assertStatus(200);
        $response->assertSee('enctype="multipart/form-data"', false);
        $response->assertSee('id="bukti_transaksi"', false);
        $response->assertSee('<span>Simpan</span>', false);
        $response->assertSee('Bukti Pembayaran Shopee', false);
        $response->assertSee('Bukti Pembayaran Lazada', false);
        $response->assertSee('Bukti Pembayaran TikTok Shop', false);
    }

    public function test_store_saves_payment_proof_in_marketplace_specific_directory(): void
    {
        Storage::fake('public');

        foreach (['shopee', 'lazada', 'tiktok'] as $index => $channel) {
            $file = UploadedFile::fake()->image("bukti-{$channel}.jpg");

            $response = $this->actingAs($this->admin)->post(route('transaksi-penjualan.store'), [
                'channel' => $channel,
                'no_pesanan_marketplace' => strtoupper($channel).'-100'.$index,
                'tanggal' => now()->toDateString(),
                'nama_pelanggan' => 'Pembeli '.ucfirst($channel),
                'biaya_admin_marketplace' => 2000,
                'status_pesanan' => 'selesai',
                'bukti_transaksi' => $file,
                'items' => [
                    [
                        'produk_id' => $this->produk->id,
                        'qty' => 2,
                        'harga_satuan' => 15000,
                    ],
                ],
            ]);

            $transaksi = Transaksi::where('channel', $channel)->latest('id')->first();
            $this->assertNotNull($transaksi);
            $response->assertRedirect(route('transaksi-penjualan.show', $transaksi));

            $this->assertNotNull($transaksi->bukti_transaksi);
            $this->assertStringStartsWith("bukti-transaksi/penjualan/{$channel}/", $transaksi->bukti_transaksi);
            Storage::disk('public')->assertExists($transaksi->bukti_transaksi);
        }
    }

    public function test_store_accepts_pdf_payment_proof_and_show_displays_marketplace_label(): void
    {
        Storage::fake('public');

        $pdf = UploadedFile::fake()->create('settlement-lazada.pdf', 250, 'application/pdf');

        $response = $this->actingAs($this->admin)->post(route('transaksi-penjualan.store'), [
            'channel' => 'lazada',
            'no_pesanan_marketplace' => 'LZD-PDF-001',
            'tanggal' => now()->toDateString(),
            'status_pesanan' => 'selesai',
            'bukti_transaksi' => $pdf,
            'items' => [
                [
                    'produk_id' => $this->produk->id,
                    'qty' => 1,
                    'harga_satuan' => 15000,
                ],
            ],
        ]);

        $transaksi = Transaksi::where('no_pesanan_marketplace', 'LZD-PDF-001')->firstOrFail();
        $response->assertRedirect(route('transaksi-penjualan.show', $transaksi));

        $this->assertTrue($transaksi->is_pdf_bukti);
        Storage::disk('public')->assertExists($transaksi->bukti_transaksi);

        $showResponse = $this->actingAs($this->admin)->get(route('transaksi-penjualan.show', $transaksi));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Bukti Pembayaran Lazada', false);
        $showResponse->assertSee('Buka PDF', false);
    }

    public function test_store_requires_payment_proof(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('transaksi-penjualan.create'))
            ->post(route('transaksi-penjualan.store'), [
                'channel' => 'tiktok',
                'no_pesanan_marketplace' => 'TTK-NOPROOF-001',
                'tanggal' => now()->toDateString(),
                'status_pesanan' => 'selesai',
                'items' => [
                    [
                        'produk_id' => $this->produk->id,
                        'qty' => 1,
                        'harga_satuan' => 15000,
                    ],
                ],
            ]);

        $response->assertRedirect(route('transaksi-penjualan.create'));
        $response->assertSessionHasErrors('bukti_transaksi');
        $this->assertDatabaseMissing('transaksis', [
            'no_pesanan_marketplace' => 'TTK-NOPROOF-001',
        ]);
    }

    public function test_store_rejects_invalid_payment_proof_file_type(): void
    {
        Storage::fake('public');

        $invalidFile = UploadedFile::fake()->create('script.txt', 10, 'text/plain');

        $response = $this->actingAs($this->admin)
            ->from(route('transaksi-penjualan.create'))
            ->post(route('transaksi-penjualan.store'), [
                'channel' => 'shopee',
                'tanggal' => now()->toDateString(),
                'status_pesanan' => 'selesai',
                'bukti_transaksi' => $invalidFile,
                'items' => [
                    [
                        'produk_id' => $this->produk->id,
                        'qty' => 1,
                        'harga_satuan' => 15000,
                    ],
                ],
            ]);

        $response->assertRedirect(route('transaksi-penjualan.create'));
        $response->assertSessionHasErrors('bukti_transaksi');
    }
}
