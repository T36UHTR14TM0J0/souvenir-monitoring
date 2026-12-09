<?php

namespace App\Http\Controllers;

use App\Models\KasMasuk;
use App\Models\Kategori;
use App\Models\Pengeluaran;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\TransaksiDetail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $periode = (string) $request->get('periode', 'bulan');
        $forecastHorizon = max(1, min(6, (int) $request->get('horizon', 3)));
        $activeTab = (string) $request->get('tab', 'pane-forecast');
        $validTabs = ['pane-forecast', 'pane-marketplace', 'pane-operasional', 'pane-peramalan-stok', 'pane-aktivitas'];
        if (! in_array($activeTab, $validTabs, true)) {
            $activeTab = 'pane-forecast';
        }

        // Tentukan periode anchor (sampai bulan & tahun) dan rentang historis (dari bulan & tahun)
        // Mendukung input format datepicker (YYYY-MM) maupun input terpisah (bulan & tahun)
        $rawSampai = (string) $request->get('sampai_bulan', '');
        $rawDari = (string) $request->get('dari_bulan', '');

        $hasExplicitAnchor = $request->filled('sampai_bulan')
            || $request->filled('sampai_tahun')
            || $request->filled('tahun')
            || $request->filled('bulan');

        if ($request->filled('sampai_bulan') && str_contains($rawSampai, '-')) {
            $parts = explode('-', $rawSampai);
            $reqTahun = (int) ($parts[0] ?? now()->year);
            $reqBulan = (int) ($parts[1] ?? now()->month);
        } else {
            $reqTahun = $request->filled('sampai_tahun')
                ? (int) $request->get('sampai_tahun')
                : ($request->filled('tahun') ? (int) $request->get('tahun') : (int) now()->year);
            $reqBulan = $request->filled('sampai_bulan')
                ? (int) $request->get('sampai_bulan')
                : ($request->filled('bulan') ? (int) $request->get('bulan') : (int) now()->month);
        }

        if ($reqTahun <= 0) {
            $reqTahun = (int) now()->year;
        }
        if ($reqBulan < 1 || $reqBulan > 12) {
            $reqBulan = (int) now()->month;
        }
        $anchorDate = Carbon::createFromDate($reqTahun, $reqBulan, 1);

        // Jika tidak ada filter eksplisit dan bulan kalender saat ini kosong,
        // arahkan ke bulan transaksi terakhir agar dashboard & forecasting langsung tampil
        if (! $hasExplicitAnchor) {
            $hasCurrentMonthData = Transaksi::whereMonth('tanggal', $anchorDate->month)
                ->whereYear('tanggal', $anchorDate->year)
                ->exists();
            if (! $hasCurrentMonthData) {
                $latestTanggal = Transaksi::max('tanggal');
                if ($latestTanggal) {
                    $anchorDate = Carbon::parse($latestTanggal)->startOfMonth();
                }
            }
        }

        $bulanIni = (int) $anchorDate->month;
        $tahunIni = (int) $anchorDate->year;
        $namaBulanIni = $anchorDate->translatedFormat('F Y');

        $sampaiBulan = $bulanIni;
        $sampaiTahun = $tahunIni;

        $defaultDariDate = $anchorDate->copy()->subMonths(11);
        if (! $request->filled('dari_bulan') && ! $request->filled('dari_tahun')) {
            $earliestTanggal = Transaksi::min('tanggal');
            if ($earliestTanggal) {
                $earliestMonth = Carbon::parse($earliestTanggal)->startOfMonth();
                if ($earliestMonth->greaterThan($defaultDariDate) && $earliestMonth->lessThanOrEqualTo($anchorDate)) {
                    $defaultDariDate = $earliestMonth;
                }
            }
        }

        if ($request->filled('dari_bulan') && str_contains($rawDari, '-')) {
            $dParts = explode('-', $rawDari);
            $dariTahun = (int) ($dParts[0] ?? $defaultDariDate->year);
            $dariBulan = (int) ($dParts[1] ?? $defaultDariDate->month);
        } else {
            $dariTahun = $request->filled('dari_tahun') ? (int) $request->get('dari_tahun') : (int) $defaultDariDate->year;
            $dariBulan = $request->filled('dari_bulan') ? (int) $request->get('dari_bulan') : (int) $defaultDariDate->month;
        }

        if ($dariTahun <= 0) {
            $dariTahun = (int) $defaultDariDate->year;
        }
        if ($dariBulan < 1 || $dariBulan > 12) {
            $dariBulan = (int) $defaultDariDate->month;
        }

        $dariDate = Carbon::createFromDate($dariTahun, $dariBulan, 1);
        if ($dariDate->greaterThan($anchorDate)) {
            $dariDate = $anchorDate->copy()->subMonths(11);
            $dariBulan = (int) $dariDate->month;
            $dariTahun = (int) $dariDate->year;
        }

        $dariMonthValue = sprintf('%04d-%02d', $dariTahun, $dariBulan);
        $sampaiMonthValue = sprintf('%04d-%02d', $sampaiTahun, $sampaiBulan);

        // ============================================
        // 1. KPI PERIODE BULAN AKTIF (MENCAKUP SEMUA MODUL)
        // ============================================
        $validPenjualanQuery = Transaksi::whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->whereNotIn('status_pesanan', ['batal', 'retur']);

        $totalPenjualan = (float) (clone $validPenjualanQuery)->sum('grand_total');
        $totalBiayaAdmin = (float) (clone $validPenjualanQuery)->sum('biaya_admin_marketplace');
        $totalBersih = (float) (clone $validPenjualanQuery)->sum('penghasilan_bersih');
        $jumlahTransaksi = (int) (clone $validPenjualanQuery)->count();
        $jumlahBatalRetur = (int) Transaksi::whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->whereIn('status_pesanan', ['batal', 'retur'])
            ->count();

        $pendapatanEfektif = $totalBersih > 0 ? $totalBersih : max(0, $totalPenjualan - $totalBiayaAdmin);

        // Modal Belanja Bahan Baku (dari Pengeluaran Modal Bahan)
        $totalPembelian = (float) Pengeluaran::modalBahan()
            ->whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->sum('jumlah');
        $totalOngkirPembelian = 0;
        $jumlahPembelian = (int) Pengeluaran::modalBahan()
            ->whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->count();

        // Kas Masuk (Pendapatan Lain & Modal Pemilik)
        $totalPendapatanLain = (float) KasMasuk::whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->where('tipe', 'pendapatan_lain')
            ->sum('jumlah');

        $totalModalDisetor = (float) KasMasuk::whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->where('tipe', 'modal_pemilik')
            ->sum('jumlah');

        $totalKasMasukBulanIni = (float) KasMasuk::whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->sum('jumlah');

        $totalPemasukanBulanIni = $pendapatanEfektif + $totalKasMasukBulanIni;

        $totalKasKeluarBulanIni = (float) Pengeluaran::whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->sum('jumlah');

        $sisaKasBulanIni = $totalPemasukanBulanIni - $totalKasKeluarBulanIni;

        // Pengeluaran dipisahkan sesuai akuntansi: Bisnis (Operasional & Ads), Pribadi (Prive), Kasbon Tim
        $pengeluaranBisnisQuery = Pengeluaran::whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->where(function ($q) {
                $q->where('tipe_alokasi', 'bisnis')->orWhereNull('tipe_alokasi');
            });

        $totalPengeluaran = (float) (clone $pengeluaranBisnisQuery)->sum('jumlah');
        $totalBiayaIklan = (float) (clone $pengeluaranBisnisQuery)->where('kategori', 'iklan')->sum('jumlah');

        $totalPriveBulanIni = (float) Pengeluaran::whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->where('tipe_alokasi', 'pribadi')
            ->sum('jumlah');

        $totalKasbonBulanIni = (float) Pengeluaran::whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->where('tipe_alokasi', 'kasbon')
            ->sum('jumlah');

        $totalKasbonAktif = (float) Pengeluaran::where('tipe_alokasi', 'kasbon')
            ->where('status_kasbon', 'belum_lunas')
            ->sum('jumlah');

        // Laba Kotor & Laba Bersih Bisnis
        $totalPengeluaranOperasional = (float) (clone $pengeluaranBisnisQuery)
            ->whereNotIn('kategori', ['bahan_baku', 'perlengkapan', 'jasa_produksi'])
            ->sum('jumlah');

        $labaKotor = ($pendapatanEfektif + $totalPendapatanLain) - $totalPembelian;
        $labaBersih = $labaKotor - $totalPengeluaranOperasional;
        $marginBersih = $totalPenjualan > 0 ? round(($labaBersih / $totalPenjualan) * 100, 1) : 0.0;

        // Performa 3 Channel Marketplace Bulan Ini
        $channelStats = [];
        foreach (['shopee' => 'Shopee', 'tiktok' => 'TikTok Shop', 'lazada' => 'Lazada'] as $chKey => $chLabel) {
            $chQuery = (clone $validPenjualanQuery)->where('channel', $chKey);
            $chOmzet = (float) (clone $chQuery)->sum('grand_total');
            $chAdmin = (float) (clone $chQuery)->sum('biaya_admin_marketplace');
            $chBersihRaw = (float) (clone $chQuery)->sum('penghasilan_bersih');
            $chBersih = $chBersihRaw > 0 ? $chBersihRaw : max(0, $chOmzet - $chAdmin);
            $chCount = (int) (clone $chQuery)->count();

            $channelStats[$chKey] = [
                'channel_key' => $chKey,
                'label' => $chLabel,
                'omzet' => $chOmzet,
                'biaya_admin' => $chAdmin,
                'bersih' => $chBersih,
                'transaksi' => $chCount,
                'share' => $totalPenjualan > 0 ? round(($chOmzet / $totalPenjualan) * 100, 1) : 0.0,
            ];
        }

        $omzetShopee = $channelStats['shopee']['omzet'];
        $omzetLazada = $channelStats['lazada']['omzet'];
        $omzetTiktok = $channelStats['tiktok']['omzet'];

        // Pipeline Status Pesanan Marketplace (Bulan Ini)
        $statusPipeline = [
            'perlu_diproses' => (int) Transaksi::whereMonth('tanggal', $bulanIni)->whereYear('tanggal', $tahunIni)->where('status_pesanan', 'perlu_diproses')->count(),
            'siap_packing' => (int) Transaksi::whereMonth('tanggal', $bulanIni)->whereYear('tanggal', $tahunIni)->where('status_pesanan', 'siap_packing')->count(),
            'dikirim' => (int) Transaksi::whereMonth('tanggal', $bulanIni)->whereYear('tanggal', $tahunIni)->where('status_pesanan', 'dikirim')->count(),
            'selesai' => (int) Transaksi::whereMonth('tanggal', $bulanIni)->whereYear('tanggal', $tahunIni)->where('status_pesanan', 'selesai')->count(),
            'batal_retur' => $jumlahBatalRetur,
        ];

        // ============================================
        // 2. KPI HARI INI & PERBANDINGAN BULAN LALU (MoM)
        // ============================================
        $penjualanHariIni = (float) Transaksi::whereDate('tanggal', today())
            ->whereNotIn('status_pesanan', ['batal', 'retur'])
            ->sum('grand_total');
        $transaksiHariIni = (int) Transaksi::whereDate('tanggal', today())
            ->whereNotIn('status_pesanan', ['batal', 'retur'])
            ->count();
        $pembelianHariIni = (float) Pengeluaran::modalBahan()->whereDate('tanggal', today())->sum('jumlah');
        $pengeluaranHariIni = (float) Pengeluaran::operasionalMurni()->whereDate('tanggal', today())->sum('jumlah');

        $bulanLalu = $anchorDate->copy()->subMonth();
        $validBulanLaluQuery = Transaksi::whereMonth('tanggal', $bulanLalu->month)
            ->whereYear('tanggal', $bulanLalu->year)
            ->whereNotIn('status_pesanan', ['batal', 'retur']);

        $penjualanBulanLalu = (float) (clone $validBulanLaluQuery)->sum('grand_total');
        $biayaAdminBulanLalu = (float) (clone $validBulanLaluQuery)->sum('biaya_admin_marketplace');
        $bersihBulanLaluRaw = (float) (clone $validBulanLaluQuery)->sum('penghasilan_bersih');
        $bersihBulanLalu = $bersihBulanLaluRaw > 0 ? $bersihBulanLaluRaw : max(0, $penjualanBulanLalu - $biayaAdminBulanLalu);

        $pendapatanLainBulanLalu = (float) KasMasuk::whereMonth('tanggal', $bulanLalu->month)
            ->whereYear('tanggal', $bulanLalu->year)
            ->where('tipe', 'pendapatan_lain')
            ->sum('jumlah');

        $pembelianBulanLalu = (float) Pengeluaran::modalBahan()
            ->whereMonth('tanggal', $bulanLalu->month)
            ->whereYear('tanggal', $bulanLalu->year)
            ->sum('jumlah');

        $pengeluaranBulanLalu = (float) Pengeluaran::operasionalMurni()
            ->whereMonth('tanggal', $bulanLalu->month)
            ->whereYear('tanggal', $bulanLalu->year)
            ->sum('jumlah');

        $labaBulanLalu = ($bersihBulanLalu + $pendapatanLainBulanLalu) - $pembelianBulanLalu - $pengeluaranBulanLalu;
        $transaksiBulanLalu = (int) (clone $validBulanLaluQuery)->count();

        $persenPenjualan = $penjualanBulanLalu > 0
            ? (($totalPenjualan - $penjualanBulanLalu) / $penjualanBulanLalu) * 100
            : 0.0;

        $persenLaba = $labaBulanLalu != 0
            ? (($labaBersih - $labaBulanLalu) / abs($labaBulanLalu)) * 100
            : 0.0;

        $persenTransaksi = $transaksiBulanLalu > 0
            ? (($jumlahTransaksi - $transaksiBulanLalu) / $transaksiBulanLalu) * 100
            : 0.0;

        // ============================================
        // 3. DATA HISTORIS & ENGINE FORECASTING
        // ============================================
        $cursor = $dariDate->copy()->startOfMonth();
        $endCursor = $anchorDate->copy()->startOfMonth();
        $historyDates = [];
        while ($cursor->lessThanOrEqualTo($endCursor)) {
            $historyDates[] = $cursor->copy();
            $cursor->addMonth();
            if (count($historyDates) > 60) {
                break;
            }
        }
        if (count($historyDates) < 2) {
            $historyDates = [$anchorDate->copy()->subMonth(), $anchorDate->copy()];
        }

        $monthlyHistory = [];
        $labels = [];
        $dataPenjualan = [];
        $dataPenghasilanBersih = [];
        $dataPembelian = [];
        $dataPengeluaran = [];
        $dataLabaBersih = [];
        $dataShopee = [];
        $dataTiktok = [];
        $dataLazada = [];

        foreach ($historyDates as $mDate) {
            $m = (int) $mDate->month;
            $y = (int) $mDate->year;
            $lbl = $mDate->translatedFormat('M Y');

            $qTrx = Transaksi::whereMonth('tanggal', $m)
                ->whereYear('tanggal', $y)
                ->whereNotIn('status_pesanan', ['batal', 'retur']);

            $omzetM = (float) (clone $qTrx)->sum('grand_total');
            $adminM = (float) (clone $qTrx)->sum('biaya_admin_marketplace');
            $bersihRawM = (float) (clone $qTrx)->sum('penghasilan_bersih');
            $bersihM = $bersihRawM > 0 ? $bersihRawM : max(0, $omzetM - $adminM);

            $pendLainM = (float) KasMasuk::whereMonth('tanggal', $m)
                ->whereYear('tanggal', $y)
                ->where('tipe', 'pendapatan_lain')
                ->sum('jumlah');

            $pembelianM = (float) Pengeluaran::modalBahan()
                ->whereMonth('tanggal', $m)
                ->whereYear('tanggal', $y)
                ->sum('jumlah');

            $pengeluaranM = (float) Pengeluaran::operasionalMurni()
                ->whereMonth('tanggal', $m)
                ->whereYear('tanggal', $y)
                ->sum('jumlah');

            $labaM = ($bersihM + $pendLainM) - $pembelianM - $pengeluaranM;

            $shopeeM = (float) (clone $qTrx)->where('channel', 'shopee')->sum('grand_total');
            $tiktokM = (float) (clone $qTrx)->where('channel', 'tiktok')->sum('grand_total');
            $lazadaM = (float) (clone $qTrx)->where('channel', 'lazada')->sum('grand_total');

            $labels[] = $lbl;
            $dataPenjualan[] = $omzetM;
            $dataPenghasilanBersih[] = $bersihM;
            $dataPembelian[] = $pembelianM;
            $dataPengeluaran[] = $pengeluaranM;
            $dataLabaBersih[] = $labaM;
            $dataShopee[] = $shopeeM;
            $dataTiktok[] = $tiktokM;
            $dataLazada[] = $lazadaM;

            $monthlyHistory[] = [
                'label' => $lbl,
                'omzet' => $omzetM,
                'bersih' => $bersihM,
                'pembelian' => $pembelianM,
                'pengeluaran' => $pengeluaranM,
                'laba' => $labaM,
            ];
        }

        // ============================================
        // 4. ENGINE FORECASTING (HOLT'S DOUBLE EXPONENTIAL SMOOTHING + LINEAR TREND)
        // ============================================
        $forecastLabels = [];
        for ($h = 1; $h <= $forecastHorizon; $h++) {
            $fDate = $anchorDate->copy()->addMonths($h);
            $forecastLabels[] = $fDate->translatedFormat('M Y');
        }

        $fcPenjualan = $this->runHoltForecast($dataPenjualan, $forecastHorizon, 0.45, 0.25);
        $fcBersih = $this->runHoltForecast($dataPenghasilanBersih, $forecastHorizon, 0.45, 0.25);
        $fcPembelian = $this->runHoltForecast($dataPembelian, $forecastHorizon, 0.40, 0.20);
        $fcPengeluaran = $this->runHoltForecast($dataPengeluaran, $forecastHorizon, 0.40, 0.20);

        // Hitung prediksi Laba Bersih secara konsisten dari komponen prediksi
        $fcLabaValues = [];
        for ($h = 0; $h < $forecastHorizon; $h++) {
            $fcLabaValues[] = round(($fcBersih['predictions'][$h] ?? 0) - ($fcPembelian['predictions'][$h] ?? 0) - ($fcPengeluaran['predictions'][$h] ?? 0));
        }

        // Forecasting per Channel Marketplace (Bulan Depan)
        $fcShopee = $this->runHoltForecast($dataShopee, $forecastHorizon, 0.45, 0.25);
        $fcTiktok = $this->runHoltForecast($dataTiktok, $forecastHorizon, 0.45, 0.25);
        $fcLazada = $this->runHoltForecast($dataLazada, $forecastHorizon, 0.45, 0.25);

        $channelStats['shopee']['forecast_next'] = $fcShopee['predictions'][0] ?? 0;
        $channelStats['tiktok']['forecast_next'] = $fcTiktok['predictions'][0] ?? 0;
        $channelStats['lazada']['forecast_next'] = $fcLazada['predictions'][0] ?? 0;

        // Gabungkan label & dataset untuk Chart Utama (Historis + Forecasting menyambung di titik terakhir)
        $combinedChartLabels = array_merge($labels, $forecastLabels);
        $histCount = count($labels);
        $nullPaddingHist = array_fill(0, max(0, $histCount - 1), null);

        $chartForecastData = [
            'labels' => $combinedChartLabels,
            'hist_count' => $histCount,
            'forecast_horizon' => $forecastHorizon,
            'actual_omzet' => array_merge($dataPenjualan, array_fill(0, $forecastHorizon, null)),
            'actual_bersih' => array_merge($dataPenghasilanBersih, array_fill(0, $forecastHorizon, null)),
            'actual_pembelian' => array_merge($dataPembelian, array_fill(0, $forecastHorizon, null)),
            'actual_pengeluaran' => array_merge($dataPengeluaran, array_fill(0, $forecastHorizon, null)),
            'actual_laba' => array_merge($dataLabaBersih, array_fill(0, $forecastHorizon, null)),
            // Garis prediksi dimulai dari titik aktual terakhir agar garis grafik tidak terputus
            'pred_omzet' => array_merge($nullPaddingHist, [end($dataPenjualan)], $fcPenjualan['predictions']),
            'pred_omzet_upper' => array_merge($nullPaddingHist, [end($dataPenjualan)], $fcPenjualan['upper_bounds']),
            'pred_omzet_lower' => array_merge($nullPaddingHist, [end($dataPenjualan)], $fcPenjualan['lower_bounds']),
            'pred_bersih' => array_merge($nullPaddingHist, [end($dataPenghasilanBersih)], $fcBersih['predictions']),
            'pred_pembelian' => array_merge($nullPaddingHist, [end($dataPembelian)], $fcPembelian['predictions']),
            'pred_pengeluaran' => array_merge($nullPaddingHist, [end($dataPengeluaran)], $fcPengeluaran['predictions']),
            'pred_laba' => array_merge($nullPaddingHist, [end($dataLabaBersih)], $fcLabaValues),
        ];

        // Tabel Ringkasan Proyeksi Bulan ke Depan
        $forecastTable = [];
        for ($h = 0; $h < $forecastHorizon; $h++) {
            $fMonthLabel = $anchorDate->copy()->addMonths($h + 1)->translatedFormat('F Y');
            $pOmzet = (float) ($fcPenjualan['predictions'][$h] ?? 0);
            $pBersih = (float) ($fcBersih['predictions'][$h] ?? 0);
            $pBeli = (float) ($fcPembelian['predictions'][$h] ?? 0);
            $pBiaya = (float) ($fcPengeluaran['predictions'][$h] ?? 0);
            $pLaba = (float) ($fcLabaValues[$h] ?? 0);
            $pMargin = $pOmzet > 0 ? round(($pLaba / $pOmzet) * 100, 1) : 0.0;

            $forecastTable[] = [
                'periode' => $fMonthLabel,
                'omzet' => $pOmzet,
                'omzet_min' => (float) ($fcPenjualan['lower_bounds'][$h] ?? 0),
                'omzet_max' => (float) ($fcPenjualan['upper_bounds'][$h] ?? 0),
                'bersih' => $pBersih,
                'pembelian' => $pBeli,
                'pengeluaran' => $pBiaya,
                'laba' => $pLaba,
                'margin' => $pMargin,
            ];
        }

        $forecastSummary = [
            'method' => 'Holt’s Double Exponential Smoothing (α=0.45, β=0.25)',
            'accuracy' => $fcPenjualan['accuracy'],
            'mape' => $fcPenjualan['mape'],
            'growth_rate' => $fcPenjualan['growth_rate'],
            'trend_direction' => $fcPenjualan['trend_direction'],
            'next_month_label' => $anchorDate->copy()->addMonth()->translatedFormat('F Y'),
            'next_omzet' => $fcPenjualan['predictions'][0] ?? 0,
            'next_bersih' => $fcBersih['predictions'][0] ?? 0,
            'next_pembelian' => $fcPembelian['predictions'][0] ?? 0,
            'next_pengeluaran' => $fcPengeluaran['predictions'][0] ?? 0,
            'next_laba' => $fcLabaValues[0] ?? 0,
        ];

        // ============================================
        // 5. DEMAND FORECASTING PRODUK & BAHAN BAKU (PREDIKSI KEBUTUHAN STOK)
        // ============================================
        $threeMonthsAgo = $anchorDate->copy()->subMonths(2)->startOfMonth();
        $endOfAnchor = $anchorDate->isCurrentMonth() ? now() : $anchorDate->copy()->endOfMonth();

        // Top 10 Produk Terlaris Bulan Ini + Prediksi Permintaan Bulan Depan
        $topProduk = TransaksiDetail::select(
            'transaksi_details.produk_id',
            'transaksi_details.nama_produk',
            DB::raw('SUM(transaksi_details.qty) as total_qty'),
            DB::raw('SUM(transaksi_details.subtotal) as total_omzet'),
            DB::raw('GROUP_CONCAT(DISTINCT transaksis.channel) as channels')
        )
            ->join('transaksis', 'transaksis.id', '=', 'transaksi_details.transaksi_id')
            ->whereMonth('transaksis.tanggal', $bulanIni)
            ->whereYear('transaksis.tanggal', $tahunIni)
            ->whereNotIn('transaksis.status_pesanan', ['batal', 'retur'])
            ->groupBy('transaksi_details.produk_id', 'transaksi_details.nama_produk')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get()
            ->map(function ($item) use ($threeMonthsAgo, $endOfAnchor) {
                $avg3M = (float) TransaksiDetail::where('produk_id', $item->produk_id)
                    ->whereHas('transaksi', function ($q) use ($threeMonthsAgo, $endOfAnchor) {
                        $q->whereBetween('tanggal', [$threeMonthsAgo->toDateString(), $endOfAnchor->toDateString()])
                            ->whereNotIn('status_pesanan', ['batal', 'retur']);
                    })
                    ->sum('qty') / 3;

                $produkModel = Produk::with('satuan')->find($item->produk_id);
                $stokSaatIni = (int) ($produkModel->stok ?? 0);
                // Weighted forecast: 60% bulan berjalan + 40% rata-rata 3 bulan terakhir + faktor tren 5%
                $prediksiQty = (int) ceil((($item->total_qty * 0.6) + ($avg3M * 0.4)) * 1.05);
                $rekomendasiRestock = max(0, $prediksiQty - $stokSaatIni);

                $item->stok_saat_ini = $stokSaatIni;
                $item->satuan = $produkModel->satuan->singkatan ?? 'pcs';
                $item->forecast_qty = max(1, $prediksiQty);
                $item->rekomendasi_restock = $rekomendasiRestock;
                $item->rekomendasi_produksi = $rekomendasiRestock; // backward compatibility

                return $item;
            });

        // ============================================
        // 6. DISTRIBUSI KATEGORI, BIAYA OPERASIONAL & STOK MENIPIS
        // ============================================
        $kategoriData = Kategori::has('produks')->withCount('produks')->get();
        if ($kategoriData->isEmpty()) {
            $kategoriData = Kategori::withCount('produks')->get();
        }
        $kategoriLabels = $kategoriData->pluck('nama_kategori')->toArray();
        $kategoriCounts = $kategoriData->pluck('produks_count')->toArray();

        $pengeluaranPerKategori = Pengeluaran::select(
            'kategori',
            DB::raw('SUM(jumlah) as total_jumlah'),
            DB::raw('COUNT(*) as total_transaksi')
        )
            ->whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->where(function ($q) {
                $q->where('tipe_alokasi', 'bisnis')->orWhereNull('tipe_alokasi');
            })
            ->groupBy('kategori')
            ->orderByDesc('total_jumlah')
            ->get()
            ->map(function ($item) {
                $item->kategori_label = Pengeluaran::KATEGORI[$item->kategori] ?? ucfirst($item->kategori);

                return $item;
            });

        $produkStokMenipis = Produk::with(['kategori', 'satuan'])
            ->whereColumn('stok', '<=', 'stok_minimal')
            ->orderBy('stok', 'asc')
            ->limit(8)
            ->get();

        // Total Saldo Sekarang (di luar biaya pengeluaran / sisa kas riil toko all-time)
        $totalKasMasukAllTime = (float) KasMasuk::sum('jumlah');
        $totalKasKeluarAllTime = (float) Pengeluaran::sum('jumlah');
        $totalSaldoSekarang = $totalKasMasukAllTime - $totalKasKeluarAllTime;

        // Peramalan Stok & Runway Kebutuhan Produk Souvenir
        $sales30Days = TransaksiDetail::select('produk_id', DB::raw('SUM(qty) as total_qty'))
            ->whereHas('transaksi', function ($q) use ($endOfAnchor) {
                $q->whereBetween('tanggal', [$endOfAnchor->copy()->subDays(30)->toDateString(), $endOfAnchor->toDateString()])
                    ->whereNotIn('status_pesanan', ['batal', 'retur']);
            })
            ->groupBy('produk_id')
            ->pluck('total_qty', 'produk_id');

        $salesActiveMonth = TransaksiDetail::select(
            'produk_id',
            DB::raw('SUM(qty) as total_qty'),
            DB::raw('SUM(subtotal) as total_nilai')
        )
            ->whereHas('transaksi', function ($q) use ($bulanIni, $tahunIni) {
                $q->whereMonth('tanggal', $bulanIni)
                    ->whereYear('tanggal', $tahunIni)
                    ->whereNotIn('status_pesanan', ['batal', 'retur']);
            })
            ->groupBy('produk_id')
            ->get()
            ->keyBy('produk_id');

        $stokSnapshotMap = [];
        $stokJsonPath = database_path('data/import_stok_barang_2025.json');
        if (file_exists($stokJsonPath)) {
            $stokJson = json_decode((string) file_get_contents($stokJsonPath), true);
            $ymKey = sprintf('%04d-%02d', $tahunIni, $bulanIni);
            foreach ($stokJson['monthly'][$ymKey] ?? [] as $row) {
                if (! empty($row['kode_produk'])) {
                    $stokSnapshotMap[$row['kode_produk']] = $row;
                }
            }
        }

        $stokForecasting = Produk::with(['kategori', 'satuan'])
            ->souvenirJadi()
            ->orderBy('kode_produk')
            ->get()
            ->values()
            ->map(function ($p, $index) use ($sales30Days, $salesActiveMonth, $stokSnapshotMap) {
                $qty30 = (float) ($sales30Days[$p->id] ?? 0);
                $lajuHarian = round($qty30 / 30, 2);
                $prediksiKebutuhan = (int) ceil(max($qty30, $lajuHarian * 30) * 1.05);

                $snapshot = $stokSnapshotMap[$p->kode_produk] ?? null;
                $monthSales = $salesActiveMonth->get($p->id);
                $barangKeluar = (int) ($monthSales->total_qty ?? 0);
                $nilaiPenjualan = (float) ($monthSales->total_nilai ?? ($barangKeluar * (float) $p->harga_jual));
                $stokAkhir = $snapshot ? (int) $snapshot['stok_akhir'] : (int) $p->stok;
                $stokAwal = $snapshot ? (int) $snapshot['stok_awal'] : ($stokAkhir + $barangKeluar);
                $hargaJual = (float) $p->harga_jual;
                $hargaBeli = (float) $p->harga_beli;
                $nilaiStokAkhir = $stokAkhir * $hargaBeli;

                if ($stokAkhir <= 0) {
                    $runwayDays = 0;
                    $statusKey = 'kritis';
                    $statusLabel = 'Habis / Kritis';
                    $statusBadge = 'danger';
                } elseif ($lajuHarian <= 0) {
                    $runwayDays = 999;
                    $statusKey = 'aman';
                    $statusLabel = 'Stok Aman';
                    $statusBadge = 'success';
                } else {
                    $runwayDays = (int) floor($stokAkhir / $lajuHarian);
                    if ($runwayDays <= 7) {
                        $statusKey = 'kritis';
                        $statusLabel = 'Kritis (< 7 Hari)';
                        $statusBadge = 'danger';
                    } elseif ($runwayDays <= 14 || $stokAkhir <= $p->stok_minimal) {
                        $statusKey = 'restock';
                        $statusLabel = 'Perlu Restock';
                        $statusBadge = 'warning';
                    } elseif ($runwayDays <= 45) {
                        $statusKey = 'aman';
                        $statusLabel = 'Stok Aman';
                        $statusBadge = 'success';
                    } else {
                        $statusKey = 'surplus';
                        $statusLabel = 'Surplus / Cukup';
                        $statusBadge = 'info';
                    }
                }

                $targetStock = max((int) $p->stok_minimal, $prediksiKebutuhan);
                $rekomendasiRestock = max(0, $targetStock - $stokAkhir);

                return (object) [
                    'no' => $index + 1,
                    'id' => $p->id,
                    'kode_produk' => $p->kode_produk,
                    'nama_produk' => $p->nama_produk,
                    'kategori' => $p->kategori->nama_kategori ?? '-',
                    'satuan' => $p->satuan->singkatan ?? 'pcs',
                    'harga_jual' => $hargaJual,
                    'harga_beli' => $hargaBeli,
                    'stok_awal' => $stokAwal,
                    'barang_keluar' => $barangKeluar,
                    'stok_akhir' => $stokAkhir,
                    'nilai_stok_akhir' => $nilaiStokAkhir,
                    'nilai_penjualan' => $nilaiPenjualan,
                    'stok' => $stokAkhir,
                    'stok_minimal' => (int) $p->stok_minimal,
                    'qty_terjual_30d' => (int) $qty30,
                    'laju_harian' => $lajuHarian,
                    'prediksi_kebutuhan' => $prediksiKebutuhan,
                    'runway_days' => $runwayDays,
                    'status_key' => $statusKey,
                    'status_label' => $statusLabel,
                    'status_badge' => $statusBadge,
                    'rekomendasi_restock' => $rekomendasiRestock,
                ];
            });

        $stokForecastingSummary = [
            'total_sku' => $stokForecasting->count(),
            'kritis_count' => $stokForecasting->where('status_key', 'kritis')->count(),
            'restock_count' => $stokForecasting->where('status_key', 'restock')->count(),
            'aman_count' => $stokForecasting->where('status_key', 'aman')->count(),
            'surplus_count' => $stokForecasting->where('status_key', 'surplus')->count(),
            'total_rekomendasi_unit' => (int) $stokForecasting->sum('rekomendasi_restock'),
            'total_prediksi_kebutuhan' => (int) $stokForecasting->sum('prediksi_kebutuhan'),
            'total_stok_awal' => (int) $stokForecasting->sum('stok_awal'),
            'total_barang_keluar' => (int) $stokForecasting->sum('barang_keluar'),
            'total_stok_akhir' => (int) $stokForecasting->sum('stok_akhir'),
            'total_nilai_stok_akhir' => (float) $stokForecasting->sum('nilai_stok_akhir'),
            'total_nilai_penjualan' => (float) $stokForecasting->sum('nilai_penjualan'),
        ];

        // Time-Series Peramalan Stok (Barang Keluar & Stok Akhir per Bulan + Holt's DES)
        $stokJsonData = file_exists($stokJsonPath)
            ? (json_decode((string) file_get_contents($stokJsonPath), true) ?? [])
            : [];
        $currentTotalStok = (int) Produk::souvenirJadi()->sum('stok');

        $dataBarangKeluar = [];
        $dataStokAkhirSeries = [];
        foreach ($historyDates as $mDate) {
            $m = (int) $mDate->month;
            $y = (int) $mDate->year;
            $ymKey = sprintf('%04d-%02d', $y, $m);

            $qtyKeluarM = (int) TransaksiDetail::whereHas('transaksi', function ($q) use ($m, $y) {
                $q->whereMonth('tanggal', $m)
                    ->whereYear('tanggal', $y)
                    ->whereNotIn('status_pesanan', ['batal', 'retur']);
            })->sum('qty');
            $dataBarangKeluar[] = $qtyKeluarM;

            if (! empty($stokJsonData['monthly'][$ymKey])) {
                $dataStokAkhirSeries[] = (int) array_sum(array_column($stokJsonData['monthly'][$ymKey], 'stok_akhir'));
            } else {
                $dataStokAkhirSeries[] = ($m === $bulanIni && $y === $tahunIni) ? $currentTotalStok : 0;
            }
        }

        $fcBarangKeluar = $this->runHoltForecast($dataBarangKeluar, $forecastHorizon, 0.45, 0.25);
        $fcStokAkhir = $this->runHoltForecast($dataStokAkhirSeries, $forecastHorizon, 0.45, 0.25);

        $chartStokForecastData = [
            'labels' => $combinedChartLabels,
            'hist_count' => $histCount,
            'actual_keluar' => array_merge($dataBarangKeluar, array_fill(0, $forecastHorizon, null)),
            'actual_stok_akhir' => array_merge($dataStokAkhirSeries, array_fill(0, $forecastHorizon, null)),
            'pred_keluar' => array_merge($nullPaddingHist, [end($dataBarangKeluar)], $fcBarangKeluar['predictions']),
            'pred_stok_akhir' => array_merge($nullPaddingHist, [end($dataStokAkhirSeries)], $fcStokAkhir['predictions']),
            'accuracy' => $fcBarangKeluar['accuracy'],
            'mape' => $fcBarangKeluar['mape'],
            'growth_rate' => $fcBarangKeluar['growth_rate'],
            'next_keluar' => (int) ($fcBarangKeluar['predictions'][0] ?? 0),
        ];

        $topRestockItems = $stokForecasting
            ->sortByDesc('rekomendasi_restock')
            ->take(10)
            ->values();

        $topRestockChartData = [
            'labels' => $topRestockItems->map(fn ($i) => $i->kode_produk.' - '.mb_strimwidth($i->nama_produk, 0, 22, '…'))->toArray(),
            'stok_akhir' => $topRestockItems->pluck('stok_akhir')->toArray(),
            'prediksi_kebutuhan' => $topRestockItems->pluck('prediksi_kebutuhan')->toArray(),
            'rekomendasi_restock' => $topRestockItems->pluck('rekomendasi_restock')->toArray(),
        ];

        // ============================================
        // 7. AKTIVITAS TERBARU PADA BULAN TERPILIH
        // ============================================
        $transaksiTerbaru = Transaksi::with('details')
            ->whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->latest('tanggal')
            ->latest('id')
            ->limit(15)
            ->get();

        $pembelianTerbaru = Pengeluaran::modalBahan()
            ->whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->latest('tanggal')
            ->latest('id')
            ->limit(15)
            ->get();

        $pengeluaranTerbaru = Pengeluaran::whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->latest('tanggal')
            ->latest('id')
            ->limit(15)
            ->get();

        // Statistik Master Katalog
        $totalProduk = Produk::count();
        $totalSouvenirJadi = $totalProduk;
        $totalBahanBaku = 0;
        $totalKategori = Kategori::count();

        // Pilihan Filter Tahun & Bulan untuk Filter Dashboard
        $tahunList = collect([now()->year + 1, now()->year, now()->year - 1, 2026, 2025, 2024])->unique()->sortDesc()->values();
        $bulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return view('dashboard.index', compact(
            'periode',
            'activeTab',
            'forecastHorizon',
            'bulanIni',
            'tahunIni',
            'namaBulanIni',
            'dariBulan',
            'dariTahun',
            'sampaiBulan',
            'sampaiTahun',
            'dariMonthValue',
            'sampaiMonthValue',
            'tahunList',
            'bulanList',
            // KPI Utama & Semua Modul
            'totalPenjualan', 'totalBiayaAdmin', 'totalBersih', 'pendapatanEfektif',
            'totalPembelian', 'totalOngkirPembelian', 'jumlahPembelian',
            'totalPengeluaran', 'totalBiayaIklan',
            'totalPendapatanLain', 'totalModalDisetor',
            'totalKasMasukBulanIni', 'totalPemasukanBulanIni', 'totalKasKeluarBulanIni', 'sisaKasBulanIni',
            'totalPriveBulanIni', 'totalKasbonBulanIni', 'totalKasbonAktif',
            'omzetShopee', 'omzetLazada', 'omzetTiktok', 'channelStats',
            'labaKotor', 'labaBersih', 'marginBersih',
            'jumlahTransaksi', 'jumlahBatalRetur', 'statusPipeline',
            // Hari Ini & MoM
            'penjualanHariIni', 'transaksiHariIni',
            'pembelianHariIni', 'pengeluaranHariIni',
            'penjualanBulanLalu', 'labaBulanLalu', 'transaksiBulanLalu',
            'persenPenjualan', 'persenLaba', 'persenTransaksi',
            // Grafik Komprehensif & Forecasting
            'labels', 'dataPenjualan', 'dataPenghasilanBersih', 'dataPembelian', 'dataPengeluaran', 'dataLabaBersih',
            'chartForecastData', 'forecastTable', 'forecastSummary',
            'kategoriLabels', 'kategoriCounts', 'kategoriData',
            // Tabel & Ringkasan
            'topProduk', 'produkStokMenipis',
            'transaksiTerbaru', 'pembelianTerbaru', 'pengeluaranTerbaru',
            'pengeluaranPerKategori',
            'totalProduk', 'totalSouvenirJadi', 'totalBahanBaku', 'totalKategori',
            'totalSaldoSekarang', 'stokForecasting', 'stokForecastingSummary', 'chartStokForecastData', 'topRestockChartData'
        ));
    }

    /**
     * Engine Time-Series Forecasting menggunakan Holt's Linear Exponential Smoothing (Double Exponential Smoothing).
     *
     * @param  array<int, float|int>  $series
     * @return array{
     *     predictions: array<int, float>,
     *     upper_bounds: array<int, float>,
     *     lower_bounds: array<int, float>,
     *     mape: float,
     *     accuracy: float,
     *     growth_rate: float,
     *     trend_direction: string
     * }
     */
    private function runHoltForecast(array $series, int $horizon = 3, float $alpha = 0.45, float $beta = 0.25): array
    {
        $clean = array_values(array_map(fn ($v) => (float) $v, $series));
        $n = count($clean);

        if ($n === 0) {
            return [
                'predictions' => array_fill(0, $horizon, 0.0),
                'upper_bounds' => array_fill(0, $horizon, 0.0),
                'lower_bounds' => array_fill(0, $horizon, 0.0),
                'mape' => 0.0,
                'accuracy' => 100.0,
                'growth_rate' => 0.0,
                'trend_direction' => 'stabil',
            ];
        }

        if ($n === 1) {
            $val = round(max(0.0, $clean[0]));

            return [
                'predictions' => array_fill(0, $horizon, $val),
                'upper_bounds' => array_fill(0, $horizon, round($val * 1.1)),
                'lower_bounds' => array_fill(0, $horizon, round($val * 0.9)),
                'mape' => 0.0,
                'accuracy' => 95.0,
                'growth_rate' => 0.0,
                'trend_direction' => 'stabil',
            ];
        }

        // Inisialisasi Level (L0) dan Trend (T0) menggunakan rata-rata selisih awal
        $level = $clean[0];
        $trend = ($clean[min(3, $n - 1)] - $clean[0]) / max(1, min(3, $n - 1));

        $absPercentErrors = [];
        $squaredErrors = [];

        for ($t = 1; $t < $n; $t++) {
            $actual = $clean[$t];
            $oneStepForecast = $level + $trend;

            $prevLevel = $level;
            $level = ($alpha * $actual) + ((1 - $alpha) * ($prevLevel + $trend));
            $trend = ($beta * ($level - $prevLevel)) + ((1 - $beta) * $trend);

            $error = $actual - $oneStepForecast;
            $squaredErrors[] = $error * $error;

            if ($actual > 0) {
                $absPercentErrors[] = min(1.0, abs($error) / $actual);
            }
        }

        $rmse = count($squaredErrors) > 0 ? sqrt(array_sum($squaredErrors) / count($squaredErrors)) : ($level * 0.08);
        $mape = count($absPercentErrors) > 0 ? round((array_sum($absPercentErrors) / count($absPercentErrors)) * 100, 1) : 4.5;
        $accuracy = round(max(50.0, min(99.5, 100.0 - $mape)), 1);

        // Redam kemiringan tren ekstrem menggunakan damping factor (phi = 0.90) agar proyeksi realistis
        $phi = 0.90;
        $predictions = [];
        $upperBounds = [];
        $lowerBounds = [];

        $dampedSum = 0.0;
        for ($h = 1; $h <= $horizon; $h++) {
            $dampedSum += pow($phi, $h);
            $rawPred = max(0.0, $level + ($dampedSum * $trend));
            $pred = round($rawPred);

            // Interval Kepercayaan 90% (±1.645 * RMSE * sqrt(h)) dengan batas wajar
            $margin = min($pred * 0.25, 1.645 * $rmse * sqrt($h));
            $predictions[] = $pred;
            $upperBounds[] = round($pred + $margin);
            $lowerBounds[] = round(max(0.0, $pred - $margin));
        }

        $lastActual = end($clean) ?: 1.0;
        $firstPred = $predictions[0] ?? $lastActual;
        $growthRate = $lastActual > 0 ? round((($firstPred - $lastActual) / $lastActual) * 100, 1) : 0.0;
        $trendDirection = $growthRate > 1.0 ? 'naik' : ($growthRate < -1.0 ? 'turun' : 'stabil');

        return [
            'predictions' => $predictions,
            'upper_bounds' => $upperBounds,
            'lower_bounds' => $lowerBounds,
            'mape' => $mape,
            'accuracy' => $accuracy,
            'growth_rate' => $growthRate,
            'trend_direction' => $trendDirection,
        ];
    }
}
